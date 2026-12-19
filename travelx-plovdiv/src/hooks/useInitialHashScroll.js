import { useLayoutEffect } from 'react'

// On a page load with a section hash (/#program, /bg/#tickets …) the browser
// tries to jump to the target while parsing the document and again on `load`,
// but React renders the sections only after that, so the jump never happens.
// This does it once after the first render, before the first paint, so there
// is no visible jump from the top ('instant' skips the page's smooth scrolling).
// Later hash changes are left to the browser.
//
// Where the section ends up: after the browser's own jump the header turns
// sticky and gets shorter, which moves the section up by the same amount, so
// on the original page (and after a click on a nav link) a section rests at
// its scroll-margin-top minus that shrink. Things settling just after the
// jump — the header shrink, the fade-in of nearby elements, the Cyrillic font
// arriving — can nudge it, so the position is checked again once they are
// done, unless the visitor has started scrolling by then.
// The shrink is the difference between the header bar heights in Header.jsx:
// 72 → 62px, and 64 → 58px at 900px and below.
const headerShrink = () => (window.matchMedia('(max-width: 900px)').matches ? 6 : 10)
const SETTLE_MS = [450, 900]  // after the header (.3s) and fade-in (.7s) transitions
const USER_INPUT = ['wheel', 'touchstart', 'keydown', 'pointerdown']

export default function useInitialHashScroll() {
  useLayoutEffect(() => {
    const id = decodeURIComponent(window.location.hash.slice(1))
    const target = id && document.getElementById(id)
    if (!target) return

    const restingTop = () => parseFloat(getComputedStyle(target).scrollMarginTop) - headerShrink()
    const place = () => window.scrollBy({ top: target.getBoundingClientRect().top - restingTop(), behavior: 'instant' })
    place()

    let active = true
    const stop = () => { active = false }
    const check = () => { if (active) place() }
    USER_INPUT.forEach((t) => window.addEventListener(t, stop, { once: true, passive: true }))
    const timers = SETTLE_MS.map((ms) => setTimeout(check, ms))
    document.fonts?.ready.then(check)
    return () => {
      active = false
      timers.forEach(clearTimeout)
      USER_INPUT.forEach((t) => window.removeEventListener(t, stop))
    }
  }, [])
}
