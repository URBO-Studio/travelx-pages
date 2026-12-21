import { useRef } from 'react'
import { TIERS } from '../../content/tickets.js'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { asset } from '../../lib/paths.js'
import Button from '../ui/Button.jsx'
import SectionHeading from '../ui/SectionHeading.jsx'

// Design change 28 (DESIGN-CHANGES.md): the warm light behind the cards is a painted image with
// real transparency (1774 × 887, 2:1), shown as it is: no gradients, no extra blur.
const LIGHT_IMAGE = `url("${asset('tickets-golden-light.png')}")`

// Original .tiers: two plain cards; only the Premium card carries the gold edge.
export default function Tickets() {
  const { tickets } = useContent()
  const headRef = useRef(null), tiersRef = useRef(null)
  const headReveal = useReveal(headRef), tiersReveal = useReveal(tiersRef)

  return (
    // overflow-x-clip: the light reaches past the cards; clip (not hidden) keeps it from widening the page
    <section id="tickets" className="overflow-x-clip pb-(--section-y)">
      <div className="wrap">
        <div ref={headRef} className={`mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
          <SectionHeading text={tickets.heading} />
        </div>
        {/* data-tiers: the mobile ticket bar hides while this is on screen */}
        <div
          ref={tiersRef}
          data-tiers
          style={{ '--tickets-light': LIGHT_IMAGE }}
          className={
            'mx-auto grid max-w-[760px] grid-cols-2 items-stretch gap-[clamp(18px,2.5vw,28px)] pt-[18px] ' +
            'max-600:max-w-[460px] max-600:grid-cols-1 max-600:gap-y-9 ' +
            // design change 28: the light image, behind the cards and everything in them, centred on
            // the cards and over their upper half (not behind the heading); 2:1 like the image, so
            // it is never stretched. Phones: wider than the stacked cards, over the Standard card
            'relative isolate before:pointer-events-none before:absolute before:-z-1 before:left-[25%] before:top-[7%] before:-translate-1/2 ' +
            'before:aspect-[2/1] before:w-[min(1100px,100vw)] before:bg-(image:--tickets-light) before:bg-size-[100%_100%] before:opacity-28 ' +
            // tablets: the image is narrower than the cards' area allows on desktop, so its brightest
            // part sits closer to the gold labels; a little lighter there keeps them readable
            'max-1100:before:opacity-22 max-600:before:top-[16%] max-600:before:w-[140%] max-600:before:opacity-28 ' + tiersReveal
          }
        >
          {/* the "Early bird" badge on the first ticket was removed on 08.12.2026; to show it again:
              badge={i === 0 ? tickets.badge : null} (the text stays in bg.js / en.js) */}
          {TIERS.map((tier, i) => <Tier key={tier.href} tier={tier} text={tickets.tiers[i]} />)}
        </div>
      </div>
    </section>
  )
}

function Tier({ tier, text, badge }) {
  return (
    <article
      className={
        'relative flex flex-col rounded-[14px] border p-[clamp(26px,2.8vw,36px)] ' +
        '[transition:border-color_.25s_var(--ease-brand),translate_.3s_var(--ease-brand-out)] motion-reduce:transition-none hover:-translate-y-[3px] ' +
        // design changes 22, 25 and 26 (originals in DESIGN-CHANGES.md): dark glass over the gold light
        // behind the cards. A dark translucent tint the light shows through, a reflection in the top
        // left corner and along the top, and a light shadow
        'bg-[rgba(50,50,50,.45)] backdrop-blur-[16px] backdrop-saturate-[1.4] ' +
        // design change 29 (DESIGN-CHANGES.md): the white glass reflection, a layer over the card's
        // glass and under its content (the card's blur makes it a stacking context, so -z-1 stays
        // inside it). It covers the upper 60% of the card, starts in the top left corner and fades
        // diagonally towards the centre; a mask feathers its lower edge so it never reaches the list
        'before:pointer-events-none before:absolute before:-z-1 before:inset-x-0 before:top-0 before:h-[60%] before:rounded-[13px] ' +
        'before:[mask-image:linear-gradient(180deg,#000_40%,transparent)] ' +
        // design change 10: Premium also keeps its faint gold wash at the top. Its top edge catches
        // warm light and the gold border has a soft gold glow around it (reference); its reflection
        // is the same white as Standard's, a touch stronger
        (tier.featured
          ? 'border-gold-500 hover:border-gold-300 shadow-[inset_0_1px_0_rgba(243,210,127,.4),0_0_24px_rgba(236,183,60,.18),0_10px_30px_rgba(0,0,0,.18)] ' +
            'bg-[linear-gradient(180deg,rgba(236,183,60,.07)_0%,rgba(236,183,60,0)_45%)] ' +
            'before:bg-[linear-gradient(135deg,rgba(255,255,255,.18)_0px,rgba(255,255,255,.10)_32px,rgba(255,255,255,.035)_50px,rgba(255,255,255,.025)_150px,transparent_260px)]'
          : 'border-[rgba(255,255,255,.16)] hover:border-hair-strong shadow-[inset_0_1px_0_rgba(255,255,255,.08),0_10px_30px_rgba(0,0,0,.18)] ' +
            'bg-[linear-gradient(180deg,rgba(255,255,255,.05),transparent_120px)] ' +
            'before:bg-[linear-gradient(135deg,rgba(255,255,255,.16)_0px,rgba(255,255,255,.09)_32px,rgba(255,255,255,.03)_50px,rgba(255,255,255,.02)_150px,transparent_260px)]')
      }
    >
      {badge && (
        <p className="absolute top-0 left-1/2 inline-flex -translate-1/2 items-center gap-[6px] rounded-pill bg-gold-500 px-[14px] py-[6px] text-t-xs font-semibold tracking-[.06em] whitespace-nowrap text-ink uppercase">
          {badge}
        </p>
      )}
      <h3 className="text-t-sm font-semibold tracking-[.16em] text-gold-500 uppercase">{text.name}</h3>
      <p className="mt-[14px] flex items-start gap-[6px] leading-[.9]">
        <span className="text-[length:clamp(3rem,2.3rem+2.2vw,4.25rem)] font-bold tracking-[-.02em] tabular-nums">{tier.price}</span>
        <small className="mt-[.28em] text-t-xl font-semibold text-gold-500">{tier.currency}</small>
      </p>
      <p className="mt-3 text-t-base leading-[1.35] text-text-soft">
        {text.sub.before}<span className="text-gold-500">X</span>{text.sub.after}
      </p>
      <div className="my-[clamp(20px,2.4vw,28px)] h-px bg-hair" />
      <ul className="mb-[clamp(24px,3vw,32px)] grid flex-1 content-start gap-3">
        {text.lead && <li className="flex items-start gap-[10px] leading-[1.45] font-semibold text-text">{text.lead}</li>}
        {text.features.map((f) => (
          <li key={f.text} className={`flex items-start gap-[10px] leading-[1.45] ${tier.featured ? 'text-text' : 'text-text-soft'}`}>
            <svg width="18" height="18" aria-hidden="true" className="mt-[2px] flex-none text-gold-500"><use href="#check" /></svg>
            {f.note
              ? <span><span>{f.text}</span><small className="mt-[2px] block text-t-xs text-text-faint">{f.note}</small></span>
              : f.text}
          </li>
        ))}
      </ul>
      <Button href={tier.href} target="_blank" rel="noopener" variant={tier.featured ? 'gold' : 'line-fill'} size="block">{text.cta}</Button>
    </article>
  )
}
