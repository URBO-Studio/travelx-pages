import { useCallback, useEffect, useId, useMemo, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import { useContent, useLang } from '../../i18n/hooks.js'
import { PREVIEW, formatVotes, useAwardsData, voteRequest } from '../../lib/awardsApi.js'
import { CARDS } from '../../content/awardCards.js'
import AwardCardsRow from '../sections/AwardCardsRow.jsx'
import NominationPanel from '../sections/NominationPanel.jsx'
import AwardsVoteDialog from './AwardsVoteDialog.jsx'
import NomineeLogo from './NomineeLogo.jsx'

// The nine award categories: the homepage's award cards (content/awardCards.js), whose IDs are the
// nomination categories (the plugin's TXPV_NOMINATION_CATEGORIES); names from content
// `awards.titles` in the same order.
const CATEGORIES = CARDS.map((c) => c.file)

// The Awards page's main part (2.3.0): the homepage's award carousel to pick a category (the
// selection is kept in ?category=, so a category can be linked to), the selected category's
// approved nominees as cards with their counts, the nomination form below them, and the vote
// popup. The counts come only from the server: the public data, refreshed
// every 60 s while the page is visible, and a vote's own answer.
export default function AwardsBoard() {
  const { awards, awardsPage: t } = useContent()
  const lang = useLang()
  const { status, data, stale, receivedAt, refresh, retry } = useAwardsData()
  const [params, setParams] = useSearchParams()
  const fromLink = CATEGORIES.indexOf(params.get('category'))
  // without a link, the middle card is selected, as on the homepage
  const [cur, setCur] = useState(fromLink >= 0 ? fromLink : Math.floor(CATEGORIES.length / 2))
  const voteRefs = useRef({}), titleRef = useRef(null)
  const formId = useId()
  const [voting, setVoting] = useState(null) // the nominee whose popup is open
  // a vote's answer carries the nominee's new count, straight from the ledger. The public list is
  // cached on the server for up to 30 s, so a list loaded right after the vote can still be one
  // behind: for 90 s the higher of the two is shown. Both numbers come from the server.
  const [fresh, setFresh] = useState({})
  const freshTimers = useRef([])
  useEffect(() => () => freshTimers.current.forEach(clearTimeout), [])
  // a list from a newer ledger version (a hidden nominee, an import, a vote the spreadsheet
  // refused) can rightly be lower: the vote's own count is not kept above it any more
  const ledgerVersion = status === 'ready' && Number.isInteger(data.ledgerVersion) ? data.ledgerVersion : null
  const [seenVersion, setSeenVersion] = useState(ledgerVersion)
  if (ledgerVersion !== seenVersion) {
    setSeenVersion(ledgerVersion)
    if (seenVersion !== null && ledgerVersion !== null && ledgerVersion > seenVersion) setFresh({})
  }

  const select = useCallback((i) => {
    setCur(i)
    setParams((p) => { p.set('category', CATEGORIES[i]); return p }, { replace: true, preventScrollReset: true })
  }, [setParams])
  // a click on the card already selected ("View nominees"): bring its nominees into view
  const showNominees = () => {
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    titleRef.current?.scrollIntoView({ block: 'start', behavior: still ? 'auto' : 'smooth' })
  }

  const category = CATEGORIES[cur]
  // open: the server says so (in the administrator's preview, the test data's own answer: open in
  // Test mode only). suspended: the server has stopped new votes after a failed safety check; the
  // last verified counts stay on show, and the vote buttons and the form are not offered
  const suspended = status === 'ready' && data.suspended === true
  const closesAt = status === 'ready' && data.closesAt ? new Date(data.closesAt) : null
  const pastClosing = !!closesAt && closesAt.getTime() <= receivedAt
  const open = status === 'ready' && data.open === true && !suspended && !pastClosing
  const closed = status === 'ready' && !open && !suspended
  const collator = useMemo(() => new Intl.Collator(lang === 'bg' ? 'bg' : 'en', { sensitivity: 'base' }), [lang])
  // alphabetical in the page's language, so the order never jumps when the counts change
  const nominees = useMemo(() => {
    const list = status === 'ready' && Array.isArray(data.categories?.[category]) ? data.categories[category] : []
    return list
      .filter((n) => Number.isInteger(n?.id) && n.name && typeof n.name.en === 'string')
      .map((n) => ({ ...n, votes: fresh[n.id] !== undefined ? Math.max(n.votes, fresh[n.id]) : n.votes }))
      .sort((a, b) => collator.compare(a.name[lang] || a.name.en, b.name[lang] || b.name.en))
  }, [status, data, category, collator, lang, fresh])

  const closeVote = useCallback(() => {
    const k = voting?.id
    setVoting(null)
    requestAnimationFrame(() => voteRefs.current[k]?.focus())
  }, [voting])
  const onVoted = useCallback((votes) => {
    // the server's own new count, then the whole list again from the server
    if (votes !== null && voting) {
      const id = voting.id
      setFresh((f) => ({ ...f, [id]: votes }))
      freshTimers.current.push(setTimeout(() => setFresh((f) => { const { [id]: _gone, ...rest } = f; return rest }), 90000))
    }
    refresh({ fresh: true })
  }, [voting, refresh])
  const onStale = useCallback(() => refresh({ fresh: true }), [refresh])

  return (
    <>
      {PREVIEW && (
        <p role="note" className="mx-auto mt-[clamp(20px,3vw,28px)] max-w-[760px] rounded-[10px] border border-dashed border-gold-500 px-4 py-3 text-center text-t-sm text-gold-300">
          <strong className="font-semibold">{t.preview.label}</strong> {PREVIEW.mode === 'test' ? t.preview.test : t.preview.off}
        </p>
      )}
      <div className="mt-[clamp(20px,3vw,28px)] flex min-h-7 flex-wrap items-center justify-center gap-x-4 gap-y-2 text-center text-t-sm" aria-live="polite">
        {status === 'loading' && <span className="text-text-faint">{t.status.loading}</span>}
        {/* the closing time is not shown (17.12.2026); the server still closes voting on time */}
        {open && (
          <span className="inline-flex items-center gap-2 font-semibold text-gold-300">
            <span aria-hidden="true" className="size-2 rounded-[50%] bg-gold-500 shadow-[0_0_0_4px_rgba(236,183,60,.18)]" />
            {t.status.open}
          </span>
        )}
        {closed && <span className="font-semibold text-text-soft">{t.status.closed}</span>}
        {suspended && <span role="status" className="max-w-[620px] font-semibold text-text-soft">{t.status.suspended}</span>}
      </div>

      {/* the homepage's award carousel (shared, AwardCardsRow.jsx): the centred card is the
          selected category; arrows, dots, swipe, the arrow keys or a click on a card select
          another, and its nominees show below. It never moves by itself. */}
      <div className="mt-[clamp(28px,4vw,44px)]">
        <AwardCardsRow
          cur={cur}
          onMove={select}
          onCardClick={(k) => (k === cur ? showNominees() : select(k))}
          cardButton={t.cardButton}
          cardProps={(k) => ({ 'aria-label': t.cardLabel.replace('{title}', awards.titles[k]), 'aria-pressed': k === cur, 'aria-controls': 'awards-panel' })}
        />
      </div>

      <section
        id="awards-panel"
        aria-labelledby="awards-panel-title"
        className="mt-[clamp(32px,4.5vw,56px)]"
      >
        <h2 ref={titleRef} id="awards-panel-title" aria-live="polite" className="scroll-mt-[96px] text-center text-t-xl leading-[1.2] font-semibold text-balance">{awards.titles[cur]}</h2>

        {stale && status === 'ready' && (
          <p role="status" className="mx-auto mt-4 max-w-[620px] text-center text-t-sm text-text-faint">{t.status.stale}</p>
        )}

        {status === 'loading' && (
          <ul aria-hidden="true" className="mt-[clamp(24px,3vw,36px)] grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-[clamp(14px,1.6vw,22px)] max-600:grid-cols-2 max-600:gap-3">
            {[0, 1, 2, 3].map((k) => (
              <li key={k} className="h-[330px] animate-pulse rounded-[14px] border border-hair bg-bg-raised motion-reduce:animate-none max-600:h-[260px]" />
            ))}
          </ul>
        )}

        {(status === 'error' || status === 'off') && (
          <div className="mx-auto mt-[clamp(24px,3vw,36px)] max-w-[620px] rounded-[14px] border border-hair bg-bg-raised px-6 py-8 text-center">
            <p className="text-t-base text-text-soft">{status === 'error' ? t.status.error : t.status.notOpen}</p>
            {status === 'error' && (
              <button type="button" onClick={retry} className="mt-5 inline-flex min-h-11 items-center rounded-sm border border-gold-500 px-5 text-t-sm font-semibold text-gold-300 transition-colors duration-200 hover:bg-[rgba(236,183,60,.12)] hover:text-text">
                {t.status.retry}
              </button>
            )}
          </div>
        )}

        {status === 'ready' && nominees.length === 0 && (
          <div className="mx-auto mt-[clamp(24px,3vw,36px)] max-w-[620px] rounded-[14px] border border-hair bg-bg-raised px-6 py-8 text-center">
            <p className="text-t-base text-text-soft">{t.empty}</p>
          </div>
        )}

        {status === 'ready' && nominees.length > 0 && (
          <>
            <ul className="mt-[clamp(24px,3vw,36px)] grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-[clamp(14px,1.6vw,22px)] max-600:grid-cols-2 max-600:gap-3">
              {nominees.map((n) => {
                const name = n.name[lang] || n.name.en
                const v = formatVotes(n.votes, lang, t.votes)
                return (
                  <li key={n.id} className="flex flex-col overflow-hidden rounded-[14px] border border-hair bg-bg-raised shadow-[0_10px_26px_rgba(0,0,0,.28)] transition-[border-color] duration-200 hover:border-[rgba(236,183,60,.4)]">
                    <NomineeLogo nominee={n} name={name} className="aspect-[16/10] w-full" />
                    <div className="flex flex-1 flex-col p-[clamp(14px,1.6vw,20px)] max-600:p-3">
                      <h3 className="line-clamp-3 min-h-[2.6em] text-t-md leading-[1.3] font-semibold text-balance [overflow-wrap:anywhere] max-600:text-t-base" title={name}>{name}</h3>
                      <p className="mt-auto pt-3 leading-none" aria-label={`${v.num} ${v.word}`}>
                        <span className="text-t-2xl font-semibold text-gold-500 tabular-nums max-600:text-t-xl">{v.num}</span>
                        <span className="ml-2 text-t-sm text-text-soft max-600:ml-1.5">{v.word}</span>
                      </p>
                      <button
                        type="button"
                        ref={(el) => { voteRefs.current[n.id] = el }}
                        aria-haspopup="dialog"
                        aria-label={open ? t.voteLabel.replace('{name}', name) : undefined}
                        disabled={!open}
                        onClick={() => setVoting(n)}
                        className={
                          'mt-[clamp(14px,1.6vw,18px)] inline-flex min-h-11 w-full items-center justify-center rounded-sm border px-4 py-[10px] text-t-sm leading-[1.2] font-semibold tracking-[.08em] uppercase ' +
                          'transition-[background-color,border-color,color,translate,box-shadow] duration-200 ease-brand motion-reduce:transition-none ' +
                          (open
                            ? 'cursor-pointer border-transparent bg-gold-500 text-ink hover:-translate-y-0.5 hover:bg-gold-300 hover:shadow-e-gold'
                            : 'cursor-not-allowed border-hair-strong bg-transparent text-text-faint')
                        }
                      >
                        {open ? t.voteButton : suspended ? t.unavailableButton : t.closedButton}
                      </button>
                    </div>
                  </li>
                )
              })}
            </ul>
          </>
        )}
      </section>

      {/* the homepage's nomination form (NominationPanel.jsx), always open here, for the category
          selected in the carousel; the same route and rules as the homepage popup (one email
          counts once per category, for a nomination or a vote). Shown while voting is open. An
          accepted nomination may be a vote for an approved nominee: the counts are reloaded. */}
      {open && (
        <section aria-labelledby={`${formId}-heading`} className="mt-[clamp(56px,7vw,96px)]">
          <h2 id={`${formId}-heading`} className="text-center text-t-xl leading-[1.2] font-semibold text-balance">{t.nominateHeading}</h2>
          <div className="mt-[clamp(20px,3vw,32px)]">
            <NominationPanel
              id={formId}
              inline
              titleAs="h3"
              card={CARDS[cur]}
              title={awards.titles[cur]}
              description={awards.descriptions[cur]}
              onSent={onStale}
              send={PREVIEW ? voteRequest : undefined}
            />
          </div>
        </section>
      )}

      {voting && (
        <AwardsVoteDialog
          key={voting.id}
          category={category}
          categoryTitle={awards.titles[cur]}
          nominee={voting}
          onVoted={onVoted}
          onStale={onStale}
          onClose={closeVote}
        />
      )}
    </>
  )
}
