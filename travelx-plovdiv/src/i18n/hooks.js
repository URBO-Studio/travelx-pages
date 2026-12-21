import { useContext } from 'react'
import { CONTENT } from '../content/index.js'
import { PAGE_PATHS, pageHref } from '../lib/paths.js'
import { LanguageContext, PageContext } from './context.js'

export function useLang() {
  return useContext(LanguageContext)
}

// Content for the current language: const { hero } = useContent()
export function useContent() {
  return CONTENT[useLang()]
}

// 'home' or 'awards'
export function usePage() {
  return useContext(PageContext)
}

// Router path of the same page in another language, for the BG | EN switch.
export function langPath(lang, page = 'home') {
  return PAGE_PATHS[page][lang]
}

// A link to a section of the landing page ("#tickets"): as it is on the landing page itself, the
// landing page's address plus the section on any other page. Other links are left as they are.
export function useSectionHref() {
  const lang = useLang(), page = usePage()
  return (href) => (page === 'home' || !href.startsWith('#') ? href : pageHref('home', lang) + href)
}
