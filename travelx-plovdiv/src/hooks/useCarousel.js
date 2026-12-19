import { useCallback, useEffect, useState } from 'react'

// Original .car script: a horizontally scrolling track with optional
// prev/next buttons and a gold progress rail. `overflow` is false when
// everything fits, which hides the arrows and the rail (visibility only).
export default function useCarousel(trackRef, barRef) {
  const [state, setState] = useState({ overflow: false, atStart: true, atEnd: false })

  useEffect(() => {
    const track = trackRef.current
    const sync = () => {
      const max = track.scrollWidth - track.clientWidth
      const next = { overflow: max > 2, atStart: track.scrollLeft <= 2, atEnd: track.scrollLeft >= max - 2 }
      setState((s) => (s.overflow === next.overflow && s.atStart === next.atStart && s.atEnd === next.atEnd ? s : next))
      const bar = barRef?.current
      if (bar && max > 2) {
        const frac = track.clientWidth / track.scrollWidth
        bar.style.width = (frac * 100) + '%'
        bar.style.marginLeft = ((track.scrollLeft / max) * (100 - frac * 100)) + '%'
      }
    }
    track.addEventListener('scroll', sync, { passive: true })
    window.addEventListener('resize', sync)
    window.addEventListener('load', sync)
    // also re-measure when the track itself changes size (fonts, images)
    const ro = new ResizeObserver(sync)
    ro.observe(track)
    sync()
    return () => {
      track.removeEventListener('scroll', sync)
      window.removeEventListener('resize', sync)
      window.removeEventListener('load', sync)
      ro.disconnect()
    }
  }, [trackRef, barRef])

  // one item plus the gap, as in the original
  const step = useCallback(() => {
    const track = trackRef.current
    const first = track.querySelector('li, figure')
    const gap = parseFloat(getComputedStyle(track).columnGap) || 16
    return first ? first.getBoundingClientRect().width + gap : 280
  }, [trackRef])

  const scroll = useCallback((dir) => trackRef.current.scrollBy({ left: step() * dir }), [trackRef, step])

  const onKeyDown = useCallback((e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); scroll(1) }
    if (e.key === 'ArrowLeft') { e.preventDefault(); scroll(-1) }
  }, [scroll])

  return { ...state, scroll, onKeyDown }
}
