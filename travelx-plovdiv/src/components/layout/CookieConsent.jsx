import { useEffect, useId, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import { LEGAL_URLS } from '../../content/contacts.js'

// The cookie banner and its settings panel (2.2.3). The consent itself lives in the head script
// of index.html (window.txpvConsent): it stores the choice in localStorage, shared by both
// language pages, sends Google's consent signals and loads Google Tag Manager only once analytics
// or marketing is allowed. This file is only the interface.
//
// Banner: a slim bottom bar, shown until the visitor decides; "Accept all" and "Reject all" look exactly alike and
// sit side by side; "Settings" opens the panel. It does not block the page.
// Panel: the native modal <dialog> like the site's other popups (Escape, the X and a click
// outside close it; focus goes back where it was). Strictly necessary is always on; analytics and
// marketing are off until switched on. The footer's "Cookie settings" link opens it at any time
// (the window event "txpv:cookie-settings"), so a choice can be changed or withdrawn.
const CLOSE_MS = 250
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches
const api = () => window.txpvConsent

export default function CookieConsent() {
  const { cookies: t } = useContent()
  const [decided, setDecided] = useState(() => !!api()?.get())
  const [panel, setPanel] = useState(false)

  useEffect(() => {
    const open = () => setPanel(true)
    window.addEventListener('txpv:cookie-settings', open)
    return () => window.removeEventListener('txpv:cookie-settings', open)
  }, [])

  const choose = (c) => {
    api()?.set(c)
    setDecided(true)
  }

  // tracking switched off in this build (no VITE_GTM_ID): there is nothing to consent to, so
  // neither the bar nor the panel is shown (the footer link is hidden too)
  if (!api()?.enabled) return null

  const btn =
    'inline-flex min-h-[46px] cursor-pointer items-center justify-center rounded-sm px-[22px] text-t-sm leading-[1.2] font-semibold whitespace-nowrap ' +
    'transition-[translate,background-color,border-color,color] duration-200 ease-out motion-reduce:transition-none hover:-translate-y-0.5 ' +
    'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500'
  // "Accept all" and "Reject all": the same look, so neither is pushed (the settings panel)
  const main = btn + ' border border-gold-500 bg-gold-500 text-ink hover:border-gold-300 hover:bg-gold-300'
  const quiet = btn + ' border border-hair-strong bg-transparent text-text hover:border-gold-500 hover:text-gold-500'

  // the bar's three buttons: one size, 44px tall (a comfortable touch target), equal width on
  // phones; Accept and Reject share one look, Settings is outlined beside them
  const barBtn =
    'inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-sm px-[14px] text-t-sm leading-[1.15] font-semibold text-center ' +
    'transition-[background-color,border-color,color] duration-200 ease-out motion-reduce:transition-none ' +
    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 max-600:px-2 max-600:text-t-xs'
  const barMain = barBtn + ' border border-gold-500 bg-gold-500 text-ink hover:border-gold-300 hover:bg-gold-300'
  const barQuiet = barBtn + ' border border-hair-strong bg-transparent text-text hover:border-gold-500 hover:text-gold-500'

  return (
    <>
      {/* a slim black bar at the bottom edge with a thin gold line on top: one short sentence and
          the three buttons, in one row on wide screens, two rows on phones. Nothing is dimmed or
          blocked; the page scrolls and works behind it. */}
      {!decided && (
        <section
          aria-label={t.label}
          className={
            'fixed inset-x-0 bottom-0 z-99 border-t border-[rgba(236,183,60,.45)] bg-[rgba(8,8,8,.96)] text-text ' +
            'pb-[calc(10px+env(safe-area-inset-bottom))] pt-[10px] ' +
            'transition-[translate,opacity] duration-400 ease-brand-out motion-reduce:transition-none starting:translate-y-full starting:opacity-0'
          }
        >
          <div className="wrap flex items-center gap-x-(--s-4) gap-y-2 max-900:flex-col max-900:items-stretch">
            <p className="min-w-0 flex-1 text-t-sm leading-[1.4] text-text-soft max-600:text-t-xs">
              {t.text}{' '}
              <a href={LEGAL_URLS[1]} target="_blank" rel="noopener noreferrer" className="whitespace-nowrap text-gold-300 underline underline-offset-2 hover:text-gold-500">{t.policy}</a>
            </p>
            <div className="grid flex-none grid-cols-3 gap-2">
              <button type="button" className={barMain} onClick={() => choose({ analytics: true, marketing: true })}>{t.acceptAll}</button>
              <button type="button" className={barMain} onClick={() => choose({ analytics: false, marketing: false })}>{t.rejectAll}</button>
              <button type="button" aria-haspopup="dialog" className={barQuiet} onClick={() => setPanel(true)}>{t.settings}</button>
            </div>
          </div>
        </section>
      )}
      {panel && <CookieSettings t={t} main={main} quiet={quiet} onChoose={choose} onClose={() => setPanel(false)} />}
    </>
  )
}

function CookieSettings({ t, main, quiet, onChoose, onClose }) {
  const id = useId()
  const ref = useRef(null), closeRef = useRef(null), downOnBackdrop = useRef(false), returnTo = useRef(null)
  const saved = api()?.get()
  const [state, setState] = useState({ analytics: !!saved?.analytics, marketing: !!saved?.marketing })
  const [closing, setClosing] = useState(false)

  useEffect(() => {
    returnTo.current = document.activeElement
    const dialog = ref.current, root = document.documentElement
    const bar = window.innerWidth - root.clientWidth
    const prev = [root.style.overflow, root.style.paddingRight]
    root.style.overflow = 'hidden'
    if (bar) root.style.paddingRight = bar + 'px'
    dialog.showModal()
    closeRef.current.focus()
    return () => {
      dialog.close()
      ;[root.style.overflow, root.style.paddingRight] = prev
      returnTo.current?.focus?.({ preventScroll: true })
    }
  }, [])

  const requestClose = (choice) => {
    if (closing) return
    const done = () => { if (choice) onChoose(choice); onClose() }
    if (reduced()) return done()
    setClosing(true)
    setTimeout(done, CLOSE_MS)
  }
  const onPointerDown = (e) => { downOnBackdrop.current = e.target === ref.current }
  const onClick = (e) => { if (downOnBackdrop.current && e.target === ref.current) requestClose() }
  const onCancel = (e) => { e.preventDefault(); requestClose() }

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
      <div
        className={
          'transition-[opacity,scale] duration-300 ease-out motion-reduce:transition-none starting:open:scale-[.97] starting:open:opacity-0 ' +
          (closing ? 'scale-[.97] opacity-0 ' : '') +
          'relative flex max-h-full w-full max-w-[600px] flex-col overflow-hidden rounded-[18px] border border-[rgba(236,183,60,.35)] bg-[rgba(24,24,24,.97)] ' +
          'shadow-[0_25px_80px_rgba(0,0,0,.5)] max-600:h-full max-600:rounded-none max-600:border-0'
        }
      >
        <div className="flex-none border-b border-hair px-[clamp(20px,3.5vw,32px)] pt-[clamp(20px,3vw,28px)] pb-[clamp(16px,2vw,20px)] pr-16">
          <h2 id={`${id}-title`} className="text-t-xl leading-[1.2] font-semibold">{t.settingsTitle}</h2>
          <p className="mt-2 text-t-sm leading-[1.5] text-text-soft">{t.settingsText}</p>
        </div>
        <ul className="grid min-h-0 flex-1 content-start overflow-y-auto overscroll-contain px-[clamp(20px,3.5vw,32px)]">
          {t.categories.map((c) => {
            const always = c.id === 'necessary'
            const on = always || state[c.id]
            return (
              <li key={c.id} className="flex items-start gap-(--s-4) border-b border-hair py-[clamp(16px,2vw,20px)] last:border-b-0">
                <div className="min-w-0 flex-1">
                  <label htmlFor={`${id}-${c.id}`} className="text-t-base font-semibold">{c.name}</label>
                  <p id={`${id}-${c.id}-desc`} className="mt-1 text-t-sm leading-[1.5] text-text-soft">{c.desc}</p>
                  {always && <p className="mt-1 text-t-xs font-semibold tracking-[.06em] text-gold-300 uppercase">{t.always}</p>}
                </div>
                {/* a switch: a real checkbox, drawn as a track and a knob */}
                <span className="relative mt-[2px] inline-flex h-[26px] w-[46px] flex-none">
                  <input
                    id={`${id}-${c.id}`}
                    type="checkbox"
                    role="switch"
                    checked={on}
                    disabled={always}
                    aria-describedby={`${id}-${c.id}-desc`}
                    onChange={(e) => setState((s) => ({ ...s, [c.id]: e.target.checked }))}
                    className="peer absolute inset-0 z-1 m-0 cursor-pointer opacity-0 disabled:cursor-not-allowed"
                  />
                  <span
                    aria-hidden="true"
                    className={
                      'absolute inset-0 rounded-full border transition-colors duration-200 motion-reduce:transition-none ' +
                      (on ? 'border-gold-500 bg-gold-500 ' : 'border-hair-strong bg-bg-sunk ') +
                      (always ? 'opacity-60 ' : '') +
                      'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-gold-500'
                    }
                  />
                  <span
                    aria-hidden="true"
                    className={
                      'absolute top-[3px] left-[3px] size-5 rounded-full shadow-[0_1px_3px_rgba(0,0,0,.4)] transition-[translate,background-color] duration-200 motion-reduce:transition-none ' +
                      (on ? 'translate-x-5 bg-ink' : 'bg-text-soft')
                    }
                  />
                </span>
              </li>
            )
          })}
        </ul>
        <div className="grid flex-none grid-cols-2 gap-(--s-3) border-t border-hair px-[clamp(20px,3.5vw,32px)] py-[clamp(14px,2vw,20px)]">
          <button type="button" className={main} onClick={() => requestClose({ analytics: true, marketing: true })}>{t.acceptAll}</button>
          <button type="button" className={main} onClick={() => requestClose({ analytics: false, marketing: false })}>{t.rejectAll}</button>
          <button type="button" className={quiet + ' col-span-2'} onClick={() => requestClose({ ...state })}>{t.save}</button>
        </div>
        <button
          ref={closeRef}
          type="button"
          aria-label={t.close}
          onClick={() => requestClose()}
          className="group absolute top-3 right-3 grid size-11 cursor-pointer place-items-center rounded-[50%] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500"
        >
          <span className="grid size-9 place-items-center rounded-[50%] border border-hair-strong bg-bg-sunk text-text transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none group-hover:border-gold-500 group-hover:text-gold-500">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" aria-hidden="true">
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </span>
        </button>
      </div>
    </dialog>
  )
}
