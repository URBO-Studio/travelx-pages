import { useEffect, useState } from 'react'
import { CONTENT } from '../content/index.js'
import LanguageProvider from '../i18n/LanguageProvider.jsx'
import Header from '../components/layout/Header.jsx'
import MobileDrawer from '../components/layout/MobileDrawer.jsx'
import MobileCta from '../components/layout/MobileCta.jsx'
import Footer from '../components/layout/Footer.jsx'
import CookieConsent from '../components/layout/CookieConsent.jsx'
import Hero from '../components/sections/Hero.jsx'
import Stats from '../components/sections/Stats.jsx'
import PressMarquee from '../components/sections/PressMarquee.jsx'
import Speakers from '../components/sections/Speakers.jsx'
import Topics from '../components/sections/Topics.jsx'
import Program from '../components/sections/Program.jsx'
import Masterclasses from '../components/sections/Masterclasses.jsx'
import AwardsCarousel from '../components/sections/AwardsCarousel.jsx'
import Tickets from '../components/sections/Tickets.jsx'
import Partners from '../components/sections/Partners.jsx'
import Promo from '../components/sections/Promo.jsx'
import PastEvents from '../components/sections/PastEvents.jsx'
import CityProposal from '../components/sections/CityProposal.jsx'
import SvgDefs from '../components/ui/SvgDefs.jsx'
import InstitutionalSupport from '../components/ui/InstitutionalSupport.jsx'
import useInitialHashScroll from '../hooks/useInitialHashScroll.js'

// One page, rendered in either language. Section order matches the original, except (01.12.2026)
// Featured ("Media about us") after the tickets; from 02.12.2026 the Ministry of Tourism's support
// right under the hero and Partners (with the media partner) after the masterclasses.
export default function LandingPage({ lang }) {
  const [menuOpen, setMenuOpen] = useState(false)
  useInitialHashScroll()

  useEffect(() => {
    const { meta } = CONTENT[lang]
    document.documentElement.lang = lang
    document.title = meta.title
    document.querySelector('meta[name="description"]')?.setAttribute('content', meta.description)
  }, [lang])

  // Open menu locks page scroll; Escape closes it (as in the original script).
  useEffect(() => {
    document.body.style.overflow = menuOpen ? 'hidden' : ''
    const onKey = (e) => { if (e.key === 'Escape') setMenuOpen(false) }
    document.addEventListener('keydown', onKey)
    return () => document.removeEventListener('keydown', onKey)
  }, [menuOpen])

  return (
    <LanguageProvider lang={lang}>
      <SvgDefs />
      <Header menuOpen={menuOpen} onToggleMenu={() => setMenuOpen((o) => !o)} />
      <MobileDrawer open={menuOpen} onClose={() => setMenuOpen(false)} />
      <main>
        <Hero />
        {/* the Ministry of Tourism's official support: its logo on the white plate and the
            acknowledgment, centred, right under the hero (02.12.2026). One section gap
            (--section-y) from the hero's logos: the hero already ends with its own bottom padding
            (Hero.jsx: clamp(40px,6vh,72px), 36px on phones), so only the rest is added here. */}
        <div className="wrap pt-[max(0px,calc(var(--section-y)-clamp(40px,6vh,72px)))] max-600:pt-[calc(var(--section-y)-36px)]">
          <InstitutionalSupport variant="partners" className="mx-auto w-fit" />
        </div>
        <Stats />
        <Speakers />
        <Topics />
        <Program />
        <Masterclasses />
        <Partners />
        <AwardsCarousel />
        <Tickets />
        <PressMarquee />
        <PastEvents />
        <CityProposal />
        <Promo />
      </main>
      <Footer />
      <MobileCta menuOpen={menuOpen} />
      <CookieConsent />
    </LanguageProvider>
  )
}
