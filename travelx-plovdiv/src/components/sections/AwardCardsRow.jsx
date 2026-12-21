import { useCallback, useEffect, useLayoutEffect, useRef } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { CARDS } from '../../content/awardCards.js'
import { asset } from '../../lib/paths.js'
import { ChevronIcon } from '../ui/icons.jsx'

// a card is var(--w) wide: clamp(160px,15.5vw,226px), 60vw on phones
const CARD_SIZES = '(max-width:600px) 60vw, 226px'

// Original .cf: a row of award cards with the selection brought slightly
// forward. Arrows, dots, a click on another card, swipe and the arrow keys
// move the selection (wrapping at both ends). If the row is wider than the
// screen it slides so the selected card stays in the middle.
// Awards per navigation dot: three dots for the nine awards.
const GROUP = 3

// The carousel itself, shared by the homepage's Awards section (AwardsCarousel.jsx: a card click
// opens the nomination popup) and the Awards page (2.3.0, AwardsBoard.jsx: a card click shows
// that category's nominees). The page that uses it holds the selection:
//   cur            the selected award (0–8)
//   onMove(i)      arrows, dots, swipe and the arrow keys ask for award i (already wrapped)
//   onCardClick(k) a click on card k
//   cardButton     the label drawn on the cards (content awards.cardButton on the homepage)
//   cardProps(k)   the card button's accessible name and state (aria-*)
//   cardRefs       optional: the card buttons, for giving focus back
export default function AwardCardsRow({ cur, onMove, onCardClick, cardButton, cardProps, cardRefs }) {
  const { awards } = useContent()
  const lang = useLang()
  const cfRef = useRef(null), viewRef = useRef(null), stageRef = useRef(null)
  const itemRefs = useRef([])
  const cfReveal = useReveal(cfRef)
  const n = CARDS.length
  const go = (i) => onMove((i + n) % n)

  // centre the row if it fits, otherwise slide it to centre the selected card
  const place = useCallback(() => {
    const vw = viewRef.current.clientWidth, cw = stageRef.current.scrollWidth, it = itemRefs.current[cur]
    const tx = cw <= vw ? (vw - cw) / 2 : vw / 2 - (it.offsetLeft + it.offsetWidth / 2)
    stageRef.current.style.transform = `translateX(${tx}px)`
  }, [cur])
  useLayoutEffect(place, [place])
  useEffect(() => {
    window.addEventListener('resize', place)
    return () => window.removeEventListener('resize', place)
  }, [place])

  // swipe: a horizontal drag of more than 40px moves the selection, and the
  // click that ends the drag is swallowed so it doesn't count as a card click
  const drag = useRef({ x: null, swiped: false })
  const onPointerDown = (e) => { drag.current = { x: e.clientX, swiped: false } }
  const onPointerUp = (e) => {
    if (drag.current.x === null) return
    const dx = e.clientX - drag.current.x
    drag.current.x = null
    if (Math.abs(dx) > 40) { drag.current.swiped = true; go(cur + (dx < 0 ? 1 : -1)) }
  }
  const onClickCapture = (e) => {
    if (drag.current.swiped) { e.preventDefault(); e.stopPropagation(); drag.current.swiped = false }
  }

  const onKeyDown = (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1) }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1) }
  }

  return (
    <div
      ref={cfRef}
      role="region"
      aria-roledescription={awards.roledescription}
      aria-label={awards.label}
      onKeyDown={onKeyDown}
      className={`[--w:clamp(160px,15.5vw,226px)] max-600:[--w:60vw] ${cfReveal}`}
    >
      <div ref={viewRef} className="mx-[calc((100%-100vw)/2)] overflow-x-clip pt-[18px] pb-[26px]">
        <ul
          ref={stageRef}
          onPointerDown={onPointerDown}
          onPointerUp={onPointerUp}
          onClickCapture={onClickCapture}
          onDragStart={(e) => e.preventDefault()}
          className="relative flex w-max touch-pan-y gap-[clamp(12px,1.4vw,20px)] transition-transform duration-500 ease-brand-out motion-reduce:transition-none"
        >
          {CARDS.map((card, k) => {
            const on = k === cur
            return (
              <li
                key={card.file}
                ref={(el) => { itemRefs.current[k] = el }}
                role="group"
                aria-roledescription={awards.slideRoledescription}
                aria-label={awards.slideLabels[k]}
                className={
                  'w-(--w) flex-none [transition:scale_.45s_var(--ease-brand-out),filter_.45s_var(--ease-brand-out)] motion-reduce:transition-none ' +
                  (on ? 'relative z-1 scale-104' : 'scale-94 cursor-pointer brightness-62 hover:brightness-80')
                }
              >
                {/* the title and label drawn over the photo are visual only, so they are not read
                    twice; the accessible name comes from cardProps */}
                <button
                  type="button"
                  ref={cardRefs ? (el) => { cardRefs.current[k] = el } : undefined}
                  {...cardProps(k)}
                  tabIndex={on ? 0 : -1}
                  onClick={() => onCardClick(k)}
                  className={
                    '@container group relative block aspect-[1284/2280] w-full cursor-pointer overflow-hidden rounded-md bg-bg-raised text-left ' +
                    // design change 9 (originals in DESIGN-CHANGES.md): a faint hairline edge on every
                    // card; the selected card's hover ring is a crisp 1px gold instead of solid 2px
                    'after:pointer-events-none after:absolute after:inset-0 after:rounded-[inherit] after:shadow-[inset_0_0_0_1px_var(--color-hair)] ' +
                    'after:transition-shadow after:duration-[220ms] after:ease-out motion-reduce:after:transition-none ' +
                    (on ? 'shadow-[0_16px_30px_rgba(0,0,0,.4)] hover:after:shadow-[inset_0_0_0_1px_rgba(236,183,60,.75)]' : '')
                  }
                >
                  <picture className="block h-full">
                    <source type="image/avif" srcSet={`${asset(card.img + '-360.avif')} 360w, ${asset(card.img + '-640.avif')} 640w`} sizes={CARD_SIZES} />
                    <img
                      src={asset(card.img + '.jpg')}
                      alt=""
                      width="560"
                      height={card.h}
                      loading="lazy"
                      decoding="async"
                      className="h-full w-full object-cover"
                    />
                  </picture>
                  {/* Title and button as on the designer's cards, sized in card widths (cqw, measured
                      on the 560px artwork) so they scale with the card exactly like the baked-in
                      text did. The photographs carry their own dark fade at the bottom. The
                      "button" is a label inside the card's button, not a second control. */}
                  <span aria-hidden="true" className="pointer-events-none absolute inset-x-0 bottom-0 flex flex-col items-start px-[8.9cqw] pb-[11.4cqw]">
                    {/* Bulgarian is set 8% smaller: its Cyrillic letters (Roboto) are wider than
                        Asap, and at the English size its longest word, АЛТЕРНАТИВНИЯ, would not fit
                        the card. max-w-full keeps any text inside the card's margins. */}
                    <span lang={lang} className={'block max-w-full leading-[1.228] font-semibold tracking-[.01em] text-white uppercase [overflow-wrap:break-word] ' + (lang === 'bg' ? 'text-[9.4cqw]' : 'text-[10.2cqw]')}>
                      {awards.cardLines
                        ? awards.cardLines[k].map((line, i) => <span key={i} className="block">{line}</span>)
                        : awards.titles[k]}
                    </span>
                    <span className="mt-[5.2cqw] inline-flex h-[9.3cqw] min-w-[43.6cqw] items-center justify-center rounded-[.9cqw] bg-gold-500 px-[4.6cqw] text-[4.5cqw] leading-none font-semibold whitespace-nowrap text-black uppercase">
                      {cardButton}
                    </span>
                  </span>
                </button>
              </li>
            )
          })}
        </ul>
      </div>
      {/* design change 11 (originals in DESIGN-CHANGES.md): three group dots instead of nine.
          The carousel still moves one award at a time; a dot shows which group of three the
          selected award is in, and a click selects the middle award of that group. */}
      <div className="mt-(--s-3) flex items-center justify-center gap-(--s-5)">
        <AwardButton label={awards.prevLabel} dir={-1} onClick={() => go(cur - 1)} />
        <div className="flex">
          {awards.groupLabels.map((label, g) => {
            const on = Math.floor(cur / GROUP) === g
            return (
              <button
                key={label}
                type="button"
                aria-label={label}
                aria-current={on ? 'true' : 'false'}
                onClick={() => go(g * GROUP + 1)}
                className="grid size-6 place-items-center"
              >
                <span
                  className={
                    'block size-2 rounded-[50%] transition-colors duration-200 ease-out motion-reduce:transition-none ' +
                    (on ? 'bg-gold-500' : 'bg-hair-strong')
                  }
                />
              </button>
            )
          })}
        </div>
        <AwardButton label={awards.nextLabel} dir={1} onClick={() => go(cur + 1)} />
      </div>
    </div>
  )
}

// Design change 11: a 44×44px tap area holding a smaller dark round button with a
// hairline edge and a thin chevron; edge and chevron turn gold on hover.
function AwardButton({ label, dir, onClick }) {
  return (
    <button type="button" aria-label={label} onClick={onClick} className="group grid size-11 place-items-center rounded-[50%]">
      <span
        className={
          'grid size-9 place-items-center rounded-[50%] border border-hair-strong bg-bg-sunk text-text ' +
          'transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none group-hover:border-gold-500 group-hover:text-gold-500'
        }
      >
        <ChevronIcon dir={dir} size={18} strokeWidth={1.5} />
      </span>
    </button>
  )
}
