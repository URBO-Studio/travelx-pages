import { useContent } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import LogoPlate, { PLATE_IMG } from './LogoPlate.jsx'

// Original .orgs: the four organiser logos. Used in the hero and the footer,
// each in the board's own order.
// href: the organiser's website (checked 26.11.2026), opened in a new tab.
const LOGOS = {
  crest: { file: 'org-plovdiv-crest.webp', width: 216, height: 150, crest: true, href: 'https://www.plovdiv.bg/' },
  visit: { file: 'org-visit-plovdiv.webp', width: 381, height: 110, alt: 'Visit Plovdiv', href: 'https://visitplovdiv.com/' },
  urbo: { file: 'org-urbo-studio.webp', width: 215, height: 110, alt: 'URBO Studio', href: 'https://urbostudio.com/' },
  digital4: { file: 'org-digital4.webp', width: 338, height: 110, alt: 'DIGITAL4 Business Network', href: 'https://digital4bulgaria.com/' },
}
const ORDERS = {
  hero: ['crest', 'visit', 'urbo', 'digital4'],
  footer: ['crest', 'urbo', 'visit', 'digital4'],
}

// a logo as a link: the whole logo is clickable, a new tab, a gentle fade on hover
export const LOGO_LINK =
  'flex flex-none items-center rounded-sm transition-opacity duration-200 ease-brand hover:opacity-80 ' +
  'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500'

// The hero's row is labelled "Organizers"; the footer's isn't (it has a visible caption).
// The space between the logos is the same in both places (a little wider since 26.11.2026).
export default function Organizers({ order = 'hero', className = '', loading }) {
  const { organizers, partners } = useContent()

  return (
    <div aria-label={order === 'hero' ? organizers.label : undefined} className={`flex flex-wrap items-center gap-[clamp(24px,3vw,44px)] ${className}`}>
      {ORDERS[order].map((key) => {
        const logo = LOGOS[key]
        const img = (
          <img
            src={asset(logo.file)}
            alt={logo.crest ? organizers.crestAlt : logo.alt}
            width={logo.width}
            height={logo.height}
            loading={loading}
            className={logo.crest ? PLATE_IMG : 'h-9 w-auto max-600:h-7'}
          />
        )
        // the coat of arms sits on the same white plate as the Ministry of Tourism's logo, in the
        // hero and (since 26.11.2026) in the footer
        return (
          <a key={logo.file} href={logo.href} target="_blank" rel="noopener noreferrer" className={LOGO_LINK}>
            {logo.crest ? <LogoPlate>{img}</LogoPlate> : img}
            <span className="sr-only">{partners.newTab}</span>
          </a>
        )
      })}
    </div>
  )
}
