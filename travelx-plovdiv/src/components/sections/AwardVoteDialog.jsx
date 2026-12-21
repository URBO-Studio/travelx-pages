import { useEffect, useId, useRef } from 'react'
import NominationPanel from './NominationPanel.jsx'

// The homepage's nomination popup: the nomination form (NominationPanel.jsx, shared with the
// Awards page since 2.3.0, where it is embedded instead) in a popup.
// Built on the native modal <dialog>: the page behind becomes inert (focus
// stays inside) and Escape closes it. The parent mounts it afresh for every
// opening, so the form and the confirmation always start empty.
export default function AwardVoteDialog({ card, title, description, onClose }) {
  const id = useId()
  const ref = useRef(null), downOnBackdrop = useRef(false)

  useEffect(() => {
    const dialog = ref.current, root = document.documentElement
    // lock the page behind; pad by the scrollbar width so nothing shifts
    const bar = window.innerWidth - root.clientWidth
    const prev = [root.style.overflow, root.style.paddingRight]
    root.style.overflow = 'hidden'
    if (bar) root.style.paddingRight = bar + 'px'
    dialog.showModal()
    // the form's first field (the nominee)
    dialog.querySelector('input')?.focus()
    return () => {
      dialog.close()
      ;[root.style.overflow, root.style.paddingRight] = prev
    }
  }, [])

  // the dialog element is the dimmed area around the panel: a click that
  // starts and ends there closes it (a drag out of the panel doesn't)
  const onPointerDown = (e) => { downOnBackdrop.current = e.target === ref.current }
  const onClick = (e) => { if (downOnBackdrop.current && e.target === ref.current) onClose() }
  const onCancel = (e) => { e.preventDefault(); onClose() }

  return (
    <dialog
      ref={ref}
      aria-labelledby={`${id}-title`}
      onPointerDown={onPointerDown}
      onClick={onClick}
      onCancel={onCancel}
      className="m-0 h-dvh max-h-none w-full max-w-none overflow-hidden bg-transparent p-4 text-text backdrop:bg-[rgba(0,0,0,.35)] open:grid open:place-items-center max-600:p-3"
    >
      <NominationPanel id={id} card={card} title={title} description={description} onClose={onClose} />
    </dialog>
  )
}
