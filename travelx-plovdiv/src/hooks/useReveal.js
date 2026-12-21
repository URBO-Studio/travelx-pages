import { useEffect, useState } from 'react'

// Original .reveal / .is-in: fades the element up into place the first time it
// scrolls into view. With reduced motion it is shown straight away.
// Returns the classes to put on the element `ref` points at.
const showAtOnce = () =>
  window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)

export default function useReveal(ref) {
  const [shown, setShown] = useState(showAtOnce)

  useEffect(() => {
    if (showAtOnce()) return
    const io = new IntersectionObserver(([en]) => {
      if (en.isIntersecting) { setShown(true); io.disconnect() }
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 })
    io.observe(ref.current)
    return () => io.disconnect()
  }, [ref])

  return shown
    ? 'opacity-100 translate-none transition-[opacity,translate] duration-700 ease-brand-out'
    : 'opacity-0 translate-y-5'
}
