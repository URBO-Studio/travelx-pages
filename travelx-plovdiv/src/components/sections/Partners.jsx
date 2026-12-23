import { useRef } from 'react'
import { useContent, useLang } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import useRowReveal, { REVEAL_TRANSITION, revealClass } from '../../hooks/useRowReveal.js'
import { asset } from '../../lib/paths.js'
import MediaPartner from '../ui/MediaPartner.jsx'
import SectionHeading from '../ui/SectionHeading.jsx'

// Sponsor and media partner logos. Add more here.
// group: 'media' puts a logo under MEDIA PARTNERS; every other logo is under SPONSORS (16.12.2026).
// href: the company's official website, opened in a new tab; only an address checked to be the
// company's own or given by the organisers (26.11.2026). No href, no link (the logo is shown as it is).
// fileBg / altBg: a logo with its own Bulgarian version, shown on the BG page (10.12.2026).
// h / hm: the logo's height on desktop / phones. URBO City keeps its 56 / 44px; the others
// (LOCAL PREVIEW ONLY: trial set, transparent copies in the same grey) are sized for the same
// visual weight: wide wordmarks lower, compact marks taller (about 56px × √(1.85 ÷ aspect)).
const LOGOS = [
  { file: 'partner-urbo-city.svg', href: 'https://urboapp.com/', alt: 'URBO City', width: 108, height: 58, h: 56, hm: 44 },
  { file: 'partner-hotelspoint.png', href: 'https://www.hotelspoint.com/', alt: 'HotelsPoint', width: 512, height: 90, h: 32, hm: 25 },
  // the new official DEVIN logo (16.11.2026), its white "9" see-through so it shows in the grey
  { file: 'partner-devin-2026.png', href: 'https://devin-bg.com/', alt: 'DEVIN', width: 600, height: 291, h: 53, hm: 42 },
  { file: 'partner-img-connect.png', href: 'https://imgconnect.bg/', alt: 'IMG Connect', width: 500, height: 226, h: 50, hm: 40 },
  // 26.11.2026: the TravelRadar.bg logo from travelradar.bg (the earlier one was TravelRadar.com's;
  // kept in _unused-assets/partner-travelradar-2.1.17/)
  { file: 'partner-travelradar-bg.png', group: 'media', href: 'https://travelradar.bg/', alt: 'TravelRadar.bg', width: 600, height: 210, h: 45, hm: 36 },
  { file: 'partner-travelnews.png', group: 'media', href: 'https://travelnews.bg/', alt: 'Travel News', width: 600, height: 77, h: 27, hm: 21 },
  { file: 'partner-hotelone.svg', href: 'https://hotel.one/', alt: 'HotelOne', width: 1439, height: 278, h: 33, hm: 26 },
  { file: 'partner-exely.png', href: 'https://exely.bg/', alt: 'Exely, represented in Bulgaria by Anstea Synergy', width: 600, height: 222, h: 46, hm: 36 },
  // 25.11.2026: compact marks with fine lines, so as tall as the cell allows (72 / 56px)
  { file: 'partner-mt-homes.png', href: 'https://mthpm.com/', alt: 'MT Homes', width: 600, height: 472, h: 72, hm: 56 },
  { file: 'partner-doubletree-plovdiv.png', href: 'https://www.hilton.com/en/hotels/pdvdtdi-doubletree-plovdiv-center/', alt: 'DoubleTree by Hilton Plovdiv Center', width: 600, height: 495, h: 72, hm: 56 },
  // 10.12.2026: the ABTTA logo as supplied, white background removed; href checked 15.12.2026
  { file: 'partner-abtta-en.png', fileBg: 'partner-abtta-bg.png', href: 'https://abtta.com/', alt: 'ABTTA, Association of Bulgarian Tour Operators and Travel Agents', altBg: 'АБТТА, Асоциация на българските туроператори и туристически агенти', width: 600, height: 153, h: 41, hm: 32 },
  // 14.12.2026: the Svishtov coat of arms (from the supplied PDF), white page removed; a compact mark,
  // so as tall as the cell allows (72 / 56px); href (the municipality's site) checked 15.12.2026
  { file: 'partner-svishtov.png', href: 'https://www.svishtov.bg/', alt: 'Municipality of Svishtov', altBg: 'Община Свищов', width: 405, height: 600, h: 72, hm: 56 },
  // 15.12.2026: Best Western Premier (replaces the plain Best Western logo the same day), from the logo
  // supplied: dark background removed, the white BWP letters cut out of the oval; links to the Plovdiv Hills hotel
  { file: 'partner-best-western-premier.png', href: 'https://www.bestwestern.com/en_US/book/hotels-in-plovdiv/best-western-premier-plovdiv-hills/propertyCode.77728.html', alt: 'Best Western Premier', width: 302, height: 228, h: 64, hm: 50 },
  // 21.12.2026: from the logos supplied (already transparent), trimmed; no href until an address is confirmed
  { file: 'partner-villa-flavia.png', alt: 'Villa Flavia Boutique Hotel', width: 600, height: 238, h: 48, hm: 38 },
  { file: 'partner-creato-solutions.png', alt: 'Creato Solutions', width: 600, height: 156, h: 39, hm: 30 },
  // 22.12.2026: OmniChannel (Dragostina); logo and address from the company's own site, omnichannel.bg
  { file: 'partner-omnichannel.svg', href: 'https://omnichannel.bg/', alt: 'OmniChannel', width: 165, height: 30, h: 32, hm: 25 },
  // 23.12.2026: El Gastro (Vladi). The green disc behind the hat and fork is cut out, so the emblem survives the grey filter
  { file: 'partner-el-gastro.png', alt: 'El Gastro', width: 600, height: 143, h: 37, hm: 29 },
]

