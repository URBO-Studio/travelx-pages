import { createContext } from 'react'

export const LanguageContext = createContext('en')
// Which page is showing: 'home' (the landing page) or 'awards' (2.3.0). The header, menu and
// buttons use it to turn the landing page's section links (#tickets) into full links elsewhere.
export const PageContext = createContext('home')
