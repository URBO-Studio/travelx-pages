import { useRef } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import useCarousel from '../../hooks/useCarousel.js'
import useReveal from '../../hooks/useReveal.js'
import { asset } from '../../lib/paths.js'
import Rail from '../ui/Rail.jsx'
import SectionHeading from '../ui/SectionHeading.jsx'

// Each tile is the designer's photograph without text (`img`), with its headline drawn over it in
// the page's language (content `topics.cards`, one entry per tile in this order). Tiles are never
// cropped: each tile's share of its row is its own aspect ratio (--ar), which gives every tile in
// a row the same height. Rows of 3 / 3 / 4 as on the board. `alt` is the index into the
// language's topics.alts.
//
// `text` places the headline as on the original English artwork, measured there in % of the tile
// HEIGHT (the designer kept the type the same height on every tile): `x` is the left edge of the
// letters; `bottom` the gap under the last line's baseline, or `top` the gap above the first
// line's capitals. Every headline now sits at the bottom: "Getting here" was at the top on the
// artwork and was moved down (2.1.7) to sit like its neighbours, keeping its left edge. Its photo
// has its dark fade at the top (where the text was), and the bottom is a bright sunset, so `fade`
// adds a dark fade at the bottom like the one in the neighbours' photos: without it, white text
// there had about 3:1 contrast; with it, 7 to 9:1, as on the neighbouring tiles.
const ROWS = [
  [
    { file: 'topic-common-voice', img: 'topic-common-voice-photo', ar: 1.1839, w: 528, h: 446, srcset: [480, 528], sizes: '(max-width:900px) 86vw, 36vw', text: { x: 10.1, bottom: 9.6 } },
    { file: 'topic-getting-here', img: 'topic-getting-here-photo', ar: 0.9889, w: 446, h: 451, srcset: [446], sizes: '(max-width:900px) 72vw, 30vw', text: { x: 8.0, bottom: 9.85 }, fade: true },
    { file: 'topic-buy-bulgaria', img: 'topic-buy-bulgaria-photo', ar: 1.1861, w: 529, h: 446, srcset: [480, 529], sizes: '(max-width:900px) 86vw, 36vw', text: { x: 10.1, bottom: 10.1 } },
  ],
  [
    { file: 'topic-events', img: 'topic-events-photo', ar: 1.0068, w: 444, h: 441, srcset: [444], sizes: '(max-width:900px) 72vw, 31vw', text: { x: 10.7, bottom: 9.3 } },
    { file: 'topic-sun-ski', img: 'topic-sun-ski-photo', ar: 1.0065, w: 800, h: 794, srcset: [480, 960], sizes: '(max-width:900px) 72vw, 31vw', text: { x: 10.45, bottom: 9.2 } },
    { file: 'topic-flavours', img: 'topic-flavours-photo', ar: 1.1865, w: 800, h: 674, srcset: [480, 960], sizes: '(max-width:900px) 86vw, 37vw', text: { x: 10.1, bottom: 15.9 } },
  ],
  [
    { file: 'topic-place-to-stay', img: 'topic-place-to-stay-photo', ar: 1.0071, w: 800, h: 794, srcset: [480, 960], sizes: '(max-width:900px) 72vw, 25vw', text: { x: 10.3, bottom: 18.0 } },
    { file: 'topic-ai', img: 'topic-ai-photo', ar: 1.0065, w: 800, h: 795, srcset: [480, 960], sizes: '(max-width:900px) 72vw, 25vw', text: { x: 10.3, bottom: 9.8 } },
    { file: 'topic-data', img: 'topic-data-photo', ar: 1.0071, w: 800, h: 794, srcset: [480, 960], sizes: '(max-width:900px) 72vw, 25vw', text: { x: 10.45, bottom: 7.8 } },
    { file: 'topic-traveller', img: 'topic-traveller-photo', ar: 1.0065, w: 800, h: 795, srcset: [480, 960], sizes: '(max-width:900px) 72vw, 25vw', text: { x: 10.3, bottom: 8.8 } },
  ],
]

// Headline type, in tile heights (--th). Asap capitals are 0.71 em; on the artwork they are 5.17%
// of the tile height, emphasis lines ("TRAVEL.", "MEASURE", "ARE WE?") 6.45%, lines 8.65% apart.
// Kinds in content: 'l' light (300), 's' light and 9% smaller (the long last line of "Finding a
// common voice"), 'b' bold (700), 'B' bold and larger.
const FS = { l: 0.0728, s: 0.0665, b: 0.0728, B: 0.0908 }
const LH = 1.188
// distance from a line box's bottom to its baseline, and from its top to the capitals, in em
// (Asap: ascent 0.93, descent 0.21, so half-leading (1.188 - 1.14) / 2)
const UNDER_BASELINE = 0.024 + 0.21, OVER_CAPS = 0.024 + 0.93 - 0.71

