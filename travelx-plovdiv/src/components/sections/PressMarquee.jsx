import { useEffect, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { asset } from '../../lib/paths.js'
import SectionHeading from '../ui/SectionHeading.jsx'

// Brand names, identical on both language pages.
const LOGOS = [
  { file: 'press-travelradar.webp', alt: 'TravelRadar.bg', width: 515, height: 108 },
  { file: 'press-travelnews.webp', alt: 'TravelNews', width: 502, height: 108 },
  { file: 'press-flagman.webp', alt: 'Флагман', width: 300, height: 97, shape: 'tall' },
  { file: 'press-lider.svg', alt: 'Лидер.бг', width: 137, height: 24 },
  { file: 'press-fakti.svg', alt: 'Факти', width: 134, height: 34 },
  { file: 'press-moreto.webp', alt: 'Moreto.net', width: 263, height: 108, shape: 'tall' },
  { file: 'press-sofia24.webp', alt: 'Sofia24.bg', width: 435, height: 108 },
  { file: 'press-economic.svg', alt: 'Economic.bg', width: 159, height: 17, shape: 'thin' },
  { file: 'press-focus.webp', alt: 'Фокус', width: 302, height: 108 },
  // 01.12.2026: the supplied logo as a white silhouette like the rest, with its tagline like Sofia24
  { file: 'press-plovdiv24.webp', alt: 'Plovdiv24.bg', width: 495, height: 108 },
]

const HEIGHTS = {
  tall: 'h-[42px] max-600:h-8',
  thin: 'h-[19px] max-600:h-[14px]',
  normal: 'h-8 max-600:h-6',
}

const PX_PER_S = 45

// Original .press / .marquee: an endless strip of the logos. The set is
// repeated until half the track is wider than the widest screen, then that
// half is doubled; the animation moves the track by exactly one half, so the
// loop never shows an edge. --dur keeps the speed at 45px/s at any width.
export default function PressMarquee() {
  const { press } = useContent()
  const headRef = useRef(null), stripRef = useRef(null), setRef = useRef(null)
  const headReveal = useReveal(headRef), stripReveal = useReveal(stripRef)
  const [loop, setLoop] = useState({ reps: 1, dur: null })

  useEffect(() => {
    let built = 0, timer
    const build = () => {
      const need = Math.max(window.innerWidth, window.screen.width || 0) + 200
      const setW = setRef.current.getBoundingClientRect().width
      if (!setW) return
      const reps = Math.max(1, Math.ceil(need / setW))
      if (reps === built) return
      built = reps
      setLoop({ reps, dur: (setW * reps / PX_PER_S).toFixed(1) + 's' })
    }
    const onLoad = () => { built = 0; build() }
    const onResize = () => { clearTimeout(timer); timer = setTimeout(build, 200) }
    build()
    window.addEventListener('load', onLoad)
    window.addEventListener('resize', onResize)
    return () => { clearTimeout(timer); window.removeEventListener('load', onLoad); window.removeEventListener('resize', onResize) }
  }, [])

  const set = (copy) => (
    <ul
      key={copy}
      ref={copy === 0 ? setRef : undefined}
      aria-hidden={copy === 0 ? undefined : 'true'}
      className="flex items-center gap-[clamp(48px,5vw,80px)] pr-[clamp(48px,5vw,80px)]"
    >
      {LOGOS.map((logo) => (
        <li
          key={logo.file}
          className="flex-none opacity-70 [transition:opacity_.3s_var(--ease-brand),scale_.3s_var(--ease-brand-out)] hover:scale-106 hover:opacity-100"
        >
          <img src={asset(logo.file)} alt={logo.alt} width={logo.width} height={logo.height} className={`w-auto ${HEIGHTS[logo.shape || 'normal']}`} />
        </li>
      ))}
    </ul>
  )

  // after the tickets since 01.12.2026, whose own bottom space is enough: no top padding
  return (
    <section aria-labelledby="press-h" className="pb-(--section-y)">
      <div ref={headRef} className={`wrap mb-[clamp(28px,3.5vw,48px)] ${headReveal}`}>
        <SectionHeading id="press-h" text={press.heading} />
      </div>
      <div
        ref={stripRef}
        className={
          'group overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_10%,#000_90%,transparent)] ' +
          '[-webkit-mask-image:linear-gradient(90deg,transparent,#000_10%,#000_90%,transparent)] ' + stripReveal
        }
      >
        <div
          style={loop.dur ? { '--dur': loop.dur } : undefined}
          className="flex w-max animate-marquee will-change-transform group-hover:[animation-play-state:paused] group-focus-within:[animation-play-state:paused] motion-reduce:animate-none"
        >
          {Array.from({ length: loop.reps * 2 }, (_, i) => set(i))}
        </div>
      </div>
    </section>
  )
}
