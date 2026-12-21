import { useEffect, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import useRowReveal, { REVEAL_EASE, REVEAL_TRANSITION, revealClass } from '../../hooks/useRowReveal.js'
import { asset } from '../../lib/paths.js'
import SectionHeading from '../ui/SectionHeading.jsx'
import PastEventsGallery, { Placeholder } from './PastEventsGallery.jsx'

// Past editions, in date order (oldest first); the section sits between the partners and the Plovdiv banner.
// To add an edition, add a line here; to add a photo, add its name to that edition's list.
// photos: real photos of that edition, in order; the first is also the card's cover. Each name
// is a set of files in public/assets made by the past-gallery script from the original (the
// originals are kept outside the project):
//   <name>.jpg, <name>-640.avif, <name>-1280.avif   16:9 crop, the card cover
//   <name>-full.jpg, <name>-full.avif                the whole photo, the gallery
//   <name>-thumb.jpg, <name>-thumb.avif              16:9 crop, the gallery thumbnail
// null keeps a "photo coming soon" placeholder in that place until the photo is supplied.
// href: only a page that exists (shown in the gallery as a link; no href, no link).
const EVENTS = [
  { name: 'TravelX Burgas 2025', photos: ['past-burgas-1', 'past-burgas-2', 'past-burgas-3', 'past-burgas-4', 'past-burgas-5', 'past-burgas-6', 'past-burgas-7', 'past-burgas-8'] }, // supplied 24.11.2026
  { name: 'TravelX Sofia 2026', photos: ['past-sofia-1', 'past-sofia-2', 'past-sofia-3', 'past-sofia-4', 'past-sofia-5', 'past-sofia-6', 'past-sofia-7', 'past-sofia-8'] }, // supplied 24.11.2026
  { name: 'TravelX Sliven 2026', photos: ['past-sliven-1', 'past-sliven-2', 'past-sliven-3', 'past-sliven-4', 'past-sliven-5', 'past-sliven-6', 'past-sliven-7', 'past-sliven-8'] }, // supplied 24.11.2026
]

// Three cards across on desktop, one per row below 900px (at most 560px wide, centred); each row
// appears as one as the reader scrolls (useRowReveal, as in Speakers and Partners). A card is a
// button that opens that edition's gallery (PastEventsGallery). Hover (mouse only): the card
// lifts 6px, its edge turns gold, the photo grows 5%, the name turns gold and "View gallery"
// shows, in 380ms; on touch screens "View gallery" is always shown.
export default function PastEvents() {
  const { pastEvents } = useContent()
  const headRef = useRef(null)
  const headReveal = useReveal(headRef)
  const [gridRef, shown] = useRowReveal(EVENTS.length)
  const [open, setOpen] = useState(null) // the index of the edition whose gallery is open
  const cardRefs = useRef([])

  // back on the card that opened it, without moving the page: after the dialog has gone
  // (its own close restores focus first, and an open dialog keeps the page inert)
  const lastOpened = useRef(null)
  const close = () => { lastOpened.current = open; setOpen(null) }
  useEffect(() => {
    if (open !== null || lastOpened.current === null) return
    cardRefs.current[lastOpened.current]?.focus({ preventScroll: true })
    lastOpened.current = null
  }, [open])

  return (
    <section id="past-events" className="pb-(--section-y)">
      <div className="wrap">
        <div ref={headRef} className={`mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
          <SectionHeading text={pastEvents.heading} />
        </div>
        <ul
          ref={gridRef}
          className="grid grid-cols-3 gap-[clamp(20px,2.2vw,32px)] max-900:mx-auto max-900:max-w-[560px] max-900:grid-cols-1"
        >
          {EVENTS.map((event, i) => (
            <li key={event.name} data-reveal={i} style={{ transition: REVEAL_TRANSITION }} className={revealClass(shown[i])}>
              <EventCard
                event={event}
                t={pastEvents}
                buttonRef={(el) => { cardRefs.current[i] = el }}
                onOpen={() => setOpen(i)}
              />
            </li>
          ))}
        </ul>
      </div>
      {open !== null && <PastEventsGallery key={open} event={EVENTS[open]} t={pastEvents} onClose={close} />}
    </section>
  )
}

const HOVER = `380ms ${REVEAL_EASE}`

function EventCard({ event, t, buttonRef, onOpen }) {
  const cover = event.photos[0]
  return (
    <button
      ref={buttonRef}
      type="button"
      aria-haspopup="dialog"
      onClick={onOpen}
      style={{ transition: `translate ${HOVER}` }}
      className={
        'group relative isolate block aspect-video w-full cursor-pointer overflow-hidden rounded-md bg-[linear-gradient(180deg,#3b3b3b_0%,#262626_100%)] text-left hover:-translate-y-1.5 ' +
        'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500 ' +
        // the dark fade at the bottom, under the name
        'after:pointer-events-none after:absolute after:inset-0 after:-z-1 after:bg-[linear-gradient(180deg,transparent_45%,rgba(0,0,0,.85)_100%)] ' +
        // a hairline edge that turns soft gold on hover (as on the speaker cards)
        'before:pointer-events-none before:absolute before:inset-0 before:z-1 before:rounded-[inherit] before:shadow-[inset_0_0_0_1px_var(--color-hair)] ' +
        'before:transition-shadow before:duration-[380ms] before:ease-out hover:before:shadow-[inset_0_0_0_1px_rgba(236,183,60,.7)]'
      }
    >
      {cover ? (
        // decorative: the edition's name is the card's text
        <picture className="absolute inset-0 -z-2">
          <source
            type="image/avif"
            srcSet={`${asset(cover + '-640.avif')} 640w, ${asset(cover + '-1280.avif')} 1280w`}
            sizes="(max-width: 900px) min(100vw, 560px), 33vw"
          />
          <img
            src={asset(cover + '.jpg')}
            alt=""
            width={1280}
            height={720}
            loading="lazy"
            decoding="async"
            style={{ transition: `scale ${HOVER}` }}
            className="h-full w-full object-cover group-hover:scale-105"
          />
        </picture>
      ) : (
        <Placeholder label={t.photoSoon} className="absolute inset-0 -z-2 pb-[14%]" />
      )}
      <span
        style={{ transition: `color ${HOVER}` }}
        className="absolute inset-x-0 bottom-0 px-[clamp(16px,1.8vw,24px)] pb-[clamp(14px,1.6vw,20px)] text-t-xl leading-[1.15] font-semibold text-text group-hover:text-gold-500"
      >
        {event.name}
      </span>
      {/* "View gallery", a small chip in the top right corner: on hover or keyboard focus with a
          mouse, always on touch screens */}
      <span
        style={{ transition: `opacity ${HOVER}, translate ${HOVER}` }}
        className={
          'absolute top-[clamp(10px,1.2vw,14px)] right-[clamp(10px,1.2vw,14px)] z-2 flex items-center gap-[6px] rounded-full border border-[rgba(236,183,60,.45)] ' +
          'bg-[rgba(14,14,14,.62)] px-3 py-[6px] text-t-xs leading-none font-semibold tracking-[.08em] whitespace-nowrap text-gold-500 uppercase backdrop-blur-[6px] ' +
          '-translate-y-1 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100 ' +
          '[@media(hover:none)]:translate-y-0 [@media(hover:none)]:opacity-100'
        }
      >
        <GalleryIcon />
        {t.viewGallery}
      </span>
    </button>
  )
}

function GalleryIcon() {
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true" className="size-4" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round">
      <rect x="7" y="7" width="14" height="12" rx="2" />
      <path d="M17 4H5a2 2 0 0 0-2 2v10" />
      <path d="m21 16-4-4-6 6" />
    </svg>
  )
}
