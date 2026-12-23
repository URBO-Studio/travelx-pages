import { useRef } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useCarousel from '../../hooks/useCarousel.js'
import useReveal from '../../hooks/useReveal.js'
import useRowReveal, { REVEAL_EASE, revealClass } from '../../hooks/useRowReveal.js'
import { ChevronIcon } from '../ui/icons.jsx'
import Rail from '../ui/Rail.jsx'
import SectionHeading from '../ui/SectionHeading.jsx'
import { asset } from '../../lib/paths.js'

// LOCAL PREVIEW ONLY: speaker photos, one per card in order; a card without one keeps the
// silhouette. Names and roles are in the content files (speakers.cards), in the same order:
// moving a speaker means moving their line here and in en.js and bg.js. A card with hidden: true
// (10.12.2026) keeps its line and photo here but is left out of the page; the rest close up.
const PHOTOS = [
  { file: 'speaker-photo-9.webp', width: 600, height: 750 }, // Ilin Dimitrov
  { file: 'speaker-photo-4.webp', width: 600, height: 750 }, // Kostadin Dimitrov
  { file: 'speaker-photo-10.webp', width: 600, height: 750 }, // Plamen Panov
  { file: 'speaker-photo-20.webp', width: 600, height: 750 }, // Genoveva Hristova
  { file: 'speaker-photo-18.webp', width: 600, height: 750 }, // Daniela Stoeva
  { file: 'speaker-photo-38.webp', width: 600, height: 750 }, // Yuliana Yordanova
  { file: 'speaker-photo-19.webp', width: 600, height: 750 }, // Natalia Gadzheva
  { file: 'speaker-photo-13.webp', width: 600, height: 750 }, // Svetoslav Georgiev
  { file: 'speaker-photo-14.webp', width: 600, height: 750 }, // Shakir Ahmedov
  { file: 'speaker-photo-15.webp', width: 600, height: 750 }, // Gencho Genchev
  { file: 'speaker-photo-16.webp', width: 600, height: 750 }, // Anton Penev
  { file: 'speaker-photo-17.webp', width: 600, height: 750 }, // Aleksandar Kovachev
  { file: 'speaker-photo-21.webp', width: 600, height: 750 }, // Dimitrina Goranova
  { file: 'speaker-photo-22.webp', width: 600, height: 750 }, // Vladimir Kochanov
  { file: 'speaker-photo-6.webp', width: 600, height: 750 }, // Hristo Yanev
  { file: 'speaker-photo-11.webp', width: 600, height: 750 }, // Andrey Lilov
  { file: 'speaker-photo-12.webp', width: 600, height: 750 }, // Milena Draganova
  { file: 'speaker-photo-2.webp', width: 600, height: 750 }, // Preslav Bobev
  { file: 'speaker-photo-23.webp', width: 600, height: 750 }, // Kostadin Shankov
  { file: 'speaker-photo-24.webp', width: 600, height: 750 }, // Hugues Boutin
  { file: 'speaker-photo-25.webp', width: 600, height: 750 }, // Teodora Zhilkova
  { file: 'speaker-photo-28.webp', width: 600, height: 750 }, // Krasimir Stavrev
  { file: 'speaker-photo-26.webp', width: 600, height: 750 }, // Amelia Gesheva
  { file: 'speaker-photo-29.webp', width: 600, height: 750 }, // Elitsa Stoilova
  { file: 'speaker-photo-27.webp', width: 600, height: 750 }, // Lyubozar Fratev
  { file: 'speaker-photo-30.webp', width: 600, height: 750 }, // Yuliana Decheva
  { file: 'speaker-photo-31.webp', width: 600, height: 750 }, // Martin Bakardzhiev
  { file: 'speaker-photo-32.webp', width: 600, height: 750 }, // Krasimir Aleksandrov
  { file: 'speaker-photo-33.webp', width: 600, height: 750 }, // Teodora Arsova
  { file: 'speaker-photo-34.webp', width: 600, height: 750 }, // Eleonora Mihova
  { file: 'speaker-photo-35.webp', width: 600, height: 750 }, // Doncho Donchev
  { file: 'speaker-photo-36.webp', width: 600, height: 750 }, // Dimitar Trendafilov
  { file: 'speaker-photo-40.webp', width: 600, height: 750 }, // Iva Gatseva (new photo 17.12.2026; the earlier one was speaker-photo-37.webp)
  { file: 'speaker-photo-39.webp', width: 600, height: 750 }, // Dimo Zhelev
  { file: 'speaker-photo-41.webp', width: 600, height: 750 }, // Desislava Dimova (19.12.2026)
  { file: 'speaker-photo-8.webp', width: 600, height: 750 }, // Aleksandar Aleksiev
  { file: 'speaker-photo-42.webp', width: 600, height: 750 }, // Milena Zheleva (19.12.2026)
  { file: 'speaker-photo-43.webp', width: 600, height: 750 }, // Antoaneta Ignatova (21.12.2026)
  { file: 'speaker-photo-44.webp', width: 600, height: 750 }, // Marina Begletsova (21.12.2026)
  { file: 'speaker-photo-45.webp', width: 600, height: 750 }, // Laura Sanchez (21.12.2026)
  { file: 'speaker-photo-46.webp', width: 600, height: 750 }, // Petranka Nedelcheva (21.12.2026)
  { file: 'speaker-photo-51.webp', width: 600, height: 750 }, // Nina Chamova (21.12.2026)
  { file: 'speaker-photo-47.webp', width: 600, height: 750 }, // Anna Bozhkova (21.12.2026)
  { file: 'speaker-photo-49.webp', width: 600, height: 750 }, // Petya Rusinova (21.12.2026)
  { file: 'speaker-photo-50.webp', width: 600, height: 750 }, // Anita Velinova (21.12.2026)
  { file: 'speaker-photo-48.webp', width: 600, height: 750 }, // Nedim Jasic (21.12.2026; off 22.12, card back 23.12.2026)
  { file: 'speaker-photo-3.webp', width: 600, height: 750 }, // Vesna Baltina
  { file: 'speaker-photo-7.webp', width: 600, height: 750 }, // Dinko Todorov
  { file: 'speaker-photo-52.webp', width: 600, height: 750 }, // Julie Sloan (23.12.2026)
  { file: 'speaker-photo-53.webp', width: 600, height: 750 }, // Kliment Yonchev (23.12.2026)
  { file: 'speaker-photo-54.webp', width: 600, height: 750 }, // Sirma Ivanova (23.12.2026)
]

