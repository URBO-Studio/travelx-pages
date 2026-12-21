import { LanguageContext, PageContext } from './context.js'

export default function LanguageProvider({ lang, page = 'home', children }) {
  return (
    <LanguageContext value={lang}>
      <PageContext value={page}>{children}</PageContext>
    </LanguageContext>
  )
}
