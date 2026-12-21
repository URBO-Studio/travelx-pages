import { useContent, useLang } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import Button from '../ui/Button.jsx'
import { CalendarIcon, PinIcon } from '../ui/icons.jsx'
import Organizers from '../ui/Organizers.jsx'

// Original .hero. The large X is part of the photograph.
export default function Hero() {
  const lang = useLang()
  const { hero } = useContent()

  return (
    <section
      id="top"
      className={
        'relative isolate flex flex-col justify-center overflow-hidden bg-black ' +
        'min-h-[min(calc(100svh-72px),860px)] pt-[clamp(56px,9vh,120px)] pb-[clamp(40px,6vh,72px)] ' +
        'max-600:min-h-auto max-600:pt-14 max-600:pb-9'
      }
    >
      <div className="hero-scrim absolute inset-0 -z-1">
        <picture className="block h-full">
          <source type="image/avif" srcSet={`${asset('hero-960.avif')} 960w, ${asset('hero-1600.avif')} 1581w`} sizes="100vw" />
          <img src={asset('hero-1600.jpg')} alt="" width="1581" height="995" fetchPriority="high" decoding="async" className="h-full w-full object-cover object-[62%_40%]" />
        </picture>
      </div>

      {/* 16.12.2026: the buttons and organisers sit lower, further from the title (was clamp(40px,8vh,110px)) */}
      <div className="wrap flex flex-col gap-[clamp(64px,16vh,200px)] max-600:gap-10">
        <div>
          <h1
            className={
              // refined: slightly tighter tracking and balanced lines (originals in DESIGN-CHANGES.md)
              'max-w-[15ch] leading-[1.08] font-normal tracking-[-.005em] text-balance uppercase ' +
              // Bulgarian runs longer: keep ТУРИСТИЧЕСКИ on one line on narrow phones (original :lang(bg) rule)
              // 16.12.2026: 15% smaller than the h1 size (--text-t-h1), on every screen
              (lang === 'bg' ? 'text-[length:min(calc(var(--text-t-h1)*.85),10.4vw)] wrap-break-word' : 'text-[length:calc(var(--text-t-h1)*.85)]')
            }
          >
            {hero.titleLead}{' '}
            {/* 16.12.2026: the rest of the title on its own lines, a little over half the size of БЪЛГАРИЯ
                (at least 24px on phones), the end in gold as before */}
            <span className="mt-[.35em] block max-w-[24ch] text-[length:max(1.5rem,calc(var(--text-t-h1)*.58))] leading-[1.15]">
              {hero.titleSub} <em className="font-semibold not-italic text-gold-500">{hero.titleEm}</em>
            </span>
          </h1>
          <p className="mt-(--s-6) flex flex-wrap gap-x-(--s-6) gap-y-(--s-3) text-t-md font-medium tracking-[.01em] max-600:flex-col max-600:gap-(--s-2) [&_svg]:text-gold-500">
            <span className="inline-flex items-center gap-(--s-2)">
              <CalendarIcon />
              <time dateTime={hero.dateTime}>{hero.date}</time>
            </span>
            <span className="inline-flex items-center gap-(--s-2)">
              <PinIcon />
              {hero.venue}
            </span>
          </p>
        </div>

        <div className="flex flex-wrap items-center justify-between gap-(--s-6) max-900:flex-col max-900:items-start">
          <div className="flex flex-wrap gap-x-(--s-6) gap-y-(--s-4) max-600:w-full">
            {/* hero-gold / hero-line: refined hover (design change 4); gold / line restore the original */}
            <Button href="#tickets" variant="hero-gold" size="lg" className="max-600:flex-1 max-600:px-4">{hero.primary}</Button>
            <Button href="#program" variant="hero-line" size="lg" className="max-600:flex-1 max-600:px-4">{hero.secondary}</Button>
          </div>
          {/* the organisers only (02.12.2026): the Ministry of Tourism's support is the block right
              under the hero (LandingPage.jsx), the media partner opens the Partners section */}
          <Organizers />
        </div>
      </div>
    </section>
  )
}
