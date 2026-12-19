import { useContent, useLang, usePage, useSectionHref } from '../../i18n/hooks.js'
import { pageHref } from '../../lib/paths.js'
import { useAwardsLive } from '../../lib/awardsApi.js'
import Button from '../ui/Button.jsx'
import { ArrowRightIcon } from '../ui/icons.jsx'

// Original .drawer: full-screen menu under the header, opened by the burger.
// Any link click closes it. A link to a section on this page closes the menu first and scrolls
// once the page is unlocked again (LandingPage clears body overflow after the close), smoothly unless reduced motion is set
// (html scroll-behavior), stopping below the sticky header ([id] scroll-margin-top).
function goTo(e, onClose) {
  const link = e.target.closest('a')
  if (!link) return
  const hash = link.getAttribute('href') || ''
  const target = hash.startsWith('#') ? document.getElementById(hash.slice(1)) : null
  onClose()
  if (!target) return
  e.preventDefault()
  const start = performance.now()
  const scroll = () => {
    // wait for the unlock (at most 1 s, then scroll anyway)
    if (document.body.style.overflow === 'hidden' && performance.now() - start < 1000) return requestAnimationFrame(scroll)
    target.scrollIntoView({ block: 'start' })
    if (location.hash !== hash) history.pushState(null, '', hash)
  }
  requestAnimationFrame(scroll)
}

export default function MobileDrawer({ open, onClose }) {
  const { header } = useContent()
  const lang = useLang(), sectionHref = useSectionHref()
  // the Awards link opens the Awards page (2.3.0) once the Awards are Live, else the landing page's
  // Awards section; the others are sections of the landing page
  const awardsLive = useAwardsLive(usePage() === 'awards')
  const href = (h) => (h === '#awards' && awardsLive ? pageHref('awards', lang) : sectionHref(h))

  return (
    <div
      id="drawer"
      onClick={(e) => goTo(e, onClose)}
      className={
        'fixed inset-0 z-99 flex flex-col justify-center bg-bg-sunk px-(--gutter) pt-24 pb-[calc(var(--gutter)+env(safe-area-inset-bottom))] ' +
        'transition-[opacity,translate,visibility] duration-350 ease-brand ' +
        (open ? 'visible opacity-100 translate-y-0' : 'invisible opacity-0 -translate-y-2')
      }
    >
      <nav
        aria-label={header.drawerLabel}
        className={'transition-[translate] duration-450 ease-brand-out ' + (open ? 'translate-y-0' : 'translate-y-[14px]')}
      >
        {header.drawerLinks.map((link) => (
          <a
            key={link.href}
            href={href(link.href)}
            className="flex items-center justify-between border-b border-hair py-(--s-3) text-t-2xl font-semibold uppercase [&>svg]:text-gold-500"
          >
            {link.label} <ArrowRightIcon />
          </a>
        ))}
      </nav>
      <div className="mt-(--s-7)">
        <Button href={sectionHref('#tickets')} size="lg" className="w-full">{header.ticket}</Button>
      </div>
    </div>
  )
}
