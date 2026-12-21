// Shared SVG gradients and symbols, copied from the original page's sprite.
// Speaker placeholders use #person + #sil; masterclass cards use #x + #gold;
// ticket features use #check; the promo panel uses #x.
export default function SvgDefs() {
  return (
    <svg width="0" height="0" style={{ position: 'absolute' }} aria-hidden="true">
      <defs>
        <linearGradient id="gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stopColor="#f6d57f" /><stop offset=".5" stopColor="#ecb73c" /><stop offset="1" stopColor="#b8891f" /></linearGradient>
        <linearGradient id="sil" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stopColor="#6b6b6b" /><stop offset="1" stopColor="#474747" /></linearGradient>
        <symbol id="person" viewBox="0 0 200 180"><circle cx="100" cy="62" r="38" /><path d="M18 180c4-46 40-74 82-74s78 28 82 74z" /></symbol>
        <symbol id="check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="currentColor" opacity=".16" /><path d="M7.5 12.5l3 3 6-6.5" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></symbol>
        <symbol id="x" viewBox="0 0 100 100"><path d="M0 0h28l22 34L72 0h28L64 50l36 50H72L50 66 28 100H0l36-50z" /></symbol>
      </defs>
    </svg>
  )
}
