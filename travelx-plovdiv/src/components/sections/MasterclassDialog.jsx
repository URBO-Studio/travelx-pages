import { useEffect, useId, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'

// One masterclass in full (01.12.2026): the host, the title and the description, and a button to
// the tickets. Built like the site's other popups (CityProposalDialog.jsx): the native modal
// <dialog>, so the page behind is inert and stays where it is; Escape, the X and a click on the
// dimmed area close it (a short fade; at once with reduced motion), and focus goes back to the card.
// The text scrolls inside the panel on short screens; on phones it fills the screen.
const CLOSE_MS = 250
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

export default function MasterclassDialog({ card, onClose }) {
  const { masterclasses: { dialog: t } } = useContent()
  const id = useId()
  const ref = useRef(null), closeRef = useRef(null), downOnBackdrop = useRef(false)
  const [closing, setClosing] = useState(false)

  useEffect(() => {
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
    }
  }, [])

  // then: what to do once it has closed (the ticket button goes on to the tickets)
  const requestClose = (then) => {
    if (closing) return
    const done = () => { onClose(); if (typeof then === 'function') then() }
    if (reduced()) return done()
    setClosing(true)
    setTimeout(done, CLOSE_MS)
  }
  const toTickets = (e) => {
    e.preventDefault()
    requestClose(() => { window.location.hash = 'tickets' })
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
          'relative flex max-h-full w-full max-w-[640px] flex-col overflow-hidden rounded-[18px] border border-[rgba(236,183,60,.35)] bg-[rgba(24,24,24,.97)] ' +
          'shadow-[0_25px_80px_rgba(0,0,0,.5)] max-600:h-full max-600:rounded-none max-600:border-0'
        }
      >
        <div className="flex-none border-b border-hair px-[clamp(20px,3.5vw,32px)] pt-[clamp(20px,3vw,28px)] pb-[clamp(16px,2vw,20px)] pr-16">
          <p className="text-t-sm leading-[1.3] font-semibold tracking-[.08em] text-gold-500 uppercase">{t.kicker} · {card.host}</p>
          <h2 id={`${id}-title`} className="mt-2 text-t-xl leading-[1.2] font-semibold text-balance">{card.title}</h2>
        </div>
        <div className="grid min-h-0 flex-1 content-start gap-(--s-3) overflow-y-auto overscroll-contain px-[clamp(20px,3.5vw,32px)] py-[clamp(18px,2.5vw,24px)] text-t-base leading-[1.6] text-text-soft">
          {card.desc.map((p) => <p key={p}>{p}</p>)}
        </div>
        <div className="flex flex-none justify-end border-t border-hair px-[clamp(20px,3.5vw,32px)] py-[clamp(14px,2vw,20px)]">
          <a
            href="#tickets"
            onClick={toTickets}
            className={
              'inline-flex min-h-[48px] items-center justify-center rounded-sm bg-gold-500 px-[26px] text-t-base font-semibold text-ink ' +
              'transition-[translate,background-color] duration-200 ease-out motion-reduce:transition-none hover:-translate-y-0.5 hover:bg-gold-300 ' +
              'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500 max-600:w-full'
            }
          >
            {t.cta}
          </a>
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
