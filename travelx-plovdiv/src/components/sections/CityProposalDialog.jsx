import { useEffect, useId, useRef, useState } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import { LEGAL_URLS } from '../../content/contacts.js'

// "Bring TravelX to your city": the suggestion form, opened from CityProposal.jsx. Built like the
// awards form (AwardVoteDialog.jsx) and the past-events gallery: the native modal <dialog>, so the
// page behind is inert and locked where it is, focus stays inside, Escape, the X and a click on the
// dimmed area close it (with a short fade; at once with reduced motion), and focus goes back to the
// button. The panel scrolls inside itself on short screens; on phones it fills the screen.
//
// It posts JSON to VITE_CITY_PROPOSALS_ENDPOINT (the WordPress route; see backend/CITY-PROPOSALS.md):
// form "city-proposal", the six fields, consent, lang, a per-opening id (so a retried request is
// never saved twice), the hidden trap field and the fill time. The popup shows the outcome; success
// only when the server says the suggestion was saved. On any error the fields keep their values.
// Without an endpoint (local preview) it answers "temporarily unavailable". From the test link it also
// sends testKey, and the plugin stores the suggestion as a test.
const ENDPOINT = import.meta.env.VITE_CITY_PROPOSALS_ENDPOINT || ''
const CLOSE_MS = 250
const LIMITS = { city: 80, name: 120, email: 254, organization: 150, phone: 30, message: 2000 }
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

