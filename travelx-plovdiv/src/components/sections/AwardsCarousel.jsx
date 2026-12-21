import { useCallback, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import { CARDS } from '../../content/awardCards.js'
import SectionHeading from '../ui/SectionHeading.jsx'
import AwardCardsRow from './AwardCardsRow.jsx'
import AwardVoteDialog from './AwardVoteDialog.jsx'

// The homepage's Awards section: the heading, the carousel of the nine awards (AwardCardsRow.jsx,
// shared with the Awards page since 2.3.0; the cards themselves are in content/awardCards.js) and
// the nomination popup a card opens.
export default function AwardsCarousel() {
  const { awards } = useContent()
  const headRef = useRef(null)
  const headReveal = useReveal(headRef)
  const n = CARDS.length
  // Direct nomination links for ads, e.g. /plovdiv/bg/?nominate=award-wine: the page starts
  // with that award selected and its popup open (nothing is filled in or sent). Read once, on
  // the first render; other parameters (utm_*, fbclid…) are ignored, and an unknown award
  // opens nothing.
  const [params, setParams] = useSearchParams()
  const [linked] = useState(() => CARDS.findIndex((c) => c.file === params.get('nominate')))
  const [cur, setCur] = useState(linked >= 0 ? linked : Math.floor(n / 2))

  // design change 17 (voting prototype): the award whose test popup is open.
  // Closing it puts focus back on that award's card.
  const cardRefs = useRef([])
  const [voting, setVoting] = useState(linked >= 0 ? linked : null)
  const closeVote = useCallback(() => {
    const k = voting
    setVoting(null)
    // a direct link's ?nominate= goes with the popup (replacing the history entry, so Back is
    // unchanged and a refresh doesn't reopen it); other parameters such as utm_* stay
    if (params.has('nominate')) setParams((p) => { p.delete('nominate'); return p }, { replace: true })
    requestAnimationFrame(() => cardRefs.current[k]?.focus())
  }, [voting, params, setParams])

  return (
    <section id="awards" className="overflow-hidden pb-(--section-y)">
      <div className="wrap max-w-(--container-wide)">
        <div ref={headRef} className={`mb-[clamp(36px,5vw,72px)] ${headReveal}`}>
          <SectionHeading text={awards.heading} />
        </div>
        {/* design change 17 (voting prototype): a card is a button that selects its award and
            opens the test popup, instead of the nomination email link; its accessible name stays
            the one the card always had ("Nominate: …") */}
        <AwardCardsRow
          cur={cur}
          onMove={setCur}
          onCardClick={(k) => { setCur(k); setVoting(k) }}
          cardButton={awards.cardButton}
          cardProps={(k) => ({ 'aria-haspopup': 'dialog', 'aria-label': awards.items[k].alt })}
          cardRefs={cardRefs}
        />
      </div>
      {/* outside the carousel region, so its arrow keys don't reach the form */}
      {voting !== null && (
        <AwardVoteDialog
          key={voting}
          card={CARDS[voting]}
          title={awards.titles[voting]}
          description={awards.descriptions[voting]}
          onClose={closeVote}
        />
      )}
    </section>
  )
}