// the first row (desktop) / the carousel (tablets, phones); the rest sit in rows below
const VISIBLE = 5

// Original .speakers: five cards across the container. Below 900px there is no sideways
// scrolling at all: the first five become ordinary rows like the rest (three across on tablets,
// one card per row on phones, centred and at most 340px wide), so the arrows and the rail
// never show there (useCarousel finds no overflow).
// More than five speakers: the rest sit below in rows of the same card size, always open;
// the cards appear row by row as the reader scrolls down (08.12.2026): a whole row fades in and
// rises 20px at once, over 1000ms, never card by card; rows that come into view together start
// one after another from the top, 250ms apart (useRowReveal with { rowDelay }). The rows follow
// the real grid (five, three or one across). Once shown they stay; with reduced motion they are
// all simply there.
export default function Speakers() {
  const { speakers } = useContent()
  const headRef = useRef(null), trackRef = useRef(null), barRef = useRef(null)
  const headReveal = useReveal(headRef)
  const car = useCarousel(trackRef, barRef)
  // each card with its photo (paired by position first), then the hidden ones left out
  const cards = speakers.cards.map((card, i) => ({ card, photo: PHOTOS[i] })).filter(({ card }) => !card.hidden)
  const first = cards.slice(0, VISIBLE), more = cards.slice(VISIBLE)
  const [revealRef, shown, delay] = useRowReveal(cards.length, { rowDelay: ROW_DELAY_MS })

  return (
    <section id="speakers" className="pb-(--section-y)">
      <div ref={revealRef} className="wrap">
        <div
          ref={headRef}
          className={`mb-[clamp(36px,5vw,72px)] grid grid-cols-[1fr_auto_1fr] items-center gap-(--s-5) max-900:grid-cols-[1fr_auto] ${headReveal}`}
        >
          <SectionHeading text={speakers.heading} className="col-[2] max-900:col-[1] max-900:text-left" />
          <div className={`col-[3] flex gap-2 justify-self-end max-900:col-[2] ${car.overflow ? '' : 'invisible'}`}>
            <CarButton label={speakers.prevLabel} dir={-1} disabled={car.atStart} onClick={() => car.scroll(-1)} />
            <CarButton label={speakers.nextLabel} dir={1} disabled={car.atEnd} onClick={() => car.scroll(1)} />
          </div>
        </div>

        <ul
          ref={trackRef}
          tabIndex={0}
          aria-label={speakers.listLabel}
          onKeyDown={car.onKeyDown}
          className={
            // -mt-2 pt-2: 8px of room above the cards inside the track, so a card lifted on hover
            // isn't cut off at the top; the spacing on the page stays the same
            '-mt-2 grid grid-flow-col gap-(--s-5) overflow-x-auto overflow-y-hidden pt-2 overscroll-x-contain snap-x snap-mandatory scroll-smooth pb-[10px] ' +
            '[scrollbar-width:none] [&::-webkit-scrollbar]:hidden ' +
            'auto-cols-[calc((100%-4*var(--s-5))/5)] ' +
            // below 900px: plain rows, nothing to scroll sideways
            'max-900:grid-flow-row max-900:grid-cols-[repeat(3,30%)] max-900:overflow-visible max-900:snap-none max-900:pb-0 ' +
            'max-600:grid-cols-[min(100%,340px)] max-600:justify-center'
          }
        >
          {first.map(({ card, photo }, i) => <SpeakerCard key={i} index={i} card={card} photo={photo} shown={shown[i]} delay={delay[i]} />)}
        </ul>
        <Rail barRef={barRef} visible={car.overflow} className="max-900:hidden" />

        {more.length > 0 && (
          // the further rows: the same card width as the row above at every size (five, then
          // 30% and one 340px card like the rows above). Desktop: the rail above keeps its space
          // while hidden (10px track padding + 24px + 3px), so the rows start 13px higher, leaving
          // the same 24px between rows as between cards; below 900px there is no rail and they
          // sit 24px under the cards above.
          <ul
            aria-label={speakers.moreLabel}
            className="-mt-[13px] grid grid-cols-5 gap-(--s-5) max-900:mt-0 max-900:grid-cols-[repeat(3,30%)] max-900:pt-(--s-5) max-600:grid-cols-[min(100%,340px)] max-600:justify-center"
          >
            {more.map(({ card, photo }, i) => (
              <SpeakerCard key={i} index={VISIBLE + i} card={card} photo={photo} shown={shown[VISIBLE + i]} delay={delay[VISIBLE + i]} />
            ))}
          </ul>
        )}
      </div>
    </section>
  )
}