// 16.12.2026: three groups, each under a small gold uppercase label like the main media partner's,
// all centred: MAIN MEDIA PARTNER (Focus, MediaPartner.jsx), MEDIA PARTNERS, SPONSORS. Within a group
// the logos keep the order above. They stand still in centred rows of equal cells: five across on
// desktop and tablets, two on phones (a short last row is centred). Every cell has the same height
// and centres its logo, so the different shapes line up; each logo keeps its own height (h / hm) and
// proportions and never grows past its cell. Each row appears as one as the reader scrolls down
// (useRowReveal, the same effect as the speakers); with reduced motion they are simply there. Hover
// (mouse only): the logo grows 5% and brightens a little, and a short gold line shows under it, in
// 300ms. A logo with an href is a link over its whole cell (new tab, rel="noopener noreferrer");
// keyboard focus shows the same gold line and a gold outline.
const MEDIA = LOGOS.filter((l) => l.group === 'media')
const SPONSORS = LOGOS.filter((l) => l.group !== 'media')
const GAP_X = 'clamp(24px,4vw,56px)'

function GroupLabel({ children }) {
  return <p className="text-center text-t-sm leading-[1.3] font-semibold tracking-[.1em] text-gold-500 uppercase">{children}</p>
}

export default function Partners() {
  const { partners } = useContent()
  const bg = useLang() === 'bg'
  const headRef = useRef(null)
  const headReveal = useReveal(headRef)
  const [gridRef, shown] = useRowReveal(LOGOS.length)

  // one list of equal, centred cells; `offset` continues the reveal indices across the groups
  const list = (logos, offset) => (
    <ul
      style={{ '--gap-x': GAP_X }}
      className="mx-auto mt-(--s-3) flex max-w-[1040px] flex-wrap justify-center gap-x-(--gap-x) gap-y-[clamp(20px,3vw,40px)]"
    >
      {logos.map((logo, j) => {
        const i = offset + j
        // design change 12 (originals in DESIGN-CHANGES.md): no card, the logo in the muted light
        // grey of the media strip. The logos are transparent, so the filter recolours only their
        // own shapes; every logo gets the same filter, so they all land on exactly the same grey.
        const img = (
          <img
            src={asset((bg && logo.fileBg) || logo.file)}
            alt={(bg && logo.altBg) || logo.alt}
            width={logo.width}
            height={logo.height}
            loading="lazy"
            decoding="async"
            style={{ '--logo-h': `${logo.h}px`, '--logo-hm': `${logo.hm}px` }}
            className="h-(--logo-h) w-auto max-w-full object-contain opacity-70 brightness-0 invert transition-[scale,opacity] duration-300 ease-brand-out group-hover:scale-105 group-hover:opacity-90 max-600:h-(--logo-hm)"
          />
        )
        return (
          <li
            key={logo.file}
            data-reveal={i}
            style={{ transition: REVEAL_TRANSITION }}
            className={
              revealClass(shown[i]) +
              // a fifth of the row less its gaps (half on phones): the same cell as the earlier grid
              'group relative flex h-[72px] min-w-0 basis-[calc((100%-4*var(--gap-x))/5)] items-center justify-center max-600:h-[56px] max-600:basis-[calc((100%-var(--gap-x))/2)] ' +
              'after:pointer-events-none after:absolute after:bottom-0 after:left-1/2 after:h-px after:w-8 after:-translate-x-1/2 after:scale-x-0 after:bg-gold-500 after:opacity-0 ' +
              'after:transition-[scale,opacity] after:duration-300 after:ease-brand-out hover:after:scale-x-100 hover:after:opacity-100 ' +
              'has-[a:focus-visible]:after:scale-x-100 has-[a:focus-visible]:after:opacity-100'
            }
          >
            {logo.href ? (
              <a
                href={logo.href}
                target="_blank"
                rel="noopener noreferrer"
                className="flex h-full w-full cursor-pointer items-center justify-center rounded-sm focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500"
              >
                {img}
                <span className="sr-only">{partners.newTab}</span>
              </a>
            ) : img}
          </li>
        )
      })}
    </ul>
  )

  return (
    <section id="partners" className="pb-(--section-y)">
      <div ref={headRef} className={`wrap mb-[clamp(28px,3.5vw,44px)] ${headReveal}`}>
        <SectionHeading text={partners.heading} />
        {/* the main media partner, centred above the other groups (02.12.2026) */}
        <MediaPartner className="mt-[clamp(24px,3.5vw,44px)]" />
      </div>
      <div ref={gridRef} className="wrap space-y-[clamp(28px,3.5vw,44px)]">
        <div>
          <GroupLabel>{partners.groups.media}</GroupLabel>
          {list(MEDIA, 0)}
        </div>
        <div>
          <GroupLabel>{partners.groups.sponsors}</GroupLabel>
          {list(SPONSORS, MEDIA.length)}
        </div>
      </div>
    </section>
  )
}
