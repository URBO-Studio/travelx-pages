// The Awards page's server calls (2.3.0). Both go to the WordPress plugin on the same site:
//   GET  VITE_AWARDS_ENDPOINT       (/wp-json/txpv/v1/awards) approved nominees and their counts
//   POST VITE_NOMINATIONS_ENDPOINT  (/wp-json/txpv/v1/nominations) a vote: the same route, checks
//        and one-vote-per-email-per-category rule as the homepage nomination form, with nomineeId
// The public data holds names, logo addresses and counts only. The visitor's email is sent only in
// the vote request itself, never anywhere else (no analytics, GTM or Meta event is sent from here).
//
// The administrator's preview (the Awards page while the Awards are Off or Test): WordPress serves
// the page to signed-in administrators only, with window.__TXPV_AWARDS_PREVIEW__ = { nonce, root,
// mode }. Then both calls go to the preview routes instead (root + 'awards-preview' and
// 'awards-preview/vote'), signed in with the WordPress cookie and the REST nonce; they read and
// write only the test tables, never the real votes, the queue or the spreadsheet.
import { useCallback, useEffect, useRef, useState } from 'react'
import { BASE } from './paths.js'

export const AWARDS_ENDPOINT = import.meta.env.VITE_AWARDS_ENDPOINT || ''
export const VOTE_ENDPOINT = import.meta.env.VITE_NOMINATIONS_ENDPOINT || ''
export const REFRESH_MS = 60000
const RETRY_MS = [5000, 15000, 30000]

// local development only (removed from the production build): ?__preview=test|off on the Awards page
// stands in for WordPress's injected settings, against backend/dev/awards-preview-server.mjs
function devPreview() {
  if (!import.meta.env.DEV || !AWARDS_ENDPOINT) return null
  const mode = new URLSearchParams(window.location.search).get('__preview')
  return mode === 'test' || mode === 'off' ? { nonce: 'dev', root: AWARDS_ENDPOINT.replace(/awards$/, ''), mode } : null
}

/** The administrator's preview, as WordPress put it into the page, or null (the public page). */
export const PREVIEW = (() => {
  const p = typeof window !== 'undefined' ? window.__TXPV_AWARDS_PREVIEW__ || devPreview() : null
  return p && typeof p.root === 'string' && typeof p.nonce === 'string' && /^https?:\/\//.test(p.root) ? p : null
})()

/** The vote request (fetch options and address): the public route, or in the preview its own. */
export function voteRequest(body, signal) {
  if (PREVIEW) {
    return fetch(PREVIEW.root + 'awards-preview/vote', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': PREVIEW.nonce },
      credentials: 'same-origin',
      signal,
      body: JSON.stringify(body),
    })
  }
  return fetch(VOTE_ENDPOINT, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'omit', signal, body: JSON.stringify(body) })
}

/**
 * One request for the public data (or the preview's test data): { state: 'ok', data } or
 * { state: 'off' } (no route, or "unavailable"). Throws on a network failure or an unexpected answer.
 */
export async function loadAwards({ fresh = false } = {}) {
  if (!AWARDS_ENDPOINT && !PREVIEW) return { state: 'off' }
  const url = new URL(PREVIEW ? PREVIEW.root + 'awards-preview' : AWARDS_ENDPOINT, window.location.href)
  // right after a vote, past any cached copy of the list
  if (fresh) url.searchParams.set('fresh', String(Date.now()))
  const abort = new AbortController(), timer = setTimeout(() => abort.abort(), 15000)
  try {
    const res = await fetch(url, PREVIEW
      ? { credentials: 'same-origin', cache: 'no-store', signal: abort.signal, headers: { Accept: 'application/json', 'X-WP-Nonce': PREVIEW.nonce } }
      : { credentials: 'omit', cache: 'no-cache', signal: abort.signal, headers: { Accept: 'application/json' } })
    if (res.status === 404 || res.status === 503) return { state: 'off' }
    const data = await res.json()
    if (!res.ok || data?.ok !== true || typeof data.categories !== 'object') throw new Error('unexpected answer')
    return { state: 'ok', data }
  } finally {
    clearTimeout(timer)
  }
}

/**
 * The public data, kept up to date: loaded once, then every 60 s while the page is visible (and
 * at once when it becomes visible again after that long). refresh({ fresh: true }) reloads now.
 * status: loading | ready | off | error; stale: the last refresh failed but earlier data is shown.
 */