// shown: false while the card's row waits to be revealed (useRowReveal).
// Hover (only on devices with a mouse; touch screens never keep it on): the card lifts 6px,
// its edge turns gold and the photo grows 3%, all in 300ms; the name and role stay as they are.
const HOVER_T = `translate 300ms ${REVEAL_EASE}`
// the speakers' own reveal: slower and gentler than the other sections' (700ms, 25px)
const ROW_DELAY_MS = 250, REVEAL_MS = 1000, RISE = 20
const cardTransition = (delay) =>
  `opacity ${REVEAL_MS}ms ${REVEAL_EASE} ${delay}ms, transform ${REVEAL_MS}ms ${REVEAL_EASE} ${delay}ms, ${HOVER_T}`
function SpeakerCard({ card, photo, index, shown, delay = 0 }) {
  return (
    <li
      data-reveal={index}
      style={{ transition: cardTransition(delay) }}
      className={
        // the scroll reveal: opacity and transform only, never the card's size or place
        revealClass(shown, RISE) + 'group hover:-translate-y-1.5 ' +
        // @container: the text block below adapts to the card's own width
        '@container relative isolate flex aspect-[4/5] snap-start flex-col items-center justify-end overflow-hidden rounded-md px-3 pb-[clamp(16px,1.6vw,20px)] text-center ' +
        'bg-[linear-gradient(180deg,#3b3b3b_0%,#2f2f2f_100%)] ' +
        'after:pointer-events-none after:absolute after:inset-0 after:-z-1 after:bg-[linear-gradient(180deg,transparent_45%,rgba(0,0,0,.9)_100%)] ' +
        // design change 6 (originals in DESIGN-CHANGES.md): a hairline edge drawn above the
        // overlay, so it stays visible along the dark bottom, turning soft gold on hover
        'before:pointer-events-none before:absolute before:inset-0 before:z-1 before:rounded-[inherit] before:shadow-[inset_0_0_0_1px_var(--color-hair)] ' +
        'before:transition-shadow before:duration-300 before:ease-out hover:before:shadow-[inset_0_0_0_1px_rgba(236,183,60,.7)]'
      }
    >
      {photo ? (
        // over the card's own grey, so transparent parts of a photo show the same card
        <img
          src={asset(photo.file)}
          alt=""
          width={photo.width}
          height={photo.height}
          loading="lazy"
          decoding="async"
          className="absolute inset-0 -z-2 h-full w-full object-cover object-[50%_20%] transition-[scale] duration-300 ease-brand-out group-hover:scale-103"
        />
      ) : (
        <span className="absolute inset-0 -z-2 flex items-end justify-center">
          <svg viewBox="0 0 200 180" aria-hidden="true" className="-mb-[4%] h-auto w-[118%] max-w-none flex-none">
            <use href="#person" fill="url(#sil)" />
          </svg>
        </span>
      )}
      {/* name and position as one compact group, anchored to the bottom of the card (the card's
          own bottom padding): the position at the bottom, the name right above it, 2px apart.
          Longer text simply grows upwards. On narrow cards (text area under 150px, so cards
          under about 175px) the group reaches 6px closer to each edge, so fewer lines wrap. */}
      <div className="flex w-full flex-col justify-end gap-[2px] @max-[150px]:w-[calc(100%+12px)]">
        <span className="block text-t-md leading-[1.25] font-semibold text-gold-500">{card.name}</span>
        {/* 16.12.2026: with a mouse only the name shows; the position opens above the card's bottom
            on hover (speaker-role in index.css). On touch screens, with no hover, it is always shown.
            Long words such as web addresses may break, so they never run past the card. */}
        <span className="speaker-role">
          <span className="block text-t-sm leading-[1.35] [overflow-wrap:anywhere] text-text">{card.role}</span>
        </span>
      </div>
    </li>
  )
}

// Original .car__btn: the board's grey square chevron.
function CarButton({ label, dir, disabled, onClick }) {
  return (
    <button
      type="button"
      aria-label={label}
      disabled={disabled}
      onClick={onClick}
      className={
        'grid size-10 place-items-center rounded-sm bg-[#5b5b5b] text-white transition-[background-color,opacity] duration-200 ease-brand ' +
        'enabled:hover:bg-gold-500 enabled:hover:text-ink disabled:cursor-default disabled:opacity-30'
      }
    >
      <ChevronIcon dir={dir} />
    </button>
  )
}
