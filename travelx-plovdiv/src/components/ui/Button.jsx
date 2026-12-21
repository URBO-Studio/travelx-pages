// The original .btn with its variants and sizes:
// gold / line, plus line-fill (.tier .btn--line, which fills gold on hover).
// sm = .nav__cta .btn, md = .btn, lg = .btn--lg, block = .tier .btn,
// promo = .promo__city .btn, cta = .mobile-cta .btn. An icon inside nudges right on hover (.btn svg).
const BASE =
  'inline-flex items-center justify-center gap-2 rounded-sm border font-semibold leading-[1.2] whitespace-nowrap cursor-pointer ' +
  '[&_svg]:transition-[translate] [&_svg]:duration-250 [&_svg]:ease-brand hover:[&_svg]:translate-x-[3px]'

// The original button transition, used by every variant except the hero ones.
const TRANSITION = 'transition-[translate,box-shadow,background-color,color,border-color] duration-[.25s,.25s,.2s,.2s,.2s] ease-brand'

// Design change 4, hero CTAs only: colour changes only (no lift, no glow),
// 200ms ease-out, off with reduced motion. Keyboard focus shows the same state
// as hover, next to the site-wide gold focus outline.
// (Class names are written out in full so Tailwind can find them.)
const HERO_TRANSITION = 'transition-[background-color,color,border-color] duration-200 ease-out motion-reduce:transition-none'

const VARIANTS = {
  // gold 86% + white 14%: a slightly brighter gold on hover
  'hero-gold': 'border-transparent bg-gold-500 text-ink ' +
    'hover:bg-[color-mix(in_srgb,var(--color-gold-500)_86%,white)] focus-visible:bg-[color-mix(in_srgb,var(--color-gold-500)_86%,white)]',
  'hero-line': 'border-gold-500 text-gold-300 bg-[rgba(0,0,0,.18)] ' +
    'hover:border-gold-300 hover:bg-[rgba(236,183,60,.1)] hover:text-text focus-visible:border-gold-300 focus-visible:bg-[rgba(236,183,60,.1)] focus-visible:text-text',
  gold: 'border-transparent bg-gold-500 text-ink hover:bg-gold-300 hover:-translate-y-0.5 hover:shadow-e-gold',
  line: 'border-gold-500 text-gold-300 bg-[rgba(0,0,0,.18)] hover:bg-[rgba(236,183,60,.12)] hover:text-text hover:-translate-y-0.5',
  // .mobile-cta .btn: gold with a fixed drop shadow (it wins over the gold hover shadow)
  cta: 'border-transparent bg-gold-500 text-ink shadow-[0_10px_30px_rgba(0,0,0,.5)] hover:bg-gold-300 hover:-translate-y-0.5',
  'line-fill':'border-gold-500 text-gold-300 bg-[rgba(0,0,0,.18)] hover:border-gold-500 hover:bg-gold-500 hover:text-ink hover:-translate-y-0.5',
}

const SIZES = {
  sm: 'px-4 py-[10px] text-t-sm',
  md: 'px-6 py-3 text-t-base',
  lg: 'px-[30px] py-[14px] text-t-md',
  block: 'w-full px-6 py-[14px] text-t-base',
  promo: 'px-4 py-[9px] text-t-sm uppercase',
  cta: 'w-full p-[15px] text-t-base',
}

export default function Button({ href, variant = 'gold', size = 'md', className = '', children, ...rest }) {
  return (
    <a href={href} className={`${BASE} ${variant.startsWith('hero-') ? HERO_TRANSITION : TRANSITION} ${VARIANTS[variant]} ${SIZES[size]} ${className}`} {...rest}>
      {children}
    </a>
  )
}
