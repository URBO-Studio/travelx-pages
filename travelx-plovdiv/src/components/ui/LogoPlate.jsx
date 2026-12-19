// The white plate the hero's logo row uses for full-colour logos (the Plovdiv coat of arms first,
// the Ministry of Tourism last), so both plates are exactly the same: 68×48px, 38px tall on phones
// (the Ministry plate's size), the same white, radius and padding. The logo is centred and keeps
// its own proportions (object-contain); its colours are never changed.
export const PLATE =
  'flex flex-none items-center justify-center rounded-sm bg-white px-[.5em] py-[.35em] ' +
  'h-12 w-[68px] max-600:h-[38px] max-600:w-[54px]'
export const PLATE_IMG = 'max-h-full max-w-full object-contain'

export default function LogoPlate({ children, className = '' }) {
  return <span className={`${PLATE} ${className}`}>{children}</span>
}
