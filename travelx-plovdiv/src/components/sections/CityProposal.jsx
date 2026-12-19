import { useEffect, useRef, useState } from 'react'
import { useContent } from '../../i18n/hooks.js'
import useReveal from '../../hooks/useReveal.js'
import SectionHeading from '../ui/SectionHeading.jsx'
import CityProposalDialog from './CityProposalDialog.jsx'

// "Want the next TravelX to be in your city?": between Past events and the Plovdiv banner.
// The section is shown only while the form takes suggestions: the page asks the WordPress route
// (GET VITE_CITY_PROPOSALS_ENDPOINT) and shows it when the answer is { open: true }, that is in
// Live mode, or in Test mode with the test link (?city-test=<key> on the page, kept for the tab by the head script; see
// backend/CITY-PROPOSALS.md). Off, no endpoint in the build, or no answer: nothing is shown, so a
// form that cannot be sent is never on the page.
const ENDPOINT = import.meta.env.VITE_CITY_PROPOSALS_ENDPOINT || ''

export default function CityProposal() {
  const [status, setStatus] = useState(null) // { open, test, testKey } once known

  useEffect(() => {
    if (!ENDPOINT) return
    // the head script (index.html) takes ?city-test= out of the address before any tag could see
    // it and keeps it for this tab in window.__txpvCityTest; the address is read only as a fallback
    const key = window.__txpvCityTest || new URLSearchParams(window.location.search).get('city-test') || ''
    const testKey = /^[0-9a-f]{32}$/.test(key) ? key : ''
    const abort = new AbortController()
    fetch(ENDPOINT + (testKey ? '?test=' + testKey : ''), { credentials: 'omit', signal: abort.signal })
      .then((res) => (res.ok ? res.json() : null))
      .then((data) => { if (data && data.ok === true && data.open === true) setStatus({ test: data.test === true, testKey }) })
      .catch(() => {})
    return () => abort.abort()
  }, [])

  return status ? <CitySection test={status.test} testKey={status.test ? status.testKey : ''} /> : null
}

// A short centred block (heading with "your city" in gold and one gold button right under it) that
// rises in as a whole when it comes into view (useReveal, as the other headings). The button opens
// the suggestion form (CityProposalDialog) over the page; the page stays where it was.
function CitySection({ test, testKey }) {
  const { cityProposal: t } = useContent()
  const ref = useRef(null)
  const reveal = useReveal(ref)
  const [open, setOpen] = useState(false)
  const buttonRef = useRef(null), wasOpen = useRef(false)

  // back on the button once the form has closed, without moving the page
  useEffect(() => {
    if (open) { wasOpen.current = true; return }
    if (wasOpen.current) buttonRef.current?.focus({ preventScroll: true })
  }, [open])

  return (
    <section id="suggest-city" className="pb-(--section-y)">
      <div ref={ref} className={`wrap flex flex-col items-center text-center ${reveal}`}>
        <SectionHeading text={t.heading} className="max-w-[30ch]" />
        <button
          ref={buttonRef}
          type="button"
          aria-haspopup="dialog"
          onClick={() => setOpen(true)}
          className={
            'mt-[clamp(22px,2.6vw,32px)] inline-flex min-h-[52px] cursor-pointer items-center justify-center rounded-sm border border-transparent bg-gold-500 px-[30px] py-[14px] ' +
            'text-t-md leading-[1.2] font-semibold whitespace-nowrap text-ink uppercase ' +
            // the site's gold button: a slightly lighter gold, a 2px lift and a soft gold shadow on hover
            'transition-[translate,box-shadow,background-color] duration-[.25s,.25s,.2s] ease-brand motion-reduce:transition-none ' +
            'hover:-translate-y-0.5 hover:bg-gold-300 hover:shadow-[0_10px_32px_-8px_rgba(236,183,60,.55)] ' +
            'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-500 max-600:w-full max-600:whitespace-normal'
          }
        >
          {t.cta}
        </button>
      </div>
      {open && <CityProposalDialog test={test} testKey={testKey} onClose={() => setOpen(false)} />}
    </section>
  )
}
