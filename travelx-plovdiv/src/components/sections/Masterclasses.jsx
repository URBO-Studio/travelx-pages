import { useEffect, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { asset } from '../../lib/paths.js'
import SectionHeading from '../ui/SectionHeading.jsx'
import MasterclassDialog from './MasterclassDialog.jsx'

// Light position and angle of each card's stage light, as on the original.
const LIGHTS = [
  { '--lx': '28%', '--tilt': '-14deg' },
  { '--lx': '72%', '--tilt': '14deg' },
  { '--lx': '40%', '--tilt': '-6deg' },
  { '--lx': '62%', '--tilt': '8deg' },
]

const ART_CLASS =
  'absolute top-[46%] left-1/2 -translate-1/2 drop-shadow-[0_0_28px_rgba(236,183,60,.35)] ' +
  '[transition:translate_.6s_var(--ease-brand-out),scale_.6s_var(--ease-brand-out),filter_.4s_var(--ease-brand)] ' +
  'group-hover:scale-106 group-hover:drop-shadow-[0_0_40px_rgba(236,183,60,.5)]'

// Original .mc__grid: four slots. A slot with a masterclass (host, title, art, desc; 01.12.2026)
// shows its host in gold and its title above the stage, its photo filling the stage in place of the X, and
// opens the full text in a popup (MasterclassDialog); a "coming soon" slot keeps the gold X, its
// time, and links to the tickets. The cards are a subgrid, so the text above each stage takes the
// height of the tallest one in its row and the stages stay level.
export default function Masterclasses() {
  const { masterclasses } = useContent()
  const headRef = useRef(null), gridRef = useRef(null)
  const headReveal = useReveal(headRef), gridReveal = useReveal(gridRef)
  const [open, setOpen] = useState(null) // index of the masterclass shown in the popup
  const cardRefs = useRef([]), lastOpen = useRef(null)

  // back on the card once the popup has closed, without moving the page
  useEffect(() => {
    if (open !== null) { lastOpen.current = open; return }
    if (lastOpen.current !== null && window.location.hash !== '#tickets') cardRefs.current[lastOpen.current]?.focus({ preventScroll: true })
    lastOpen.current = null
  }, [open])

  const stage = (card, i) => (
    <div style={LIGHTS[i]} className="mc-stage relative isolate aspect-[290/219] overflow-hidden rounded-md">
      {card.photo ? (
        // the supplied photo (01.12.2026), cropped to the card's 290:219; it grows a little on hover
        // like the X. Decorative: the host and title are right above it.
        <picture>
          <source type="image/avif" srcSet={`${asset(card.photo + '-480.avif')} 480w, ${asset(card.photo + '-960.avif')} 960w`} sizes="(max-width: 600px) 46vw, (max-width: 1080px) 45vw, 300px" />
          <img
            src={asset(card.photo + '-960.jpg')}
            srcSet={`${asset(card.photo + '-480.jpg')} 480w, ${asset(card.photo + '-960.jpg')} 960w`}
            sizes="(max-width: 600px) 46vw, (max-width: 1080px) 45vw, 300px"
            alt=""
            width="960"
            height="725"
            loading="lazy"
            decoding="async"
            className="absolute inset-0 size-full object-cover [transition:scale_.6s_var(--ease-brand-out)] group-hover:scale-104"
          />
        </picture>
      ) : (
        <svg viewBox="0 0 100 100" aria-hidden="true" className={'w-[40%] ' + ART_CLASS}>
          <use href="#x" fill="url(#gold)" />
        </svg>
      )}
      <span
        className={
          'absolute right-[14px] bottom-[14px] grid size-11 flex-none place-items-center rounded-[50%] bg-white text-ink shadow-[0_6px_18px_rgba(0,0,0,.35)] ' +
          '[transition:translate_.35s_var(--ease-brand-out),background-color_.25s_var(--ease-brand)] group-hover:translate-x-1 group-hover:bg-gold-500 ' +
          'max-600:right-[10px] max-600:bottom-[10px] max-600:size-9'
        }
      >
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
          <path d="M5 12h14M13 6l6 6-6 6" />
        </svg>
      </span>
    </div>
  )

  const cardClass = 'group row-span-2 grid grid-rows-subgrid gap-(--s-3) rounded-md text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500'

  return (
    <section id="masterclasses" className="pb-(--section-y)">
      <div className="wrap">
        <div ref={headRef} className={`mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
          <SectionHeading text={masterclasses.heading} />
        </div>
        <div ref={gridRef} className={`grid grid-cols-4 gap-x-(--s-5) gap-y-0 max-1080:grid-cols-2 max-1080:gap-y-(--s-6) max-600:gap-x-(--s-4) ${gridReveal}`}>
          {masterclasses.cards.map((card, i) =>
            card.host ? (
              <button
                key={card.title}
                ref={(el) => { cardRefs.current[i] = el }}
                type="button"
                aria-haspopup="dialog"
                onClick={() => setOpen(i)}
                className={cardClass + ' cursor-pointer'}
              >
                <div>
                  {/* 16.12.2026: the host on two lines, the name and then the company, so the titles
                      under them start level on every card; the comma stays for screen readers */}
                  <span className="block text-t-md leading-[1.2] font-semibold text-gold-500 max-600:text-t-base">
                    {(() => {
                      const [name, ...org] = card.host.split(', ')
                      return org.length ? <>{name}<span className="sr-only">,</span><br />{org.join(', ')}</> : name
                    })()}
                  </span>
                  <span className="mt-[4px] block text-t-base leading-[1.35] font-normal text-balance text-text max-600:text-t-sm">{card.title}</span>
                  <span className="sr-only">, {masterclasses.dialog.more}</span>
                </div>
                {stage(card, i)}
              </button>
            ) : (
              <a key={card.time} href="#tickets" aria-label={card.ariaLabel} className={cardClass}>
                <div>
                  <span className="text-t-md leading-[1.2] font-semibold text-gold-500 max-600:text-t-base">{card.label}</span>
                  <span className="mt-[2px] block text-t-base font-normal text-text tabular-nums max-600:text-t-sm">{card.time}</span>
                </div>
                {stage(card, i)}
              </a>
            ),
          )}
        </div>
      </div>
      {open !== null && <MasterclassDialog card={masterclasses.cards[open]} onClose={() => setOpen(null)} />}
    </section>
  )
}
