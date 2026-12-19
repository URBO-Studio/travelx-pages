import { Link } from 'react-router'
import { langPath, useContent, useLang, usePage, useSectionHref } from '../../i18n/hooks.js'
import useScrolledPast from '../../hooks/useScrolledPast.js'
import useScrollSpy from '../../hooks/useScrollSpy.js'
import { asset, pageHref } from '../../lib/paths.js'
import { useAwardsLive } from '../../lib/awardsApi.js'
import Button from '../ui/Button.jsx'

const LANG_LINKS = [
  { lang: 'bg', label: 'BG', name: 'Български' },
  { lang: 'en', label: 'EN', name: 'English' },
]

// Original .nav: sticky bar; .is-stuck after 48px; links collapse into the burger at 900px.
export default function Header({ menuOpen, onToggleMenu }) {
  const lang = useLang()
  const { header } = useContent()
  const page = usePage(), sectionHref = useSectionHref()
  const stuck = useScrolledPast(48)
  // on the landing page the link of the section in view is marked; elsewhere none of them
  const spied = useScrollSpy(header.links.map((l) => l.href.slice(1)))
  const active = page === 'home' ? spied : null
  // the Awards link opens the Awards page (2.3.0) only once the Awards are Live (awards-status.json);
  // until then it goes to the landing page's Awards section, as before. Marked as current there.
  const onAwards = page === 'awards'
  const awardsLive = useAwardsLive(onAwards)

  return (
    <header
      id="nav"
      className={
        'sticky top-0 z-100 bg-bg/90 backdrop-blur-[14px] backdrop-saturate-[1.4] border-b ' +
        'transition-[border-color,box-shadow] duration-300 ease-brand ' +
        (stuck ? 'border-hair shadow-e-2 ' : 'border-b-transparent ') +
        (menuOpen ? 'max-900:bg-transparent max-900:backdrop-filter-none max-900:border-b-transparent max-900:shadow-none' : '')
      }
    >
      <div className="wrap">
        <div
          className={
            'grid grid-cols-[auto_1fr_auto] items-center gap-(--s-6) transition-[height] duration-300 ease-brand ' +
            'max-900:grid-cols-[auto_1fr] ' +
            (stuck ? 'h-[62px] max-900:h-[58px] ' : 'h-[72px] max-900:h-16 ') +
            'max-1100:gap-(--s-5)' // both languages since the Awards link (was BG only)
          }
        >
          <a href="https://travelx.bg/" aria-label={header.logoLabel}>
            <img src={asset('logo-travelx.webp')} alt="TravelX Conference" width="404" height="120" className="h-[39px] w-auto max-900:h-[34px]" />
          </a>

          <nav aria-label={header.navLabel} className="flex justify-center gap-[clamp(24px,3vw,44px)] max-900:hidden max-1100:gap-[18px]">
            {header.links.map((link) => {
              const on = active === link.href.slice(1)
              return (
                <a
                  key={link.href}
                  href={sectionHref(link.href)}
                  className={
                    'relative py-[6px] text-t-base font-medium transition-colors duration-200 ease-brand hover:text-text ' +
                    'after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-[2px] after:bg-gold-500 ' +
                    'after:transition-[scale] after:duration-300 after:ease-brand-out hover:after:scale-x-100 ' +
                    (on ? 'text-text after:scale-x-100 ' : 'text-text-soft after:scale-x-0 ') +
                    'max-1100:whitespace-nowrap'
                  }
                >
                  {link.label}
                </a>
              )
            })}
          </nav>

          <div className="flex items-center gap-(--s-3) max-900:justify-self-end">
            <div role="group" aria-label={header.langLabel} className="flex items-center text-t-xs font-semibold tracking-[.08em]">
              {LANG_LINKS.map((l) => {
                const current = l.lang === lang
                return (
                  <Link
                    key={l.lang}
                    to={langPath(l.lang, page)}
                    reloadDocument
                    hrefLang={l.lang}
                    lang={l.lang}
                    aria-label={l.name}
                    aria-current={current ? 'page' : 'false'}
                    className={
                      'relative inline-flex min-h-11 items-center px-2 transition-colors duration-200 ease-brand hover:text-text ' +
                      'not-first:before:absolute not-first:before:left-0 not-first:before:top-1/2 not-first:before:-mt-[6px] ' +
                      'not-first:before:h-3 not-first:before:w-px not-first:before:bg-hair-strong ' +
                      (current ? 'text-gold-500 underline decoration-[1.5px] underline-offset-[5px]' : 'text-text-faint')
                    }
                  >
                    {l.label}
                  </Link>
                )
              })}
            </div>
            {/* the Awards link: gold text with the nav links' underline, right before the ticket button;
                hidden below 1020px, where it no longer fits; in the burger menu below 900px (MobileDrawer).
                From 2.3.0 it opens the Awards page instead of scrolling to the landing page's section. */}
            <a
              href={awardsLive ? pageHref('awards', lang) : sectionHref('#awards')}
              aria-current={onAwards ? 'page' : undefined}
              className={
                'relative mr-(--s-2) whitespace-nowrap py-[6px] text-t-base font-medium text-gold-300 transition-colors duration-200 ease-brand hover:text-gold-500 max-1020:hidden ' +
                'after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-[2px] after:bg-gold-500 ' +
                'after:transition-[scale] after:duration-300 after:ease-brand-out hover:after:scale-x-100 ' +
                (onAwards ? 'text-gold-500 after:scale-x-100' : 'after:scale-x-0')
              }
            >
              {header.awards.label}
            </a>
            <Button href={sectionHref('#tickets')} size="sm" className="max-900:hidden">{header.ticket}</Button>
            <button
              type="button"
              aria-label={header.menuLabel}
              aria-expanded={menuOpen}
              aria-controls="drawer"
              onClick={onToggleMenu}
              className="hidden size-11 items-center justify-center rounded-sm border border-hair-strong max-900:flex"
            >
              <span
                className={
                  'relative block h-[1.5px] w-[18px] rounded-[2px] transition-colors duration-300 ease-brand ' +
                  'before:absolute before:left-0 before:h-[1.5px] before:w-[18px] before:rounded-[2px] before:bg-text ' +
                  'after:absolute after:left-0 after:h-[1.5px] after:w-[18px] after:rounded-[2px] after:bg-text ' +
                  'before:transition-[rotate,top] before:duration-[.3s,.25s] before:ease-brand ' +
                  'after:transition-[rotate,top] after:duration-[.3s,.25s] after:ease-brand ' +
                  (menuOpen
                    ? 'bg-transparent before:top-0 before:rotate-45 after:top-0 after:-rotate-45'
                    : 'bg-text before:-top-[6px] after:top-[6px]')
                }
              />
            </button>
          </div>
        </div>
      </div>
    </header>
  )
}
