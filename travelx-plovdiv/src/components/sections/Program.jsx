import { useEffect, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { asset } from '../../lib/paths.js'
import SectionHeading from '../ui/SectionHeading.jsx'

// Design change 30 (DESIGN-CHANGES.md): the same painted light image as the Tickets cards
// (change 28), behind the panel. 2:1, shown as it is.
const LIGHT_IMAGE = `url("${asset('tickets-golden-light.png')}")`

// Original .prog: day tabs (WAI-ARIA tabs pattern) over a gold timeline.
export default function Program() {
  const { program } = useContent()
  const headRef = useRef(null), panelRef = useRef(null)
  const headReveal = useReveal(headRef), panelReveal = useReveal(panelRef)
  const [selected, setSelected] = useState(0)
  const tabRefs = useRef([]), panelRefs = useRef([])
  const days = program.days

  // 15.12.2026: each day's list scrolls inside the panel (agenda-scroll); a newly shown day starts at the top
  useEffect(() => {
    const el = panelRefs.current[selected]
    if (el) el.scrollTop = 0
  }, [selected])

  const onKeyDown = (e, i) => {
    const n = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0
    if (!n) return
    e.preventDefault()
    const next = (i + n + days.length) % days.length
    setSelected(next)
    tabRefs.current[next].focus()
  }

  return (
    // overflow-x-clip: the light reaches past the panel; clip (not hidden) keeps it from widening the page
    <section id="program" className="overflow-x-clip pb-(--section-y)">
      <div className="wrap">
        <div ref={headRef} className={`mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
          <SectionHeading text={program.heading} />
        </div>

        {/* design changes 30 and 31 (DESIGN-CHANGES.md): the light image behind the panel, on a plain
            wrapper exactly the panel's size (not on the panel: its blur makes it a stacking context,
            so a layer inside it would paint over the glass). Centred at half the panel's height, so it
            follows the height of whichever day is shown, and at 38% of its width (with the image's
            light weighted to the right of its centre, the light reads at about 40 to 45%). The size is
            1.4 times that of change 30 */}
        <div
          style={{ '--program-light': LIGHT_IMAGE }}
          className={
            'relative isolate mx-auto max-w-[1000px] ' +
            'before:pointer-events-none before:absolute before:-z-1 before:-translate-1/2 before:aspect-[2/1] ' +
            'before:bg-(image:--program-light) before:bg-size-[100%_100%] before:opacity-22 ' +
            'before:top-1/2 before:left-[38%] before:w-[181%] max-1100:before:w-[168%] max-600:before:w-[217%]'
          }
        >
        <div
          ref={panelRef}
          className={
            'relative mx-auto max-w-[1000px] rounded-[18px] p-[clamp(20px,4vw,48px)] ' +
            // design changes 21, 23 and 30 (originals in DESIGN-CHANGES.md): dark glass like the ticket
            // cards, a little denser for the amount of text; no drop shadow; a faint light along the top
            // edge; a thin inset ring for the edge (not a border, so the size is unchanged)
            'bg-[rgba(50,50,50,.48)] bg-[linear-gradient(180deg,rgba(255,255,255,.03),transparent_96px)] ' +
            'shadow-[inset_0_0_0_1px_rgba(255,255,255,.12),inset_0_1px_0_rgba(255,255,255,.06)] backdrop-blur-[16px] backdrop-saturate-[1.4] ' +
            // design change 30: the white glass reflection of the ticket cards (change 29), over the glass
            // and under the content (the panel's blur makes it a stacking context). Kept to the top left:
            // a 60% × 420px area, fading diagonally from the corner; a mask anchored in the corner fades
            // it to nothing at the area's right and lower edges, so no edge shows on any panel width
            'before:pointer-events-none before:absolute before:-z-1 before:top-0 before:left-0 before:h-[min(420px,60%)] before:w-[60%] ' +
            'before:rounded-tl-[18px] max-600:before:rounded-tl-2xl before:[mask-image:radial-gradient(ellipse_100%_100%_at_0_0,#000_35%,transparent_100%)] ' +
            'before:bg-[linear-gradient(135deg,rgba(255,255,255,.15)_0px,rgba(255,255,255,.08)_44px,rgba(255,255,255,.03)_80px,rgba(255,255,255,.02)_220px,transparent_380px)] ' +
            'max-600:rounded-2xl max-600:px-3 max-600:pt-4 max-600:pb-5 ' + panelReveal
          }
        >
          <div className="mb-[clamp(16px,2.5vw,28px)] flex flex-wrap items-center justify-between gap-x-6 gap-y-4 border-b border-hair pb-[clamp(18px,2.5vw,28px)] max-600:px-1">
            <div
              role="tablist"
              aria-label={program.tablistLabel}
              className="inline-flex gap-1 rounded-xl bg-[rgba(0,0,0,.35)] p-[5px] shadow-[inset_0_0_0_1px_var(--color-hair)] max-600:flex max-600:w-full"
            >
              {days.map((day, i) => {
                const on = i === selected
                return (
                  <button
                    key={i}
                    ref={(el) => { tabRefs.current[i] = el }}
                    type="button"
                    role="tab"
                    id={`tab-${i + 1}`}
                    aria-controls={`day-${i + 1}`}
                    aria-selected={on}
                    tabIndex={on ? 0 : -1}
                    onClick={() => setSelected(i)}
                    onKeyDown={(e) => onKeyDown(e, i)}
                    className={
                      'relative rounded-[8px] px-5 py-[10px] text-t-sm font-semibold tracking-[.05em] uppercase hover:text-text max-600:flex-1 ' +
                      // design change 8 (originals in DESIGN-CHANGES.md): the selected day gets a
                      // stronger fill and a hairline edge; unselected days get a faint fill on hover
                      'transition-[color,background-color,box-shadow] duration-[.2s,.25s,.25s] ease-brand motion-reduce:transition-none ' +
                      'after:absolute after:inset-x-5 after:bottom-[5px] after:h-[1.5px] after:rounded-[2px] after:bg-gold-500 after:transition-[scale] after:duration-350 after:ease-brand-out motion-reduce:after:transition-none ' +
                      (on
                        ? 'bg-[rgba(255,255,255,.1)] text-gold-500 shadow-[inset_0_0_0_1px_var(--color-hair-strong)] after:scale-x-100'
                        : 'text-text-soft after:scale-x-0 hover:bg-[rgba(255,255,255,.04)]')
                    }
                  >
                    {day.tab}
                  </button>
                )
              })}
            </div>
            <p className="flex items-center gap-[10px] text-t-sm text-text-soft">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true" className="flex-none text-gold-500">
                <rect x="3" y="5" width="18" height="16" rx="2.5" />
                <path d="M3 10h18M8 3v4M16 3v4" />
              </svg>
              <span><span>{days[selected].meta}</span><span>{program.venueSuffix}</span></span>
            </p>
          </div>

          {days.map((day, i) => (
            <div
              key={i}
              ref={(el) => { panelRefs.current[i] = el }}
              role="tabpanel"
              id={`day-${i + 1}`}
              aria-labelledby={`tab-${i + 1}`}
              tabIndex={0}
              hidden={i !== selected}
              className="agenda-scroll animate-panel-in motion-reduce:animate-none"
            >
              <ol className="timeline-line relative">
                {day.slots.map((slot) => <Slot key={slot.time} slot={slot} labels={program.participants} />)}
              </ol>
            </div>
          ))}
        </div>
        </div>
      </div>
    </section>
  )
}

// Original .slot: time, optional gold label ("Panel 1"), title and description.
function Slot({ slot, labels }) {
  return (
    <li
      className={
        'relative grid grid-cols-[140px_1fr] gap-(--s-5) rounded-xl py-[15px] pr-4 pl-10 transition-[background-color] duration-250 ease-brand hover:bg-[rgba(255,255,255,.045)] ' +
        'max-600:grid-cols-1 max-600:gap-[2px] max-600:py-3 max-600:pr-2 max-600:pl-[30px] ' +
        'before:absolute before:top-[22px] before:left-0 before:size-[11px] before:rounded-[50%] before:bg-gold-500 before:shadow-[0_0_0_4px_rgba(236,183,60,.14)] max-600:before:top-[18px] ' +
        'before:[transition:scale_.3s_var(--ease-brand-out),box-shadow_.3s_var(--ease-brand)] ' +
        'hover:before:scale-130 hover:before:shadow-[0_0_0_6px_rgba(236,183,60,.18),0_0_18px_rgba(236,183,60,.65)]'
      }
    >
      {/* design change 8: time weight 500 → 600, so start times are easier to scan */}
      <span className="text-t-md font-semibold whitespace-nowrap text-gold-300 tabular-nums">{slot.time}</span>
      <span className={`text-t-md leading-[1.4] ${slot.break ? 'text-text-soft' : ''}`}>
        {slot.kind && <><b className="font-semibold text-gold-500">{slot.kind}</b><i className="mx-[.4em] not-italic text-text-faint">|</i></>}
        {slot.title}
        {slot.desc && <span className="mt-[6px] block text-t-base text-text-soft">{slot.desc}</span>}
        <Participants slot={slot} labels={labels} />
      </span>
    </li>
  )
}

// 15.12.2026: who speaks in a slot, under its description. The moderator (or a keynote's speaker) on
// a line of its own, then the panellists inline, separated by commas and wrapping naturally.
// Each person: "Name (Organisation)"; gold labels, white semibold names, light grey organisations.
function Participants({ slot, labels }) {
  const { moderator, speaker, speakers = [], panellists = [] } = slot
  if (!moderator && !speaker && !speakers.length && !panellists.length) return null
  const person = (p) => (
    <>
      <span className="font-semibold text-text">{p.name}</span>
      {p.org && <span className="text-text-soft"> ({p.org})</span>}
    </>
  )
  const line = 'block text-t-sm leading-normal'
  return (
    <span className="mt-[10px] block space-y-[3px]">
      {speaker && <span className={line}><span className="font-semibold text-gold-500">{labels.speaker}</span> {person(speaker)}</span>}
      {/* 21.12.2026: several speakers in one slot (the official opening), inline like the panellists */}
      {speakers.length > 0 && (
        <span className={line}>
          <span className="font-semibold text-gold-500">{labels.speakers}</span>{' '}
          {speakers.map((p, i) => <span key={p.name}>{person(p)}{i < speakers.length - 1 && ', '}</span>)}
        </span>
      )}
      {moderator && <span className={line}><span className="font-semibold text-gold-500">{labels.moderator}</span> {person(moderator)}</span>}
      {panellists.length > 0 && (
        <span className={line}>
          <span className="font-semibold text-gold-500">{panellists.length > 1 ? labels.panellists : labels.panellist}</span>{' '}
          {panellists.map((p, i) => <span key={p.name}>{person(p)}{i < panellists.length - 1 && ', '}</span>)}
        </span>
      )}
    </span>
  )
}
