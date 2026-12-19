import { useEffect, useRef, useState } from 'react'

// Row-by-row scroll reveal (Speakers, Partners, Past events): when a visual row comes into view,
// all of its items fade in and rise together, with no delay between them (never left to right);
// the next row waits until the reader scrolls to it. Rows are found from the layout itself (items
// whose tops line up), so they follow the grid at every width (five, three, two or one across)
// and are found again when the width changes. One observer per section watches one item per row.
//
// { rowDelay: ms } (Speakers, 08.12.2026): rows that come into view together (two rows at once on
// a tall screen) start one after another from the top, rowDelay ms apart, so they never all
// appear at once. Rows the reader has already scrolled past (a jump further down) appear at once.
//
// An item, once shown, stays shown (also when scrolling back up). The items are always in the
// page at full size; only opacity and transform change, so nothing moves around them.
// With reduced motion, or without IntersectionObserver, everything shows at once.
export const REVEAL_EASE = 'cubic-bezier(.22,1,.36,1)'
export const REVEAL_TRANSITION = `opacity 700ms ${REVEAL_EASE}, transform 700ms ${REVEAL_EASE}`

const instant = () =>
  typeof window === 'undefined' || !('IntersectionObserver' in window) ||
  window.matchMedia('(prefers-reduced-motion: reduce)').matches

// The state classes for an item: hidden, it sits `rise` px lower (25 by default). The reveal uses
// `transform`, so an item's own hover movement (the `translate` and `scale` properties) stays
// separate and keeps its own timing.
export const revealClass = (shown, rise = 25) =>
  (shown ? 'opacity-100 [transform:none] ' : `opacity-0 ${rise === 20 ? '[transform:translateY(20px)]' : '[transform:translateY(25px)]'} `)

// Items are the elements under the returned ref with data-reveal="<index>".
// Returns [ref, shown, delay]: shown[i] is true once item i's row has been revealed; delay[i] is
// the ms its row waits before its transition starts (0 unless { rowDelay } is given).
export default function useRowReveal(count, { rowDelay = 0 } = {}) {
  const [state, setState] = useState(() => ({ shown: Array(count).fill(instant()), delay: Array(count).fill(0) }))
  const rootRef = useRef(null)

  useEffect(() => {
    if (instant()) return // already all shown (initial state)
    const root = rootRef.current
    const done = new Set()
    let io, timer

    const build = () => {
      io?.disconnect()
      // group the items still hidden into rows by their top edge; a hidden item's offset is the
      // same for all of them, so it doesn't change the grouping
      const rows = new Map()
      root.querySelectorAll('[data-reveal]').forEach((el) => {
        const i = Number(el.dataset.reveal)
        if (done.has(i)) return
        const r = el.getBoundingClientRect()
        const key = Math.round(r.top + window.scrollY)
        const row = rows.get(key) ?? { ids: [], lead: el, left: r.left, top: key }
        row.ids.push(i)
        // watch the row's leftmost item: in a carousel row it is the one in sight
        if (r.left < row.left) { row.lead = el; row.left = r.left }
        rows.set(key, row)
      })
      const byLead = new Map([...rows.values()].map((row) => [row.lead, row]))
      io = new IntersectionObserver((entries) => {
        const now = [], past = []
        const take = (lead, scrolledPast) => {
          io.unobserve(lead)
          ;(scrolledPast ? past : now).push(byLead.get(lead))
          byLead.delete(lead)
        }
        entries.forEach((e) => {
          // in view, or already scrolled past (a jump to a section further down)
          if (byLead.has(e.target) && (e.isIntersecting || e.boundingClientRect.bottom < 0)) take(e.target, !e.isIntersecting)
        })
        // rows a fast jump skipped over entirely (no callback of their own): show them too
        byLead.forEach((_, lead) => { if (lead.getBoundingClientRect().bottom < 0) take(lead, true) })
        if (!now.length && !past.length) return
        // the rows coming into view now, from the top, rowDelay ms apart; the whole row at once
        const delays = new Map()
        now.sort((a, b) => a.top - b.top).forEach((row, k) => row.ids.forEach((i) => delays.set(i, k * rowDelay)))
        const ids = [...now, ...past].flatMap((row) => row.ids)
        ids.forEach((i) => done.add(i))
        setState((s) => {
          const shown = s.shown.slice(), delay = s.delay.slice()
          ids.forEach((i) => { shown[i] = true; delay[i] = delays.get(i) ?? 0 })
          return { shown, delay }
        })
      }, { rootMargin: '0px 0px -6% 0px', threshold: 0.12 })
      byLead.forEach((_, lead) => io.observe(lead))
    }

    // once now, then again whenever the section's width changes the grid
    build()
    let width = root.clientWidth
    const ro = new ResizeObserver(() => {
      if (root.clientWidth === width) return
      width = root.clientWidth
      clearTimeout(timer)
      timer = setTimeout(build, 100)
    })
    ro.observe(root)
    return () => { ro.disconnect(); io?.disconnect(); clearTimeout(timer) }
  }, [count, rowDelay])

  return [rootRef, state.shown, state.delay]
}
