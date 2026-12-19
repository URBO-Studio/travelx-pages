import { useState } from 'react'

// A nominee's logo in a box of fixed size, whatever the logo's own shape: the original file in full
// colour on a white plate (as the site's other full-colour logos), centred and scaled to fit with
// its proportions kept (object-contain), never cropped or recoloured. Without a logo, or if the
// file can't be loaded, the nominee's initials in gold on a dark plate instead.
function initials(name) {
  // words in brackets ("(Plovdiv)") are left out
  const words = String(name).replace(/\([^)]*\)/g, ' ').replace(/[„“"«»()]/g, ' ').split(/[\s\-–—&/]+/).filter((w) => /[\p{L}\p{N}]/u.test(w))
  const pick = words.length > 1 ? [words[0], words[words.length - 1]] : words
  return pick.map((w) => [...w.replace(/^[^\p{L}\p{N}]+/u, '')][0] || '').join('').toLocaleUpperCase() || '★'
}

export default function NomineeLogo({ nominee, name, className = '', compact = false }) {
  const [broken, setBroken] = useState(false)
  if (nominee.logo && !broken) {
    return (
      // the box's size comes from className alone: the logo is placed inside it, so a tall or
      // wide file never changes the box
      <span className={'relative block bg-white ' + className}>
        <img
          src={nominee.logo}
          alt={name}
          loading="lazy"
          decoding="async"
          onError={() => setBroken(true)}
          className={'absolute inset-0 box-border block size-full object-contain ' + (compact ? 'p-[8px]' : 'p-[clamp(14px,1.8vw,22px)]')}
        />
      </span>
    )
  }
  return (
    <span
      role="img"
      aria-label={name}
      className={
        'relative flex items-center justify-center overflow-hidden bg-[#121212] ' +
        className
      }
    >
      <span
        aria-hidden="true"
        className={
          'grid place-items-center rounded-[50%] border border-[rgba(236,183,60,.55)] font-semibold tracking-[.04em] text-gold-500 ' +
          (compact ? 'size-11 text-t-sm' : 'size-[clamp(64px,7vw,84px)] text-t-xl')
        }
      >
        {initials(name)}
      </span>
    </span>
  )
}
