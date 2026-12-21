import { useContent } from '../../i18n/hooks.js'

// Original .stats__grid: four counters, 2 × 2 below 900px. One section gap (--section-y) above and
// below (02.12.2026), so the space between all sections is the same.
export default function Stats() {
  const { stats } = useContent()

  return (
    <div className="wrap">
      <div className="grid grid-cols-4 gap-(--s-5) py-(--section-y) text-center max-900:grid-cols-2 max-900:gap-y-(--s-6)">
        {stats.map((stat) => (
          <div key={stat.value}>
            <b className="block text-t-2xl leading-none font-semibold tabular-nums">{stat.value}</b>
            <span className="mt-[6px] block text-t-lg leading-[1.2] text-gold-500 max-600:text-t-md">{stat.label}</span>
          </div>
        ))}
      </div>
    </div>
  )
}
