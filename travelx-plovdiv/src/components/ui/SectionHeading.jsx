import { useLang } from '../../i18n/hooks.js'

// Original .h2: uppercase, centred, the `em` part in gold.
// `text` is { before, em, after } from the content files.
export default function SectionHeading({ text, id, className = '' }) {
  const lang = useLang()
  return (
    <h2
      id={id}
      className={
        'text-center text-t-h2 leading-[1.05] font-semibold tracking-[.005em] text-balance uppercase ' +
        (lang === 'bg' ? 'wrap-break-word ' : '') + className
      }
    >
      {text.before}{text.em && <em className="not-italic text-gold-500">{text.em}</em>}{text.after}
    </h2>
  )
}