function Headline({ lines, text, lang }) {
  const th = (f) => `calc(var(--th) * ${f.toFixed(5)})`
  const first = lines[0][1], last = lines[lines.length - 1][1]
  const place = text.top !== undefined
    ? { top: th(text.top / 100 - FS[first] * OVER_CAPS) }
    : { bottom: th(text.bottom / 100 - FS[last] * UNDER_BASELINE) }
  return (
    // visual only: the image's alt text carries the headline for screen readers
    <span
      aria-hidden="true"
      lang={lang}
      // --th is the tile height: the figure is the size container, --ar its aspect ratio
      className="pointer-events-none absolute text-white uppercase [--th:calc(100cqw/var(--ar))]"
      // right: a safety margin only (a too long line wraps); the designer ran one line to 92.6%
      style={{ left: th(text.x / 100), right: th(0.025), ...place }}
    >
      {lines.map(([words, kind], i) => (
        <span
          key={i}
          className={'block [overflow-wrap:break-word] ' + (kind === 'l' || kind === 's' ? 'font-light' : 'font-bold')}
          style={{ fontSize: th(FS[kind]), lineHeight: LH }}
        >
          {words}
        </span>
      ))}
    </span>
  )
}

// Below 900px the rows dissolve into one swipeable strip of equal-height tiles.
export default function Topics() {
  const { topics } = useContent()
  const lang = useLang()
  const headRef = useRef(null), trackRef = useRef(null), barRef = useRef(null)
  const headReveal = useReveal(headRef), trackReveal = useReveal(trackRef)
  const car = useCarousel(trackRef, barRef)
  let n = 0

  return (
    <section id="topics" className="pb-(--section-y)">
      <div ref={headRef} className={`wrap mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
        <SectionHeading text={topics.heading} />
      </div>
      <div>
        <div
          ref={trackRef}
          // design change 16 (originals in DESIGN-CHANGES.md): wider gaps between tiles,
          // 26px on desktop (rows and columns), 22px in the tablet strip, 18px on phones
          className={
            'mx-auto grid max-w-[1920px] gap-[26px] ' +
            'max-900:flex max-900:gap-[22px] max-600:gap-[18px] max-900:overflow-x-auto max-900:overscroll-x-contain max-900:snap-x max-900:snap-mandatory ' +
            'max-900:px-(--gutter) max-900:scroll-px-(--gutter) max-900:[scrollbar-width:none] max-900:[&::-webkit-scrollbar]:hidden ' + trackReveal
          }
        >
          {ROWS.map((row, r) => (
            <div key={r} className="flex gap-[26px] max-900:contents">
              {row.map((tile) => {
                const k = n++
                return (
                  <figure
                    key={tile.file}
                    style={{ '--ar': tile.ar }}
                    className={
                      '@container relative aspect-(--ar) min-w-0 flex-[var(--ar)_1_0] overflow-hidden bg-bg-raised ' +
                      'max-900:h-[min(72vw,380px)] max-900:w-auto max-900:flex-[0_0_auto] max-900:snap-start ' +
                      // design change 7 (originals in DESIGN-CHANGES.md): no zoom; a soft gold edge on
                      // hover, as on the speaker cards
                      'after:pointer-events-none after:absolute after:inset-0 after:shadow-[inset_0_0_0_1px_rgba(236,183,60,0)] ' +
                      'after:transition-shadow after:duration-200 after:ease-out motion-reduce:after:transition-none hover:after:shadow-[inset_0_0_0_1px_rgba(236,183,60,.45)]'
                    }
                  >
                    <picture className="block h-full">
                      <source type="image/avif" srcSet={tile.srcset.map((s) => `${asset(`${tile.img}-${s}.avif`)} ${s}w`).join(', ')} sizes={tile.sizes} />
                      <img
                        src={asset(`${tile.img}.jpg`)}
                        alt={topics.alts[k]}
                        width={tile.w}
                        height={tile.h}
                        loading="lazy"
                        decoding="async"
                        className="h-full w-full object-cover"
                      />
                    </picture>
                    {tile.fade && (
                      <span aria-hidden="true" className="pointer-events-none absolute inset-0 bg-[linear-gradient(to_top,rgba(0,0,0,.55)_0%,rgba(0,0,0,.45)_45%,rgba(0,0,0,0)_72%)]" />
                    )}
                    <Headline lines={topics.cards[k]} text={tile.text} lang={lang} />
                  </figure>
                )
              })}
            </div>
          ))}
        </div>
        <Rail barRef={barRef} visible={car.overflow} className="hidden max-900:mx-(--gutter) max-900:block" />
      </div>
    </section>
  )
}
