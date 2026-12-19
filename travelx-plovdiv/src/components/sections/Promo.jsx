import { useContent, useLang } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import Button from '../ui/Button.jsx'

// Original .promo banner: the Roman theatre on a paper wash beside the black
// TravelX 2027 panel; the halves stack at 1080px.
export default function Promo() {
  const lang = useLang()
  const { promo } = useContent()

  return (
    <section aria-label={promo.label} className="grid min-h-[clamp(260px,19vw,320px)] grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] max-1080:grid-cols-1">
      <div
        className={
          'relative isolate flex flex-col items-start justify-center overflow-hidden bg-paper px-[clamp(24px,5vw,72px)] py-(--s-7) text-ink max-1080:min-h-[300px] ' +
          'before:absolute before:inset-0 before:-z-1 before:bg-[linear-gradient(90deg,var(--color-paper)_0%,rgba(244,241,234,.94)_22%,rgba(244,241,234,.55)_42%,rgba(244,241,234,0)_62%)]'
        }
      >
        <picture className="absolute inset-y-0 right-0 left-[22%] -z-2 block h-full">
          <source type="image/avif" srcSet={`${asset('promo-plovdiv-800.avif')} 800w, ${asset('promo-plovdiv-1400.avif')} 1400w`} sizes="(max-width:1080px) 100vw, 60vw" />
          <img src={asset('promo-plovdiv.jpg')} alt={promo.imageAlt} width="1200" height="600" loading="lazy" decoding="async" className="h-full w-full object-cover object-[60%_50%]" />
        </picture>
        <h2 className={`max-w-[15ch] text-t-xl leading-[1.12] font-semibold uppercase ${lang === 'bg' ? 'wrap-break-word' : ''}`}>{promo.heading}</h2>
        <Button href="https://visitplovdiv.com/" target="_blank" rel="noopener" size="promo" className="mt-(--s-5)">
          {promo.cta}{' '}
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round"><path d="M9 6l6 6-6 6" /></svg>
        </Button>
      </div>
      <div className="flex items-center gap-[clamp(24px,3vw,48px)] bg-black px-[clamp(24px,4vw,64px)] py-(--s-7) max-600:flex-col max-600:items-start max-600:gap-(--s-5)">
        <svg viewBox="0 0 100 100" aria-hidden="true" className="h-auto w-[clamp(96px,11vw,150px)] flex-none"><use href="#x" fill="#ecb73c" /></svg>
        <div>
          <h3 className="text-t-xl leading-[1.1] font-semibold uppercase">Travel<em className="not-italic text-gold-500">X</em> 2027</h3>
          <p className="mt-(--s-3) max-w-[32ch] text-text-soft">{promo.text}</p>
          <strong className="mt-(--s-4) block font-semibold text-gold-500 uppercase">{promo.closing}</strong>
        </div>
      </div>
    </section>
  )
}
