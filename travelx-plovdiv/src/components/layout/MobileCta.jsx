import { useEffect, useState } from 'react'
import { useContent, useSectionHref } from '../../i18n/hooks.js'
import Button from '../ui/Button.jsx'

// Original .mobile-cta (≤900px only): slides up once the page has scrolled 70%
// of the viewport height, and slides away while the ticket cards are on screen
// or the menu is open.
export default function MobileCta({ menuOpen }) {
  const { mobileCta } = useContent()
  const sectionHref = useSectionHref()
  const [scrolled, setScrolled] = useState(false)
  const [atTickets, setAtTickets] = useState(false)

  useEffect(() => {
    let ticking = false
    const update = () => { setScrolled(window.scrollY > window.innerHeight * 0.7); ticking = false }
    const onScroll = () => { if (!ticking) { requestAnimationFrame(update); ticking = true } }
    window.addEventListener('scroll', onScroll, { passive: true })
    update()
    const tiers = document.querySelector('[data-tiers]')
    const io = 'IntersectionObserver' in window && tiers
      ? new IntersectionObserver(([en]) => setAtTickets(en.isIntersecting))
      : null
    io?.observe(tiers)
    return () => { window.removeEventListener('scroll', onScroll); io?.disconnect() }
  }, [])

  const shown = scrolled && !atTickets && !menuOpen

  return (
    <div
      id="mobileCta"
      className={
        'fixed right-4 bottom-[calc(16px+env(safe-area-inset-bottom))] left-4 z-98 hidden transition-transform duration-400 ease-brand-out motion-reduce:transition-none max-900:block ' +
        (shown ? 'translate-y-0' : 'translate-y-[160%]')
      }
    >
      <Button href={sectionHref('#tickets')} variant="cta" size="cta">{mobileCta.label}</Button>
    </div>
  )
}
