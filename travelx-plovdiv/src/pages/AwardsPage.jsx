import { useEffect, useState } from 'react'
import { CONTENT } from '../content/index.js'
import LanguageProvider from '../i18n/LanguageProvider.jsx'
import Header from '../components/layout/Header.jsx'
import MobileDrawer from '../components/layout/MobileDrawer.jsx'
import Footer from '../components/layout/Footer.jsx'
import CookieConsent from '../components/layout/CookieConsent.jsx'
import SvgDefs from '../components/ui/SvgDefs.jsx'
import AwardsBoard from '../components/awards/AwardsBoard.jsx'

// The Awards page (2.3.0): /plovdiv/awards/ and /plovdiv/bg/awards/. The landing page's header,
// menu, footer and cookie banner around the Awards board; the homepage's own Awards section and
// nomination form stay where they are. No floating ticket button on phones here: it would cover
// the Vote buttons (the header and the menu still link to the tickets).
// VITE_AWARDS_PREVIEW (local development only, .env.development.local) adds a banner saying the
// nominees and counts are the local preview's synthetic data; a production build never has it.
// (the texts live here, not in content/, so a production build leaves them out)
const PREVIEW = import.meta.env.DEV && import.meta.env.VITE_AWARDS_PREVIEW === '1'
  ? { en: 'LOCAL PREVIEW: synthetic demo nominees, logos and vote counts. Nothing here is real.', bg: 'ЛОКАЛЕН ПРЕГЛЕД: измислени демо номинирани, лога и гласове. Нищо тук не е реално.' }
  : null

export default function AwardsPage({ lang }) {
  const [menuOpen, setMenuOpen] = useState(false)
  const t = CONTENT[lang].awardsPage

  useEffect(() => {
    document.documentElement.lang = lang
    document.title = t.meta.title
    document.querySelector('meta[name="description"]')?.setAttribute('content', t.meta.description)
  }, [lang, t])

  useEffect(() => {
    document.body.style.overflow = menuOpen ? 'hidden' : ''
    const onKey = (e) => { if (e.key === 'Escape') setMenuOpen(false) }
    document.addEventListener('keydown', onKey)
    return () => document.removeEventListener('keydown', onKey)
  }, [menuOpen])

  return (
    <LanguageProvider lang={lang} page="awards">
      <SvgDefs />
      {PREVIEW && (
        <div role="note" className="relative z-101 bg-[#7a1f12] px-4 py-2 text-center text-t-xs font-semibold tracking-[.06em] text-white">
          {PREVIEW[lang]}
        </div>
      )}
      <Header menuOpen={menuOpen} onToggleMenu={() => setMenuOpen((o) => !o)} />
      <MobileDrawer open={menuOpen} onClose={() => setMenuOpen(false)} />
      <main id="top" className="relative overflow-hidden">
        <div className="wrap relative max-w-(--container-wide) pt-[clamp(40px,7vw,96px)]">
          <header className="mx-auto max-w-[860px] text-center">
            <p className="text-t-xs font-semibold tracking-[.18em] text-gold-300 uppercase">{t.eyebrow}</p>
            <h1 className={'mt-4 text-t-h1 leading-[1] font-semibold tracking-[.01em] text-balance uppercase ' + (lang === 'bg' ? 'wrap-break-word' : '')}>
              {t.title.before}<em className="not-italic text-gold-500">{t.title.em}</em>
            </h1>
            <span aria-hidden="true" className="mx-auto mt-[clamp(18px,2.4vw,26px)] block h-px w-[88px] bg-[linear-gradient(90deg,rgba(236,183,60,0),var(--color-gold-500),rgba(236,183,60,0))]" />
            <p className="mx-auto mt-[clamp(18px,2.4vw,26px)] max-w-[640px] text-t-md leading-[1.55] text-text-soft">{t.intro}</p>
          </header>
          <AwardsBoard />
        </div>
      </main>
      <Footer />
      <CookieConsent />
    </LanguageProvider>
  )
}
