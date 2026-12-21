// Vite sets BASE_URL from VITE_BASE_PATH ("/" locally, "/plovdiv/" in production).
export const BASE = import.meta.env.BASE_URL

// URL of a file in public/assets, e.g. asset('hero-1600.jpg').
export const asset = (file) => `${BASE}assets/${file}`

// Router paths, relative to the base. The router's basename adds the base.
export const LANG_PATHS = { en: '/', bg: '/bg/' }

// The pages of the site, per language, as router paths. The Awards page (2.3.0) is its own folder,
// published as /plovdiv/awards/ and /plovdiv/bg/awards/ (scripts/build-wordpress-package.mjs).
export const PAGE_PATHS = {
  home: LANG_PATHS,
  awards: { en: '/awards/', bg: '/bg/awards/' },
}

// The full address of a page (with the base), for plain links that load the page afresh.
export const pageHref = (page, lang) => BASE + PAGE_PATHS[page][lang].slice(1)
