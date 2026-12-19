// Tests for the consent and GTM loader in index.html (the inline script in <head>), run in Node
// against a fake page: nothing loads before consent, prerendering waits, the City proposals test
// key leaves the address, withdrawal clears the tag cookies and reloads.   node --test backend/test/
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import vm from 'node:vm'

const HTML = readFileSync(new URL('../../index.html', import.meta.url), 'utf8')
// the consent script (since 2.2.11 the redirect to the site's address comes before it)
const SCRIPT = [...HTML.matchAll(/<script>\s*;\(function \(\) \{[\s\S]*?<\/script>/g)].map((m) => m[0]).find((s) => s.includes("'txpv-consent'")).replace(/^<script>|<\/script>$/g, '')
const KEY = '0123456789abcdef0123456789abcdef'

function page({ search = '', stored = null, prerendering = false, id = 'GTM-TSB3V9KM', origin = 'https://www.googletagmanager.com', cookies = [] } = {}) {
  const store = new Map(stored ? [['txpv-consent', JSON.stringify(stored)]] : [])
  const session = new Map()
  const appended = [], listeners = {}, jar = new Map(cookies.map((c) => [c, 'x']))
  let reloaded = 0, address = '/plovdiv/bg/' + search
  const document = {
    prerendering,
    head: { appendChild: (el) => appended.push(el) },
    createElement: () => ({}),
    addEventListener: (type, fn) => { listeners[type] = fn },
    get cookie() { return [...jar.keys()].map((k) => k + '=x').join('; ') },
    set cookie(v) { const name = v.split('=')[0]; if (/expires=Thu, 01 Jan 1970/.test(v)) jar.delete(name); else jar.set(name, 'x') },
  }
  const loc = new URL('https://travelx.bg' + address)
  const window = {}
  const sandbox = {
    window, document, URLSearchParams,
    location: { get search() { return loc.search }, get pathname() { return loc.pathname }, get hash() { return loc.hash }, hostname: 'travelx.bg', reload: () => { reloaded++ } },
    history: { state: null, replaceState: (_s, _t, url) => { address = url; const u = new URL('https://travelx.bg' + url); loc.search = u.search } },
    localStorage: { getItem: (k) => store.get(k) ?? null, setItem: (k, v) => store.set(k, v) },
    sessionStorage: { getItem: (k) => session.get(k) ?? null, setItem: (k, v) => session.set(k, v) },
  }
  vm.runInNewContext(SCRIPT.replace('%VITE_GTM_ID%', id).replace('%VITE_GTM_ORIGIN%', origin), sandbox)
  // copied into this context's arrays, so deepEqual compares values only
  const dl = () => Array.from(window.dataLayer, (x) => (x.event ? x.event : Array.from(x).slice(0, 2).join(' ')))
  return { window, appended, listeners, jar, dl, store, get address() { return address }, get reloaded() { return reloaded } }
}

test('no choice yet: defaults denied, nothing loaded, no tag event', () => {
  const p = page()
  assert.deepEqual(p.dl(), ['consent default'])
  const d = Array.from(p.window.dataLayer[0])[2]
  assert.deepEqual([d.ad_storage, d.ad_user_data, d.ad_personalization, d.analytics_storage], ['denied', 'denied', 'denied', 'denied'])
  assert.equal(p.appended.length, 0)
})

test('rejected before: still nothing loaded', () => {
  const p = page({ stored: { v: 1, analytics: false, marketing: false } })
  assert.equal(p.appended.length, 0)
  assert.deepEqual(p.dl(), ['consent default', 'consent update'])
})

test('analytics only: GTM loads once, advertising signals stay denied', () => {
  const p = page({ stored: { v: 1, analytics: true, marketing: false } })
  assert.equal(p.appended.length, 1)
  assert.equal(p.appended[0].src, 'https://www.googletagmanager.com/gtm.js?id=GTM-TSB3V9KM')
  const upd = Array.from(p.window.dataLayer[1])[2]
  assert.deepEqual([upd.analytics_storage, upd.ad_storage, upd.ad_user_data, upd.ad_personalization], ['granted', 'denied', 'denied', 'denied'])
  const ev = p.window.dataLayer.find((x) => x.event === 'txpv_consent_update')
  assert.deepEqual([ev.txpv_analytics, ev.txpv_marketing], ['granted', 'denied'])
  assert.deepEqual(p.dl(), ['consent default', 'consent update', 'txpv_consent_update', 'gtm.js'])
})

test('a choice saved under another version is asked again', () => {
  const p = page({ stored: { v: 0, analytics: true, marketing: true } })
  assert.equal(p.window.txpvConsent.get(), null)
  assert.equal(p.appended.length, 0)
})

test('prerendered: nothing loads until the page is shown', () => {
  const p = page({ stored: { v: 1, analytics: true, marketing: true }, prerendering: true })
  assert.equal(p.appended.length, 0)
  assert.ok(!p.dl().includes('txpv_consent_update'))
  p.listeners.prerenderingchange()
  assert.equal(p.appended.length, 1)
  assert.equal(p.dl().filter((e) => e === 'txpv_consent_update').length, 1)
})

test('granting in the page: loads once; granting more adds one event, never a second loader', () => {
  const p = page()
  p.window.txpvConsent.set({ analytics: true, marketing: false })
  p.window.txpvConsent.set({ analytics: true, marketing: true })
  assert.equal(p.appended.length, 1)
  assert.equal(p.dl().filter((e) => e === 'txpv_consent_update').length, 2)
  assert.equal(p.reloaded, 0)
  assert.deepEqual(JSON.parse(p.store.get('txpv-consent')).marketing, true)
})

test('withdrawal: tag cookies removed, the page reloads; other cookies stay', () => {
  const p = page({ stored: { v: 1, analytics: true, marketing: true }, cookies: ['_ga', '_ga_ABC', '_gid', '_fbp', '_fbc', '_gcl_au', 'other'] })
  p.window.txpvConsent.set({ analytics: false, marketing: false })
  assert.deepEqual([...p.jar.keys()], ['other'])
  assert.equal(p.reloaded, 1)
  const last = Array.from(p.window.dataLayer.at(-1))[2]
  assert.deepEqual([last.analytics_storage, last.ad_storage], ['denied', 'denied'])
})

test('the City proposals test key leaves the address and is kept for the tab', () => {
  const p = page({ search: `?city-test=${KEY}&utm_source=x` })
  assert.equal(p.address, '/plovdiv/bg/?utm_source=x')
  assert.equal(p.window.__txpvCityTest, KEY)
  const bad = page({ search: '?city-test=not-a-key' })
  assert.equal(bad.address, '/plovdiv/bg/')
  assert.equal(bad.window.__txpvCityTest, '')
})

test('without a container ID in the build: never loads', () => {
  const p = page({ stored: { v: 1, analytics: true, marketing: true }, id: '%VITE_GTM_ID%' })
  assert.equal(p.window.txpvConsent.enabled, false)
  assert.equal(p.appended.length, 0)
})

test('the 2.2.3 release (VITE_GTM_ID empty): switched off, nothing loads even with a stored yes', () => {
  const p = page({ stored: { v: 1, analytics: true, marketing: true }, id: '' })
  assert.equal(p.window.txpvConsent.enabled, false)
  p.window.txpvConsent.set({ analytics: true, marketing: true })
  assert.equal(p.appended.length, 0)
  // the City proposals test key is still kept out of the address
  const q = page({ search: `?city-test=${KEY}`, id: '' })
  assert.equal(q.address, '/plovdiv/bg/')
})