// phone: digits, spaces, + ( ) - . / and 6 to 15 digits in all (international numbers included)
const validPhone = (v) => /^\+?[\d\s().\-/]{6,30}$/.test(v) && (v.match(/\d/g) || []).length >= 6 && (v.match(/\d/g) || []).length <= 15
const validEmail = (v) => /^[^\s@"<>()[\]\\,;:]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/.test(v)

/** The route's answer as one outcome. "ok" only for a 2xx with { ok: true }, never otherwise. */
function outcome(res, data) {
  if (res.ok && data.ok === true) return 'ok'
  if (data.code === 'rate_limited' || res.status === 429) return 'rate_limited'
  if (data.code === 'invalid') return 'invalid'
  if (data.code === 'unavailable' || data.code === 'rest_no_route' || res.status === 404) return 'unavailable'
  return 'error'
}

const EMPTY = { city: '', name: '', email: '', organization: '', phone: '', message: '' }

// test: opened from the test link (Test mode); the suggestion is stored as a test and the form says so
export default function CityProposalDialog({ onClose, test = false, testKey = '' }) {
  const { cityProposal: { form: t } } = useContent()
  const lang = useLang()
  const id = useId()
  const ref = useRef(null), firstRef = useRef(null), downOnBackdrop = useRef(false)
  const openedAt = useRef(0), submissionId = useRef('')
  const [values, setValues] = useState(EMPTY)
  const [touched, setTouched] = useState({})
  const [consent, setConsent] = useState(false)
  const [trap, setTrap] = useState('')
  const [result, setResult] = useState('idle') // idle, sending, ok, rate_limited, invalid, unavailable, error
  const [closing, setClosing] = useState(false)
  const sent = result === 'ok', sending = result === 'sending'

  useEffect(() => {
    const dialog = ref.current, root = document.documentElement
    const bar = window.innerWidth - root.clientWidth
    const prev = [root.style.overflow, root.style.paddingRight]
    root.style.overflow = 'hidden'
    if (bar) root.style.paddingRight = bar + 'px'
    dialog.showModal()
    firstRef.current.focus()
    openedAt.current = Date.now()
    submissionId.current = globalThis.crypto?.randomUUID?.() || String(Date.now()) + Math.random().toString(36).slice(2)
    return () => {
      dialog.close()
      ;[root.style.overflow, root.style.paddingRight] = prev
    }
  }, [])

  const requestClose = () => {
    if (closing) return
    if (reduced()) return onClose()
    setClosing(true)
    setTimeout(onClose, CLOSE_MS)
  }
  const onPointerDown = (e) => { downOnBackdrop.current = e.target === ref.current }
  const onClick = (e) => { if (downOnBackdrop.current && e.target === ref.current) requestClose() }
  const onCancel = (e) => { e.preventDefault(); requestClose() }

  const clean = (k) => values[k].trim()
  const errorOf = (k) => {
    const v = clean(k)
    if (k === 'organization' || k === 'message') return ''
    if (!v) return t.required
    if (k === 'email' && !validEmail(v)) return t.emailInvalid
    if (k === 'phone' && !validPhone(v)) return t.phoneInvalid
    return ''
  }
  const shown = (k) => (touched[k] ? errorOf(k) : '')
  const consentError = touched.consent && !consent ? t.consentRequired : ''
  const set = (k) => (e) => { setValues({ ...values, [k]: e.target.value.slice(0, LIMITS[k]) }); if (result !== 'sending') setResult('idle') }
  const blur = (k) => () => { setTouched({ ...touched, [k]: true }); setValues((v) => ({ ...v, [k]: v[k].trim() })) }

  const submit = async (e) => {
    e.preventDefault()
    if (sending || sent) return
    const keys = ['city', 'name', 'email', 'phone']
    setTouched({ city: true, name: true, email: true, phone: true, consent: true })
    const firstBad = keys.find((k) => errorOf(k))
    if (firstBad) { document.getElementById(`${id}-${firstBad}`)?.focus(); return }
    if (!consent) { document.getElementById(`${id}-consent`)?.focus(); return }
    if (!ENDPOINT) { setResult('unavailable'); return }

    setResult('sending')
    const abort = new AbortController(), timer = setTimeout(() => abort.abort(), 20000)
    try {
      const res = await fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'omit',
        signal: abort.signal,
        body: JSON.stringify({
          form: 'city-proposal', id: submissionId.current,
          city: clean('city'), name: clean('name'), email: clean('email'), organization: clean('organization'),
          phone: clean('phone'), message: clean('message'), consent: true, lang,
          ...(testKey ? { testKey } : {}),
          website: trap, elapsed: Date.now() - openedAt.current,
        }),
      })
      const data = await res.json().catch(() => ({}))
      setResult(outcome(res, data && typeof data === 'object' ? data : {}))
    } catch {
      setResult('error')
    } finally {
      clearTimeout(timer)
    }
  }

  const message = { ok: t.success, rate_limited: t.rateLimited, invalid: t.invalid, unavailable: t.unavailable, error: t.error }[result]
  const field =
    'block w-full rounded-[10px] border bg-[rgba(14,14,14,.5)] px-4 text-t-md text-text placeholder:text-text-faint ' +
    'transition-[border-color,box-shadow] duration-200 ease-out motion-reduce:transition-none ' +
    'focus:border-gold-500 focus:shadow-[0_0_0_3px_rgba(236,183,60,.16)] focus-visible:outline-none disabled:opacity-60 '
  const border = (err) => (err ? 'border-[rgba(255,155,138,.7)]' : 'border-hair-strong hover:border-[rgba(255,255,255,.3)]')
  const label = 'mb-2 block text-t-base text-text-soft'

  const input = (k, props = {}) => (
    <div>
      <label htmlFor={`${id}-${k}`} className={label}>
        {t[k]}
        {(k === 'organization') && <span className="text-text-faint"> ({t.optional})</span>}
      </label>
      <input
        ref={k === 'city' ? firstRef : undefined}
        id={`${id}-${k}`}
        value={values[k]}
        onChange={set(k)}
        onBlur={blur(k)}
        maxLength={LIMITS[k]}
        placeholder={t[k + 'Placeholder']}
        disabled={sent}
        aria-invalid={!!shown(k)}
        aria-describedby={shown(k) ? `${id}-${k}-error` : undefined}
        className={field + 'h-[50px] ' + border(shown(k))}
        {...props}
      />
      {shown(k) && <p id={`${id}-${k}-error`} className="mt-2 text-t-sm text-[#ff9b8a]">{shown(k)}</p>}
    </div>
  )

  return (
    <dialog
      ref={ref}
      aria-labelledby={`${id}-title`}
      onPointerDown={onPointerDown}
      onClick={onClick}
      onCancel={onCancel}
      className={
        'm-0 h-dvh max-h-none w-full max-w-none overflow-hidden bg-transparent p-4 text-text open:grid open:place-items-center max-600:p-0 ' +
        'backdrop:bg-[rgba(0,0,0,.72)] backdrop:backdrop-blur-[6px] backdrop:transition-opacity backdrop:duration-300 motion-reduce:backdrop:transition-none ' +
        'starting:open:backdrop:opacity-0 ' + (closing ? 'backdrop:opacity-0' : '')
      }
    >
      <form
        noValidate
        onSubmit={submit}
        className={
          'transition-[opacity,scale] duration-300 ease-out motion-reduce:transition-none starting:open:scale-[.97] starting:open:opacity-0 ' +
          (closing ? 'scale-[.97] opacity-0 ' : '') +
          'relative flex max-h-full w-full max-w-[640px] flex-col overflow-hidden rounded-[18px] border border-[rgba(236,183,60,.35)] bg-[rgba(24,24,24,.97)] ' +
          'shadow-[0_25px_80px_rgba(0,0,0,.5)] max-600:h-full max-600:rounded-none max-600:border-0'
        }
      >
        {/* the fields scroll inside the panel; the title row and the send button stay in place */}
        <div className="flex-none border-b border-hair px-[clamp(20px,3.5vw,32px)] pt-[clamp(20px,3vw,28px)] pb-[clamp(16px,2vw,20px)] pr-16">
          <h2 id={`${id}-title`} className="text-t-xl leading-[1.2] font-semibold text-balance">{t.title}</h2>
          {test && <p className="mt-2 inline-block rounded-sm border border-[rgba(236,183,60,.45)] px-2 py-[2px] text-t-xs font-semibold tracking-[.08em] text-gold-300 uppercase">{t.testNote}</p>}
        </div>
        <div className="grid min-h-0 flex-1 gap-[clamp(16px,2vw,20px)] overflow-y-auto overscroll-contain px-[clamp(20px,3.5vw,32px)] py-[clamp(18px,2.5vw,24px)]">
          {input('city', { autoComplete: 'address-level2', required: true })}
          {input('name', { autoComplete: 'name', required: true })}
          {input('email', { type: 'email', autoComplete: 'email', inputMode: 'email', spellCheck: 'false', required: true })}
          {input('organization', { autoComplete: 'organization' })}
          {input('phone', { type: 'tel', autoComplete: 'tel', inputMode: 'tel', required: true })}
          <div>
            <label htmlFor={`${id}-message`} className={label}>{t.message} <span className="text-text-faint">({t.optional})</span></label>
            <textarea
              id={`${id}-message`}
              value={values.message}
              onChange={set('message')}
              onBlur={blur('message')}
              maxLength={LIMITS.message}
              rows={5}
              placeholder={t.messagePlaceholder}
              disabled={sent}
              className={field + 'min-h-[132px] resize-y py-3 leading-[1.5] ' + border('')}
            />
          </div>
          <div>
            <label htmlFor={`${id}-consent`} className="flex cursor-pointer items-start gap-3 text-t-sm leading-[1.5] text-text-soft">
              <input
                id={`${id}-consent`}
                type="checkbox"
                checked={consent}
                onChange={(e) => { setConsent(e.target.checked); setTouched({ ...touched, consent: true }) }}
                disabled={sent}
                aria-invalid={!!consentError}
                aria-describedby={consentError ? `${id}-consent-error` : undefined}
                className="mt-[3px] size-[18px] flex-none cursor-pointer accent-gold-500"
              />
              <span>
                {t.consentBefore}
                <a href={LEGAL_URLS[2]} target="_blank" rel="noopener noreferrer" className="text-gold-300 underline underline-offset-2 hover:text-gold-500">{t.consentLink}</a>
                {t.consentAfter}
              </span>
            </label>
            {consentError && <p id={`${id}-consent-error`} className="mt-2 text-t-sm text-[#ff9b8a]">{consentError}</p>}
          </div>
          {/* the trap for bots: off screen, out of the tab order and hidden from screen readers */}
          <div aria-hidden="true" className="absolute -left-[9999px] h-px w-px overflow-hidden">
            <label htmlFor={`${id}-website`}>Website</label>
            <input id={`${id}-website`} type="text" tabIndex={-1} autoComplete="off" value={trap} onChange={(e) => setTrap(e.target.value)} />
          </div>
        </div>

        <div className="flex-none border-t border-hair px-[clamp(20px,3.5vw,32px)] py-[clamp(14px,2vw,20px)]">
          <p
            role="status"
            className={
              !message ? '' :
                'mb-[14px] rounded-[10px] border px-4 py-3 text-t-sm leading-[1.5] text-text ' +
                (sent ? 'border-[rgba(236,183,60,.35)] bg-[rgba(236,183,60,.08)]' : 'border-[rgba(255,155,138,.45)] bg-[rgba(255,155,138,.06)]')
            }
          >
            {message}
          </p>
          <div className="flex justify-end">
            <button
              type="submit"
              disabled={sending || sent}
              aria-busy={sending}
              className={
                'inline-flex min-w-[200px] items-center justify-center gap-2 rounded-sm border border-transparent bg-gold-500 px-6 py-3 text-t-base leading-[1.2] font-semibold text-ink uppercase ' +
                'transition-[background-color,opacity] duration-200 ease-out motion-reduce:transition-none enabled:cursor-pointer enabled:hover:bg-gold-300 disabled:opacity-60 ' +
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 max-600:w-full max-600:py-[14px]'
              }
            >
              {sending && <span aria-hidden="true" className="size-4 animate-spin rounded-full border-2 border-ink border-t-transparent motion-reduce:animate-none" />}
              {sending ? t.sending : sent ? t.sent : t.submit}
            </button>
          </div>
        </div>

        <button
          type="button"
          aria-label={t.close}
          onClick={requestClose}
          className="group absolute top-3 right-3 grid size-11 cursor-pointer place-items-center rounded-[50%] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500"
        >
          <span className="grid size-9 place-items-center rounded-[50%] border border-hair-strong bg-bg-sunk text-text transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none group-hover:border-gold-500 group-hover:text-gold-500">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" aria-hidden="true">
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </span>
        </button>
      </form>
    </dialog>
  )
}
