import { useEffect, useRef, useState } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import { MIN_FILL_MS, NOMINEE_MAX, emailProblem, nomineeProblem } from '../../lib/nominationRules.js'

// The Awards nomination form (was the voting prototype of design changes 17 and 18): the visitor
// types a nominee and their email, and it is posted to the WordPress route set in
// VITE_NOMINATIONS_ENDPOINT (.env.production: /wp-json/txpv/v1/nominations, a public path, no
// secret). WordPress checks it and passes it on to Google Sheets (wordpress/travelx-plovdiv.php,
// backend/NOMINATIONS.md). The form always shows the outcome: saved (only when the server says
// so), already nominated in this category, too many attempts (with the minutes to wait), a field
// to correct (the server names it), opened from another address of the site (www. or http://),
// temporarily unavailable (WordPress mode Off or Test, or no endpoint in this build), a server
// error, or no connection. Whatever fails, the typed values stay in the form.
// Before sending, the same checks as the server (src/lib/nominationRules.js), so most mistakes
// show at once; a form sent faster than the server's bot check allows waits the rest (2.2.11).
// The values live only in this component's state.
// Two uses (2.3.0): inside the homepage's popup (AwardVoteDialog.jsx: onClose given, a close
// button, focus on the first field) and embedded in the Awards page, always open (AwardsBoard.jsx:
// no onClose, `inline`; the award follows the carousel, the typed values stay when it changes).
const ENDPOINT = import.meta.env.VITE_NOMINATIONS_ENDPOINT || ''
// the site's own address, for the "wrong address" message (the canonical page of this language)
const CANONICAL = (import.meta.env.VITE_CANONICAL_ORIGIN || 'https://travelx.bg') + (import.meta.env.VITE_BASE_PATH || '/plovdiv/')

/** The route's answer as one outcome. "ok" only for a 2xx with { ok: true }, never otherwise. */
function outcome(res, data) {
  if (res.ok && data.ok === true) return 'ok'
  if (data.code === 'duplicate' || res.status === 409) return 'duplicate'
  if (data.code === 'rate_limited' || res.status === 429) return 'rate_limited'
  if (data.code === 'forbidden' || res.status === 403) return 'origin'
  if (data.code === 'invalid') return data.field === 'nominee' || data.field === 'email' ? 'invalid_' + data.field : 'invalid'
  // mode Off: no route at all (404, rest_no_route); mode Test or the queue full: 503 "unavailable"
  if (data.code === 'unavailable' || data.code === 'rest_no_route' || res.status === 404 || res.status === 503) return 'unavailable'
  return 'error'
}

/** Minutes to wait (at least 1) from the answer's retry_after or its Retry-After header, or null. */
function waitMinutes(res, data) {
  const seconds = Number(data.retry_after ?? res.headers.get('Retry-After'))
  return Number.isFinite(seconds) && seconds > 0 ? Math.max(1, Math.ceil(seconds / 60)) : null
}
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms))

