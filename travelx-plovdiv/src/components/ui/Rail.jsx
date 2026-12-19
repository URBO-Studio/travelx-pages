// Original .rail: thin progress bar under a carousel. useCarousel sets the
// gold bar's width and offset through `barRef`. Hidden (but keeps its space)
// when the track doesn't overflow.
export default function Rail({ barRef, visible, className = '' }) {
  return (
    <div className={`mt-(--s-5) h-[3px] overflow-hidden rounded-[2px] bg-hair ${visible ? '' : 'invisible'} ${className}`}>
      <i ref={barRef} className="block h-full w-0 rounded-[2px] bg-gold-500 transition-[width,margin-left] duration-200 ease-linear" />
    </div>
  )
}
