import { useEffect, useId, useRef, useState } from 'react'
import { asset } from '../../lib/paths.js'

// The photo gallery of one past edition, opened from its card (PastEvents.jsx). Built like the
// awards popup (AwardVoteDialog.jsx) on the native modal <dialog>: the page behind is inert and
// locked where it is (no scrolling, nothing shifts), focus stays inside, Escape closes it; so
// do the X button and a click on the dimmed area around the panel. Then focus goes back to the
// card. One large photo (the whole photo, never cropped), arrows, the place (1 / 3) and the
// thumbnails; arrow keys and, on touch screens, a swipe left or right change the photo. Nothing
// moves by itself. Opening and closing fade and scale slightly (300ms), a new photo fades in;
// with reduced motion both are instant. Only the photo on show is loaded in full.
const CLOSE_MS = 250
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

export default function PastEventsGallery({ event, t, onClose }) {
  const g = t.gallery
  const id = useId()
  const ref = useRef(null), closeRef = useRef(null), downOnBackdrop = useRef(false), touchX = useRef(null)
  const [index, setIndex] = useState(0)
  const [closing, setClosing] = useState(false)
  const photos = event.photos, total = photos.length, photo = photos[index]
  const label = (n) => g.photo.replace('{n}', n).replace('{total}', total)

  useEffect(() => {
    const dialog = ref.current, root = document.documentElement
    // lock the page behind; pad by the scrollbar width so nothing shifts
    const bar = window.innerWidth - root.clientWidth
    const prev = [root.style.overflow, root.style.paddingRight]
    root.style.overflow = 'hidden'
    if (bar) root.style.paddingRight = bar + 'px'
    dialog.showModal()
    closeRef.current.focus() // start on the close button
    return () => {
      dialog.close()
      ;[root.style.overflow, root.style.paddingRight] = prev
    }
  }, [])

  // fade out, then unmount (at once with reduced motion)
  const requestClose = () => {
    if (closing) return
    if (reduced()) return onClose()
    setClosing(true)
    setTimeout(onClose, CLOSE_MS)
  }
  const go = (step) => setIndex((i) => (i + step + total) % total)

  const onPointerDown = (e) => { downOnBackdrop.current = e.target === ref.current }
  const onClick = (e) => { if (downOnBackdrop.current && e.target === ref.current) requestClose() }
  const onCancel = (e) => { e.preventDefault(); requestClose() }
  const onKeyDown = (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(1) }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1) }
  }
  // a horizontal swipe of 40px or more changes the photo; vertical movement is left alone
  const onTouchStart = (e) => { touchX.current = [e.touches[0].clientX, e.touches[0].clientY] }
  const onTouchEnd = (e) => {
    if (!touchX.current) return
    const dx = e.changedTouches[0].clientX - touchX.current[0], dy = e.changedTouches[0].clientY - touchX.current[1]
    touchX.current = null
    if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1)
  }

  const fade = 'transition-[opacity,scale] duration-300 ease-out motion-reduce:transition-none '
  const roundButton =
    'grid size-11 cursor-pointer place-items-center rounded-[50%] border border-hair-strong bg-[rgba(14,14,14,.6)] text-text backdrop-blur-[6px] ' +
    'transition-[border-color,color] duration-200 ease-out motion-reduce:transition-none hover:border-gold-500 hover:text-gold-500 ' +
    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 '

  return (
    <dialog
      ref={ref}
      aria-labelledby={`${id}-title`}
      onPointerDown={onPointerDown}
      onClick={onClick}
      onCancel={onCancel}
      onKeyDown={onKeyDown}
      className={
        'm-0 h-dvh max-h-none w-full max-w-none overflow-hidden bg-transparent p-4 text-text open:grid open:place-items-center max-600:p-0 ' +
        // the dimmed, slightly blurred page behind
        'backdrop:bg-[rgba(0,0,0,.72)] backdrop:backdrop-blur-[6px] backdrop:transition-opacity backdrop:duration-300 motion-reduce:backdrop:transition-none ' +
        'starting:open:backdrop:opacity-0 ' + (closing ? 'backdrop:opacity-0' : '')
      }
    >
      <div
        className={
          fade + 'starting:open:scale-[.97] starting:open:opacity-0 ' + (closing ? 'scale-[.97] opacity-0 ' : '') +
          'relative flex max-h-full w-full max-w-[1100px] flex-col gap-[clamp(14px,2vw,20px)] overflow-y-auto overscroll-contain rounded-[18px] ' +
          'border border-[rgba(255,255,255,.14)] bg-[rgba(24,24,24,.96)] p-[clamp(16px,2.5vw,28px)] shadow-[0_25px_80px_rgba(0,0,0,.5)] ' +
          'max-600:h-full max-600:justify-center max-600:rounded-none max-600:border-0'
        }
      >
        <div className="flex items-center gap-4 pr-14">
          <h2 id={`${id}-title`} className="min-w-0 text-t-xl leading-[1.2] font-semibold">{event.name}</h2>
          {/* the place among the photos; read out as "Photo 1 of 3" */}
          <p className="ml-auto flex-none text-t-sm font-semibold tracking-[.08em] text-text-soft tabular-nums" aria-live="polite">
            <span aria-hidden="true"><span className="text-gold-500">{index + 1}</span> / {total}</span>
            <span className="sr-only">{label(index + 1)}</span>
          </p>
        </div>

        <div
          onTouchStart={onTouchStart}
          onTouchEnd={onTouchEnd}
          style={{ touchAction: 'pan-y' }}
          className="relative aspect-[3/2] max-h-[calc(100dvh-280px)] w-full overflow-hidden rounded-[12px] bg-[rgba(0,0,0,.35)] max-600:max-h-[calc(100dvh-240px)]"
        >
          {photo ? (
            // a new element for every photo, so it fades in from transparent
            <picture key={index} className="absolute inset-0">
              <source type="image/avif" srcSet={asset(photo + '-full.avif')} />
              <img
                src={asset(photo + '-full.jpg')}
                alt={`${event.name}: ${label(index + 1)}`}
                width={1600}
                height={1066}
                decoding="async"
                className="h-full w-full object-contain transition-opacity duration-300 ease-out motion-reduce:transition-none starting:opacity-0"
              />
            </picture>
          ) : (
            <Placeholder key={index} label={t.photoSoon} className="absolute inset-0 transition-opacity duration-300 starting:opacity-0" />
          )}
          {total > 1 && (
            <>
              <button type="button" aria-label={g.prev} onClick={() => go(-1)} className={roundButton + 'absolute top-1/2 left-3 -translate-y-1/2'}>
                <Chevron dir={-1} />
              </button>
              <button type="button" aria-label={g.next} onClick={() => go(1)} className={roundButton + 'absolute top-1/2 right-3 -translate-y-1/2'}>
                <Chevron dir={1} />
              </button>
            </>
          )}
        </div>

        <div className="flex flex-wrap items-center justify-between gap-4">
          {/* the thumbnails share one row, up to 120px each (narrower when there are many); on phones
              they wrap, four to a row, so they stay large enough to tap */}
          <ul aria-label={g.thumbs} className="grid min-w-0 flex-1 auto-cols-[minmax(0,120px)] grid-flow-col gap-3 max-600:grid-flow-row max-600:grid-cols-4 max-600:gap-2">
            {photos.map((p, i) => (
              <li key={i}>
                <button
                  type="button"
                  aria-label={label(i + 1)}
                  aria-current={i === index ? 'true' : undefined}
                  onClick={() => setIndex(i)}
                  className={
                    'relative block aspect-video w-full cursor-pointer overflow-hidden rounded-[8px] bg-[linear-gradient(180deg,#3b3b3b_0%,#262626_100%)] ' +
                    'transition-[opacity,box-shadow] duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500 ' +
                    (i === index ? 'opacity-100 shadow-[0_0_0_2px_var(--color-gold-500)]' : 'opacity-55 shadow-[0_0_0_1px_var(--color-hair-strong)] hover:opacity-90')
                  }
                >
                  {p ? (
                    <picture>
                      <source type="image/avif" srcSet={asset(p + '-thumb.avif')} />
                      <img src={asset(p + '-thumb.jpg')} alt="" width={320} height={180} decoding="async" className="h-full w-full object-cover" />
                    </picture>
                  ) : (
                    <span className="grid h-full place-items-center text-text-faint">
                      <svg viewBox="0 0 24 24" aria-hidden="true" className="size-5" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="9" cy="10" r="1.6" /><path d="m21 16-5-5-9 8" />
                      </svg>
                    </span>
                  )}
                </button>
              </li>
            ))}
          </ul>
          {event.href && (
            <a href={event.href} className="inline-flex items-center gap-2 text-t-sm font-semibold text-gold-500 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500">
              {g.eventPage}
              <Chevron dir={1} size={14} />
            </a>
          )}
        </div>

        <button ref={closeRef} type="button" aria-label={g.close} onClick={requestClose} className={roundButton + 'absolute top-[clamp(12px,2vw,20px)] right-[clamp(12px,2vw,20px)]'}>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" aria-hidden="true">
            <path d="M6 6l12 12M18 6L6 18" />
          </svg>
        </button>
      </div>
    </dialog>
  )
}

// "Photo coming soon": in place of a photo not supplied yet (card cover and gallery)
export function Placeholder({ label, className = '' }) {
  return (
    <span className={'flex flex-col items-center justify-center gap-2 text-text-faint ' + className}>
      <svg viewBox="0 0 24 24" aria-hidden="true" className="size-8" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
        <rect x="3" y="5" width="18" height="14" rx="2" />
        <circle cx="9" cy="10" r="1.6" />
        <path d="m21 16-5-5-9 8" />
      </svg>
      <span className="text-t-xs tracking-[.08em] uppercase">{label}</span>
    </span>
  )
}

function Chevron({ dir, size = 18 }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d={dir > 0 ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6'} />
    </svg>
  )
}