export default function NominationPanel({ id, card, title, description, onClose, inline = false, titleAs: Title = 'h2', onSent, send }) {
  const { awards: { vote: t } } = useContent()
  const lang = useLang()
  const nomineeRef = useRef(null), emailRef = useRef(null)
  // when the form was shown (set on mount), for the fill-time check against bots
  const openedAt = useRef(0)
  // taken at once, before any re-render, so a quick second click (or Enter) finds it taken and the
  // nomination is sent once, in the popup and embedded alike (2.3.0: the popup too)
  const busy = useRef(false)
  const [nominee, setNominee] = useState({ value: '', touched: false })
  const [email, setEmail] = useState({ value: '', valid: false, touched: false })
  // idle, sending, ok, duplicate, rate_limited, invalid(_nominee|_email), origin, unavailable, error or network
  const [result, setResult] = useState('idle')
  const [wait, setWait] = useState(null) // minutes to wait after rate_limited
  // the trap field for bots: hidden from people and screen readers, must stay empty
  const [trap, setTrap] = useState('')
  const sent = result === 'ok', sending = result === 'sending'

  // (the popup puts focus in the first field when it opens; embedded, nothing takes focus)
  useEffect(() => { openedAt.current = Date.now() }, [])

  // embedded: another award chosen in the carousel starts a new nomination with the same typed
  // values (a finished one's message goes; one being sent keeps its answer)
  const [shownFor, setShownFor] = useState(card.file)
  if (shownFor !== card.file) {
    setShownFor(card.file)
    if (!sending) { setResult('idle'); setWait(null) }
  }
  const nomineeName = nominee.value.trim()
  const onNominee = (e) => { setNominee({ ...nominee, value: e.target.value.slice(0, NOMINEE_MAX) }); setResult('idle') }
  // leading and trailing spaces go when the field is left
  // (a field left because its popup is closing is not "visited")
  const left = (e) => { const d = e.target.closest('dialog'); return !d || d.open }
  const onNomineeBlur = (e) => { if (left(e)) setNominee({ value: nomineeName, touched: true }) }
  // the server's rules (src/lib/nominationRules.js): Latin letters before the @, a real domain
  const onEmail = (e) => { const value = e.target.value.trim(); setEmail({ ...email, value, valid: !emailProblem(value) }); setResult('idle') }
  const nomineeIssue = nomineeProblem(nominee.value)
  const nomineeError = result === 'invalid_nominee' ? (nomineeIssue === 'required' ? t.nomineeRequired : t.nomineeLong)
    : !nominee.touched ? '' : nomineeIssue === 'required' ? t.nomineeRequired : nomineeIssue === 'long' ? t.nomineeLong : ''
  const emailError = result === 'invalid_email' ? t.emailInvalid
    : !email.touched ? '' : email.value === '' ? t.emailRequired : !email.valid ? t.emailInvalid : ''
  // check both fields, then send; whatever happens, the popup says so and the values stay
  const submit = async () => {
    if (sending || sent || busy.current) return
    setNominee({ value: nomineeName, touched: true })
    setEmail({ ...email, touched: true })
    if (nomineeIssue) { nomineeRef.current.focus(); return }
    if (!email.valid) { emailRef.current.focus(); return }
    if (!ENDPOINT && !send) { setResult('unavailable'); return } // a build without the endpoint (local dev)

    busy.current = true
    setResult('sending')
    // the server refuses a form sent within 2 s of opening (a bot check): wait the rest instead
    const early = MIN_FILL_MS + 250 - (Date.now() - openedAt.current)
    if (early > 0) await sleep(early)
    const abort = new AbortController(), timer = setTimeout(() => abort.abort(), 20000)
    try {
      const body = { category: card.file, nominee: nomineeName, email: email.value, lang, website: trap, elapsed: Date.now() - openedAt.current }
      // `send`: the Awards page's administrator preview sends to its own test route (awardsApi.js)
      const res = send ? await send(body, abort.signal) : await fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'omit',
        signal: abort.signal,
        body: JSON.stringify(body),
      })
      // an HTML error page (a security plugin, a proxy) is not JSON: then the status decides
      const data = await res.json().catch(() => ({}))
      const answer = data && typeof data === 'object' ? data : {}
      const next = outcome(res, answer)
      setWait(next === 'rate_limited' ? waitMinutes(res, answer) : null)
      setResult(next)
      if (next === 'ok') onSent?.()
      if (next === 'invalid_nominee') nomineeRef.current?.focus()
      if (next === 'invalid_email') emailRef.current?.focus()
    } catch {
      setResult('network') // no answer: offline, blocked, or the 20 s timeout
    } finally {
      clearTimeout(timer)
      busy.current = false
    }
  }
  const message = {
    ok: t.success,
    duplicate: t.duplicate,
    rate_limited: wait ? t.rateLimitedWait.replace('{min}', String(wait)) : t.rateLimited,
    invalid: t.invalid,
    invalid_nominee: t.invalidField,
    invalid_email: t.invalidField,
    origin: (
      <>
        {t.origin}{' '}
        <a href={CANONICAL + (lang === 'bg' ? 'bg/' : '')} className="text-gold-300 underline underline-offset-2 hover:text-gold-500">{t.originLink}</a>
      </>
    ),
    unavailable: t.unavailable,
    error: t.error,
    network: t.network,
  }[result]
  const field =
    'block h-[50px] w-full rounded-[10px] border bg-[rgba(14,14,14,.5)] px-4 text-t-md text-text placeholder:text-text-faint ' +
    'transition-[border-color] duration-200 ease-out motion-reduce:transition-none focus:border-gold-500 ' +
    'focus-visible:rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 '
  const fieldBorder = (error) => (error ? 'border-[rgba(255,155,138,.7)]' : 'border-hair-strong hover:border-[rgba(255,255,255,.3)]')

  // design changes 19 and 20 (originals in DESIGN-CHANGES.md): dark frosted glass. A light
  // backdrop lets the page reach the panel, which blurs it under a translucent charcoal tint with
  // a soft diagonal reflection; where the browser can't blur, the panel is nearly solid. Rows and
  // the email field are translucent dark, so the glass shows there too. Embedded in the page
  // there is nothing behind it to blur: the same panel, nearly solid, its height its content's.
  return (
    <div
      className={
        (inline ? 'relative mx-auto flex w-full max-w-[700px] flex-col overflow-hidden rounded-[18px] max-600:rounded-2xl ' : 'relative flex max-h-full w-full max-w-[700px] flex-col overflow-hidden rounded-[18px] max-600:rounded-2xl ') +
        'border border-[rgba(255,255,255,.18)] bg-[rgba(32,32,32,.95)] ' +
        'bg-[linear-gradient(135deg,rgba(255,255,255,.10),rgba(255,255,255,.02)_35%,transparent_65%)] ' +
        (inline
          ? 'shadow-[0_25px_80px_rgba(0,0,0,.45),inset_0_1px_0_rgba(255,255,255,.08)]'
          : 'shadow-[0_25px_80px_rgba(0,0,0,.45),inset_0_1px_0_rgba(255,255,255,.08)] backdrop-blur-[16px] backdrop-saturate-[1.4] ' +
            // phones: a slightly denser tint, the page's large headings sit right behind the text there
            'supports-[backdrop-filter:blur(1px)]:bg-[rgba(32,32,32,.55)] max-600:supports-[backdrop-filter:blur(1px)]:bg-[rgba(32,32,32,.62)]')
      }
    >
      {/* in the popup, everything above the button scrolls together when the screen is short;
          the close button and the submit button stay in place */}
      <div className={inline ? undefined : 'min-h-0 flex-1 overflow-y-auto overscroll-contain'}>
        <div className="grid grid-cols-[auto_1fr] items-start gap-x-[clamp(16px,3vw,28px)] border-b border-hair p-[clamp(20px,3.5vw,32px)]">
          <picture className="row-span-2 block w-[clamp(68px,10vw,96px)] max-600:row-span-1">
            {/* the award's photograph without text; card.file stays the category ID sent below */}
            <source type="image/avif" srcSet={asset(card.img + '-360.avif')} />
            <img
              src={asset(card.img + '.jpg')}
              alt=""
              width="560"
              height={card.h}
              className="aspect-[1284/2280] w-full rounded-md object-cover shadow-[0_8px_20px_rgba(0,0,0,.35)]"
            />
          </picture>
          <div className={inline ? 'min-w-0 max-600:self-center' : 'min-w-0 pr-10 max-600:self-center'}>
            <Title id={`${id}-title`} className="text-t-xl leading-[1.2] font-semibold text-balance">{title}</Title>
          </div>
          {/* design change 18: about the award; below the image row on phones */}
          <div className="mt-4 min-w-0 max-600:col-span-2 max-600:mt-[18px]">
            {/* design change 20: the 74% white of the description (was 50%), so it keeps its contrast over the glass */}
            <h3 className="text-t-xs font-semibold tracking-[.08em] text-text-soft uppercase">{t.about}</h3>
            <p className="mt-[6px] text-t-sm leading-[1.6] text-text-soft">{description}</p>
          </div>
        </div>

        <div className="px-[clamp(20px,3.5vw,32px)] py-[clamp(18px,2.5vw,24px)]">
          {/* no <form> and no name attributes, so the browser never submits or remembers
              the values; they stay in component state only */}
          <label htmlFor={`${id}-nominee`} className="mb-2 block text-t-base text-text-soft">{t.nominee}</label>
          <input
            ref={nomineeRef}
            id={`${id}-nominee`}
            type="text"
            required
            maxLength={NOMINEE_MAX}
            autoComplete="off"
            placeholder={t.nomineePlaceholder}
            value={nominee.value}
            disabled={sent}
            onChange={onNominee}
            onBlur={onNomineeBlur}
            aria-invalid={!!nomineeError}
            aria-describedby={`${id}-nominee-error`}
            className={field + fieldBorder(nomineeError)}
          />
          <p id={`${id}-nominee-error`} aria-live="polite" className={nomineeError ? 'mt-2 text-t-sm text-[#ff9b8a]' : ''}>
            {nomineeError}
          </p>

          <label htmlFor={`${id}-email`} className="mt-[clamp(20px,2.5vw,24px)] mb-2 block text-t-base text-text-soft">{t.email}</label>
          <input
            ref={emailRef}
            id={`${id}-email`}
            type="email"
            required
            autoComplete="email"
            inputMode="email"
            spellCheck="false"
            placeholder={t.emailPlaceholder}
            value={email.value}
            disabled={sent}
            onChange={onEmail}
            onBlur={(e) => { if (left(e)) setEmail({ ...email, touched: true }) }}
            aria-invalid={!!emailError}
            aria-describedby={`${id}-email-error`}
            className={field + fieldBorder(emailError)}
          />
          <p id={`${id}-email-error`} aria-live="polite" className={emailError ? 'mt-2 text-t-sm text-[#ff9b8a]' : ''}>
            {emailError}
          </p>
          {/* the trap for bots: off screen, out of the tab order and hidden from screen readers;
              a person never fills it in, so a value in it marks the request as automated */}
          <div aria-hidden="true" className="absolute -left-[9999px] h-px w-px overflow-hidden">
            <label htmlFor={`${id}-website`}>Website</label>
            <input id={`${id}-website`} type="text" tabIndex={-1} autoComplete="off" value={trap} onChange={(e) => setTrap(e.target.value)} />
          </div>
        </div>
      </div>

      {onClose && (
        <button
          type="button"
          aria-label={t.close}
          onClick={onClose}
          className="group absolute top-3 right-3 grid size-11 place-items-center rounded-[50%]"
        >
          <span className="grid size-9 place-items-center rounded-[50%] border border-hair-strong bg-bg-sunk text-text transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none group-hover:border-gold-500 group-hover:text-gold-500">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" aria-hidden="true">
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </span>
        </button>
      )}

      <div className="flex-none border-t border-hair px-[clamp(20px,3.5vw,32px)] py-[clamp(14px,2vw,20px)]">
        {/* why the email is asked for (when nominations can be sent), then the outcome,
            announced (role="status"): gold when saved, red otherwise */}
        {ENDPOINT && <p id={`${id}-privacy`} className="mb-[14px] text-t-sm leading-[1.5] text-text-soft">{t.privacy}</p>}
        <p
          role="status"
          className={
            !message ? '' :
              'mb-[14px] rounded-[10px] border px-4 py-3 text-t-sm ' +
              (sent ? 'border-[rgba(236,183,60,.35)] bg-[rgba(236,183,60,.08)] text-text' : 'border-[rgba(255,155,138,.45)] bg-[rgba(255,155,138,.06)] text-text')
          }
        >
          {message}
        </p>
        <div className="flex justify-end">
          <button
            type="button"
            onClick={submit}
            disabled={sending || sent}
            aria-describedby={ENDPOINT ? `${id}-privacy` : undefined}
            className={
              'inline-flex min-w-[180px] items-center justify-center rounded-sm border border-transparent bg-gold-500 px-6 py-3 text-t-base leading-[1.2] font-semibold text-ink ' +
              'transition-[background-color,opacity] duration-200 ease-out motion-reduce:transition-none enabled:cursor-pointer enabled:hover:bg-gold-300 disabled:opacity-60 ' +
              'max-600:w-full max-600:py-[14px]'
            }
          >
            {sending ? t.sending : sent ? t.sent : t.submit}
          </button>
        </div>
      </div>
    </div>
  )
}