export function useAwardsData() {
  const [state, setState] = useState({ status: 'loading', data: null, stale: false })
  const last = useRef(0), seq = useRef(0)
  // the ledger's version: an answer older than one already shown (a cached copy from before a
  // change that lowered a count) is not shown
  const version = useRef(-1), older = useRef(0)
  // nothing loaded yet and the load failed (offline for a moment, the server restarting): tries
  // again by itself after 5, 15 and 30 s, then the 60 s refresh goes on as usual
  const again = useRef({ timer: 0, tries: 0 }), loaded = useRef(false), reload = useRef(null)

  const refresh = useCallback(async (opts) => {
    const n = ++seq.current
    try {
      const r = await loadAwards(opts)
      if (n !== seq.current) return // a newer request has started; its answer wins
      last.current = Date.now()
      const v = r.state === 'ok' && Number.isInteger(r.data.ledgerVersion) ? r.data.ledgerVersion : null
      if (v !== null && v < version.current && older.current < 1) {
        // an older copy: keep what is shown, and ask once more past any cache (a second older
        // answer is taken: the version itself went back, after a reinstall)
        older.current++
        setTimeout(() => reload.current?.({ fresh: true }), 5000)
        return
      }
      older.current = 0
      if (v !== null) version.current = v
      // receivedAt: when the answer came (the page compares the closing time with it, not with a
      // clock read during rendering)
      setState(r.state === 'ok' ? { status: 'ready', data: r.data, stale: false, receivedAt: last.current } : { status: 'off', data: null, stale: false })
      loaded.current = r.state === 'ok'
      clearTimeout(again.current.timer)
      again.current = { timer: 0, tries: 0 }
    } catch {
      if (n !== seq.current) return
      last.current = Date.now()
      setState((s) => (s.data ? { ...s, stale: true } : { status: 'error', data: null, stale: false }))
      const wait = RETRY_MS[again.current.tries]
      if (!loaded.current && wait && document.visibilityState === 'visible') {
        clearTimeout(again.current.timer)
        again.current = { timer: setTimeout(() => reload.current?.(), wait), tries: again.current.tries + 1 }
      }
    }
  }, [])

  useEffect(() => { reload.current = refresh }, [refresh])

  useEffect(() => {
    // the first load: data from the server, an external system (the state is set when it answers)
    // eslint-disable-next-line react/set-state-in-effect
    refresh()
    const tick = () => { if (document.visibilityState === 'visible' && Date.now() - last.current >= REFRESH_MS - 1000) refresh() }
    const timer = setInterval(tick, REFRESH_MS)
    const onVisible = () => { if (document.visibilityState === 'visible') tick() }
    document.addEventListener('visibilitychange', onVisible)
    const pending = again.current
    return () => { clearInterval(timer); clearTimeout(pending.timer); document.removeEventListener('visibilitychange', onVisible) }
  }, [refresh])

  const retry = useCallback(() => { setState((s) => (s.data ? s : { ...s, status: 'loading' })); refresh({ fresh: true }) }, [refresh])
  return { ...state, refresh, retry }
}

/**
 * The vote request's answer as one outcome. 'ok' only for a 2xx with { ok: true }, never otherwise.
 * ok | duplicate | rate_limited | invalid_email | not_votable | closed | origin | unavailable | error
 */
export function voteOutcome(res, data) {
  if (res.ok && data.ok === true) return 'ok'
  if (data.code === 'duplicate' || res.status === 409) return 'duplicate'
  if (data.code === 'rate_limited' || res.status === 429) return 'rate_limited'
  if (data.code === 'forbidden' || res.status === 403) return 'origin'
  if (data.code === 'closed') return 'closed'
  // a refused nominee (no longer approved, voting not open for it) is "invalid" for the request
  if (data.code === 'invalid') return data.field === 'email' ? 'invalid_email' : 'not_votable'
  if (data.code === 'unavailable' || data.code === 'rest_no_route' || res.status === 404 || res.status === 503) return 'unavailable'
  return 'error'
}

/**
 * Whether the Awards page is public (the Awards are Live): /plovdiv/awards-status.json, written
 * by the plugin each time it publishes the site. Until it answers (and if it cannot be read) the
 * answer is false, so the header's Awards link keeps going to the homepage's Awards section.
 * Read past the browser's cache, with the minute in the address so a cache in between keeps an
 * answer for a minute at most.
 */
export function useAwardsLive(known = false) {
  const [live, setLive] = useState(known)
  useEffect(() => {
    if (known) return undefined
    let gone = false
    fetch(`${BASE}awards-status.json?m=${Math.floor(Date.now() / 60000)}`, { cache: 'no-store', credentials: 'omit' })
      .then((r) => (r.ok ? r.json() : null))
      .then((d) => { if (!gone && d && d.live === true) setLive(true) })
      .catch(() => {})
    return () => { gone = true }
  }, [known])
  return known || live
}

/** Minutes to wait (at least 1) from the answer's retry_after or its Retry-After header, or null. */
export function waitMinutes(res, data) {
  const seconds = Number(data.retry_after ?? res.headers.get('Retry-After'))
  return Number.isFinite(seconds) && seconds > 0 ? Math.max(1, Math.ceil(seconds / 60)) : null
}

/** "17 votes" / "1 глас": the count in the page's number format, with the right word. */
export function formatVotes(n, lang, words) {
  const num = new Intl.NumberFormat(lang === 'bg' ? 'bg-BG' : 'en-GB').format(n)
  return { num, word: new Intl.PluralRules(lang === 'bg' ? 'bg' : 'en').select(n) === 'one' ? words.one : words.other }
}
