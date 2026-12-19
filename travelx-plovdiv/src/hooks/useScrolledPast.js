import { useEffect, useState } from 'react'

// True once the page has scrolled more than `offset` px (original: nav.is-stuck at 48px).
export default function useScrolledPast(offset) {
  const [past, setPast] = useState(false)

  useEffect(() => {
    let ticking = false
    const update = () => { setPast(window.scrollY > offset); ticking = false }
    const onScroll = () => { if (!ticking) { requestAnimationFrame(update); ticking = true } }
    window.addEventListener('scroll', onScroll, { passive: true })
    update()
    return () => window.removeEventListener('scroll', onScroll)
  }, [offset])

  return past
}
