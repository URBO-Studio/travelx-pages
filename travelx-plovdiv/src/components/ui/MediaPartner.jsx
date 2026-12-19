import { useContent } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'

// the partner's official website (checked 02.12.2026: focus-news.net, ФОКУС Информационна агенция,
// shows this same logo, focus_logo.svg 2100×616), opened in a new tab like the sponsor logos
const HREF = 'https://www.focus-news.net/'

// The official media partner, at the top of the Partners section (02.12.2026): a gold label and
// the Focus logo, centred, in the same grey, size and hover as the sponsor logos below. The file
// is the supplied focus_logo.svg in one colour, with the square's "1 FOCUS" cut out of it, so the
// shared recolouring (brightness-0 invert, 70%) keeps those details. The logo is a link like the
// sponsors' (new tab, rel="noopener noreferrer"): hover grows it 5% and shows a short gold line
// under it; keyboard focus shows the same line and a gold outline.
export default function MediaPartner({ className = '' }) {
  const { mediaPartner: t, partners } = useContent()
  return (
    <div className={`flex flex-col items-center gap-(--s-3) text-center ${className}`}>
      <p className="text-t-sm leading-[1.3] font-semibold tracking-[.1em] text-gold-500 uppercase">{t.label}</p>
      <a
        href={HREF}
        target="_blank"
        rel="noopener noreferrer"
        className={
          'group relative flex h-[72px] cursor-pointer items-center justify-center rounded-sm px-2 max-600:h-[56px] ' +
          'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500 ' +
          'after:pointer-events-none after:absolute after:bottom-0 after:left-1/2 after:h-px after:w-8 after:-translate-x-1/2 after:scale-x-0 after:bg-gold-500 after:opacity-0 ' +
          'after:transition-[scale,opacity] after:duration-300 after:ease-brand-out hover:after:scale-x-100 hover:after:opacity-100 ' +
          'focus-visible:after:scale-x-100 focus-visible:after:opacity-100'
        }
      >
        <img
          src={asset('media-focus-mono.svg')}
          alt={t.logoAlt}
          width="2100"
          height="616"
          loading="lazy"
          decoding="async"
          className="h-[42px] w-auto opacity-70 brightness-0 invert transition-[scale,opacity] duration-300 ease-brand-out group-hover:scale-105 group-hover:opacity-90 max-600:h-[34px]"
        />
        <span className="sr-only">{partners.newTab}</span>
      </a>
    </div>
  )
}
