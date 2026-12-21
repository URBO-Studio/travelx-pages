import { useContent } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import { PLATE, PLATE_IMG } from './LogoPlate.jsx'
import { LOGO_LINK } from './Organizers.jsx'

// the Ministry's website (checked 26.11.2026): the logo links there in the hero and the footer
const HREF = 'https://www.tourism.government.bg/'

// The Ministry of Tourism's official logo, shown exactly as supplied: never recoloured, cropped or
// animated. Its text is black on a transparent background, so it always sits on a white plate,
// which is how the official logo is meant to be seen on this dark site.
// The file is the supplied PNG with only its invisible transparent margin trimmed (1267×901).
//   mark:     the logo alone, at the right end of the hero's logo row (no caption)
//   partners: logo with the approved acknowledgment below it, above the Partners heading
//   footer:   logo with the acknowledgment beside it, above the copyright
const SIZES = {
  mark: { plate: '', sizes: '100px' },
  partners: { plate: 'h-[110px] max-600:h-[84px]', text: 'text-t-base max-w-[34ch]', layout: 'flex-col text-center', sizes: '200px' },
  footer: { plate: 'h-12', text: 'text-t-sm max-w-[60ch]', layout: 'flex-row text-left max-600:flex-col max-600:text-center', sizes: '100px' },
}

// mark: the hero's fixed-size plate, shared with the Plovdiv coat of arms (LogoPlate.jsx)
// link: wrap the plate in a link to the Ministry's website (new tab)
function Logo({ plate, sizes, eager, mark, link }) {
  const { support, partners } = useContent()
  const logo = (
    <span className={mark ? `${PLATE} ${plate}` : `block flex-none rounded-sm bg-white px-[.5em] py-[.35em] ${plate}`}>
      <img
        src={asset('logo-ministry-of-tourism-320.webp')}
        srcSet={`${asset('logo-ministry-of-tourism-320.webp')} 320w, ${asset('logo-ministry-of-tourism-640.webp')} 640w`}
        sizes={sizes}
        alt={support.logoAlt}
        width="1267"
        height="901"
        loading={eager ? undefined : 'lazy'}
        decoding="async"
        className={mark ? PLATE_IMG : 'h-full w-auto'}
      />
    </span>
  )
  if (!link) return logo
  return (
    <a href={HREF} target="_blank" rel="noopener noreferrer" className={LOGO_LINK}>
      {logo}
      <span className="sr-only">{partners.newTab}</span>
    </a>
  )
}

export default function InstitutionalSupport({ variant, className = '' }) {
  const { support } = useContent()
  const s = SIZES[variant]
  // the hero shows the logo only, no acknowledgment text
  if (variant === 'mark') return <Logo plate={className} sizes={s.sizes} eager mark link />
  return (
    <div className={`flex items-center gap-(--s-3) ${s.layout} ${className}`}>
      <Logo plate={s.plate} sizes={s.sizes} link={variant === 'footer'} />
      <p className={`leading-[1.35] text-text-soft ${s.text}`}>{support.text}</p>
    </div>
  )
}
