import { useEffect, useId, useRef, useState } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import { PREVIEW, VOTE_ENDPOINT, voteOutcome, voteRequest, waitMinutes } from '../../lib/awardsApi.js'
import { MIN_FILL_MS, emailProblem } from '../../lib/nominationRules.js'
import NomineeLogo from './NomineeLogo.jsx'

// The vote popup of the Awards page (2.3.0): the chosen nominee and category, the visitor's email,
// the privacy note and "Confirm vote". The vote goes to the same WordPress route as the homepage
// nomination form, with the nominee's ID; the server applies the same checks and the same rule,
// one vote per email per category, whichever of the two forms was used. The count on the page
// changes only from the server's answer (onVoted), never before. The email lives only in this
// component's state and is sent only in that one request; nothing is sent to analytics.
// Built on the native modal <dialog>, like the nomination popup (AwardVoteDialog.jsx): the page
// behind is inert, Escape closes it, and it is mounted afresh for every opening.
const CANONICAL = (import.meta.env.VITE_CANONICAL_ORIGIN || 'https://travelx.bg') + (import.meta.env.VITE_BASE_PATH || '/plovdiv/')
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms))

export default function AwardsVoteDialog({ category, categoryTitle, nominee, onVoted, onStale, onClose }) {
  const { awardsPage: { dialog: t } } = useContent()
  const lang = useLang()
  const id = useId()
  const ref = useRef(null), emailRef = useRef(null), downOnBackdrop = useRef(false), openedAt = useRef(0)
  // set at once, before any re-render: a second click in the same moment finds it already taken
  const busy = useRef(false)
  const [email, setEmail] = useState({ value: '', touched: false })
  // idle, sending, ok, duplicate, rate_limited, invalid_email, not_votable, closed, origin, unavailable, error or network
  const [result, setResult] = useState('idle')
  const [wait, setWait] = useState(null)
  const [trap, setTrap] = useState('') // the bots' trap field: hidden, must stay empty
  const sending = result === 'sending', sent = result === 'ok'
  // a final answer: nothing more to send from this popup
  const done = sent || result === 'closed' || result === 'not_votable'
  const name = nominee.name[lang] || nominee.name.en

  useEffect(() => {
    const dialog = ref.current, root = document.documentElement
    const bar = window.innerWidth - root.clientWidth
    const prev = [root.style.overflow, root.style.paddingRight]
    root.style.overflow = 'hidden'
    if (bar) root.style.paddingRight = bar + 'px'
    dialog.showModal()
    emailRef.current.focus()
    openedAt.current = Date.now()
    return () => {
      dialog.close()
      ;[root.style.overflow, root.style.paddingRight] = prev
    }
  }, [])

  const onPointerDown = (e) => { downOnBackdrop.current = e.target === ref.current }
  const onClick = (e) => { if (downOnBackdrop.current && e.target === ref.current && !sending) onClose() }
  const onCancel = (e) => { e.preventDefault(); if (!sending) onClose() }

  const issue = emailProblem(email.value)
  const emailError = result === 'invalid_email' ? t.emailInvalid
    : !email.touched ? '' : issue === 'required' ? t.emailRequired : issue ? t.emailInvalid : ''
  const onEmail = (e) => { setEmail({ ...email, value: e.target.value.trim() }); if (!done) setResult('idle') }

  const submit = async (e) => {
    e?.preventDefault()
    // one request at a time, and none after a final answer: a double click or Enter sends once
    if (busy.current || sending || done) return
    setEmail({ ...email, touched: true })
    if (issue) { emailRef.current.focus(); return }
    if (!VOTE_ENDPOINT && !PREVIEW) { setResult('unavailable'); return }
    busy.current = true
    setResult('sending')
    const early = MIN_FILL_MS + 250 - (Date.now() - openedAt.current)
    if (early > 0) await sleep(early) // the server's bot check: a form sent within 2 s is refused
    const abort = new AbortController(), timer = setTimeout(() => abort.abort(), 20000)
    try {
      // in the administrator's preview: the test tables only (awardsApi.js)
      const res = await voteRequest({
        category, nomineeId: nominee.id, nominee: name, email: email.value, lang,
        website: trap, elapsed: Date.now() - openedAt.current,
      }, abort.signal)
      const data = await res.json().catch(() => ({}))
      const answer = data && typeof data === 'object' ? data : {}
      const next = voteOutcome(res, answer)
      setWait(next === 'rate_limited' ? waitMinutes(res, answer) : null)
      setResult(next)
      if (next === 'ok') onVoted(Number.isInteger(answer.votes) ? answer.votes : null)
      else if (next === 'not_votable' || next === 'closed') onStale()
      else if (next === 'invalid_email') emailRef.current?.focus()
    } catch {
      setResult('network')
    } finally {
      clearTimeout(timer)
      busy.current = false
    }
  }

  const message = {
    ok: t.success.replace('{name}', name),
    duplicate: t.duplicate,
    rate_limited: wait ? t.rateLimitedWait.replace('{min}', String(wait)) : t.rateLimited,
    invalid_email: t.invalidField,
    not_votable: t.notVotable,
    closed: t.closed,
    origin: (
      <>
        {t.origin}{' '}
        <a href={CANONICAL + (lang === 'bg' ? 'bg/' : '') + 'awards/'} className="text-gold-300 underline underline-offset-2 hover:text-gold-500">{t.originLink}</a>
      </>
    ),
    unavailable: t.unavailable,
    error: t.error,
    network: t.network,
  }[result]

  return (
    <dialog
      ref={ref}
      aria-labelledby={`${id}-title`}
      onPointerDown={onPointerDown}
      onClick={onClick}
      onCancel={onCancel}
      className="m-0 h-dvh max-h-none w-full max-w-none overflow-hidden bg-transparent p-4 text-text backdrop:bg-[rgba(0,0,0,.55)] open:grid open:place-items-center open:max-600:items-end max-600:p-0"
    >
      <form
        noValidate
        onSubmit={submit}
        className={
          'relative flex max-h-full w-full max-w-[520px] flex-col overflow-hidden rounded-[18px] border border-[rgba(255,255,255,.18)] ' +
          'bg-bg bg-[linear-gradient(135deg,rgba(255,255,255,.08),rgba(255,255,255,.02)_35%,transparent_65%)] ' +
          'shadow-[0_25px_80px_rgba(0,0,0,.5),inset_0_1px_0_rgba(255,255,255,.08)] ' +
          'max-600:max-h-[92dvh] max-600:max-w-none max-600:rounded-b-none max-600:border-x-0 max-600:border-b-0 max-600:pb-[env(safe-area-inset-bottom)]'
        }
      >
        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-[clamp(20px,4vw,28px)] pt-[clamp(20px,4vw,28px)] pb-4">
          <h2 id={`${id}-title`} className="pr-10 text-t-lg leading-[1.25] font-semibold">{t.title}</h2>

          <div className="mt-5 flex items-center gap-4 rounded-[12px] border border-hair bg-[rgba(14,14,14,.45)] p-3">
            <NomineeLogo nominee={nominee} name={name} className="h-[64px] w-[96px] flex-none rounded-[8px]" compact />
            <dl className="min-w-0">
              <dt className="sr-only">{t.nominee}</dt>
              <dd className="text-t-md leading-[1.3] font-semibold text-balance [overflow-wrap:anywhere]">{name}</dd>
              <dt className="mt-1 text-t-xs font-semibold tracking-[.08em] text-text-faint uppercase">{t.category}</dt>
              <dd className="text-t-sm leading-[1.4] text-gold-300">{categoryTitle}</dd>
            </dl>
          </div>

          <label htmlFor={`${id}-email`} className="mt-5 mb-2 block text-t-base text-text-soft">{t.email}</label>
          <input
            ref={emailRef}
            id={`${id}-email`}
            type="email"
            required
            autoComplete="email"
            inputMode="email"
            spellCheck="false"
            enterKeyHint="send"
            placeholder={t.emailPlaceholder}
            value={email.value}
            disabled={done}
            onChange={onEmail}
            // leaving an empty field is not an error yet (only Confirm says it is required)
            onBlur={() => { if (email.value.trim()) setEmail({ ...email, touched: true }) }}
            aria-invalid={!!emailError}
            aria-describedby={`${id}-email-error ${id}-privacy`}
            className={
              'block h-[50px] w-full rounded-[10px] border bg-[rgba(14,14,14,.5)] px-4 text-t-md text-text placeholder:text-text-faint ' +
              'transition-[border-color] duration-200 ease-out motion-reduce:transition-none focus:border-gold-500 disabled:opacity-60 ' +
              'focus-visible:rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 ' +
              (emailError ? 'border-[rgba(255,155,138,.7)]' : 'border-hair-strong hover:border-[rgba(255,255,255,.3)]')
            }
          />
          <p id={`${id}-email-error`} aria-live="polite" className={emailError ? 'mt-2 text-t-sm text-[#ff9b8a]' : ''}>{emailError}</p>
          <div aria-hidden="true" className="absolute -left-[9999px] h-px w-px overflow-hidden">
            <label htmlFor={`${id}-website`}>Website</label>
            <input id={`${id}-website`} type="text" tabIndex={-1} autoComplete="off" value={trap} onChange={(e) => setTrap(e.target.value)} />
          </div>
          <p id={`${id}-privacy`} className="mt-4 text-t-sm leading-[1.55] text-text-soft">{t.privacy}</p>
        </div>

        <button
          type="button"
          aria-label={t.close}
          onClick={onClose}
          disabled={sending}
          className="group absolute top-3 right-3 grid size-11 place-items-center rounded-[50%] disabled:opacity-50"
        >
          <span className="grid size-9 place-items-center rounded-[50%] border border-hair-strong bg-bg-sunk text-text transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none group-enabled:group-hover:border-gold-500 group-enabled:group-hover:text-gold-500">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" aria-hidden="true">
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </span>
        </button>

        <div className="flex-none border-t border-hair px-[clamp(20px,4vw,28px)] py-4">
          <p
            role="status"
            className={
              !message ? '' :
                'mb-[14px] rounded-[10px] border px-4 py-3 text-t-sm leading-[1.5] ' +
                (sent ? 'border-[rgba(236,183,60,.45)] bg-[rgba(236,183,60,.1)] text-text' : 'border-[rgba(255,155,138,.45)] bg-[rgba(255,155,138,.06)] text-text')
            }
          >
            {message}
          </p>
          {sent ? (
            <button
              type="button"
              onClick={onClose}
              className="inline-flex w-full items-center justify-center rounded-sm border border-gold-500 px-6 py-[14px] text-t-base leading-[1.2] font-semibold text-gold-300 transition-colors duration-200 hover:bg-[rgba(236,183,60,.12)] hover:text-text"
            >
              {t.close}
            </button>
          ) : (
            <button
              type="submit"
              disabled={sending || done}
              aria-busy={sending}
              className={
                'inline-flex w-full items-center justify-center rounded-sm border border-transparent bg-gold-500 px-6 py-[14px] text-t-base leading-[1.2] font-semibold tracking-[.04em] text-ink uppercase ' +
                'transition-[background-color,opacity] duration-200 ease-out motion-reduce:transition-none enabled:cursor-pointer enabled:hover:bg-gold-300 disabled:opacity-60'
              }
            >
              {sending ? t.sending : t.submit}
            </button>
          )}
        </div>
      </form>
    </dialog>
  )
}
