// Tests for the redirect to the site's one address in index.html (2.2.11): www. and http:// copies
// of the page go to https://travelx.bg with the same path, query and anchor; other hosts (local
// previews) and the right address are left alone.   node --test backend/test/
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import vm from 'node:vm'

const HTML = readFileSync(new URL('../../index.html', import.meta.url), 'utf8')
const SCRIPT = [...HTML.matchAll(/<script>\s*;\(function \(\) \{[\s\S]*?<\/script>/g)].map((m) => m[0]).find((s) => s.includes('%VITE_CANONICAL_ORIGIN%')).replace(/^<script>|<\/script>$/g, '')

function visit(address, canonical = 'https://travelx.bg') {
  const url = new URL(address)
  let went = null
  const location = { origin: url.origin, hostname: url.hostname, pathname: url.pathname, search: url.search, hash: url.hash, replace: (to) => { went = to } }
  vm.runInNewContext(SCRIPT.replace('%VITE_CANONICAL_ORIGIN%', canonical), { location })
  return went
}

test('www. and http:// go to https://travelx.bg, path, query and anchor kept', () => {
  assert.equal(visit('https://www.travelx.bg/plovdiv/bg/?city-test=abc&utm_source=x#tickets'), 'https://travelx.bg/plovdiv/bg/?city-test=abc&utm_source=x#tickets')
  assert.equal(visit('http://travelx.bg/plovdiv/'), 'https://travelx.bg/plovdiv/')
  assert.equal(visit('http://www.travelx.bg/plovdiv/#awards'), 'https://travelx.bg/plovdiv/#awards')
})

test('the right address, local previews and other hosts stay where they are', () => {
  assert.equal(visit('https://travelx.bg/plovdiv/bg/'), null)
  assert.equal(visit('http://localhost:5173/bg/'), null)
  assert.equal(visit('https://travelx.bg.evil.example/plovdiv/'), null)
  assert.equal(visit('https://staging.travelx.bg/plovdiv/'), null)
})

test('a build without the address (local dev) never redirects', () => {
  assert.equal(visit('https://www.travelx.bg/plovdiv/', '%VITE_CANONICAL_ORIGIN%'), null)
  assert.equal(visit('https://www.travelx.bg/plovdiv/', ''), null)
  assert.equal(visit('https://www.travelx.bg/plovdiv/', 'http://travelx.bg'), null, 'never to an insecure address')
})

test('the redirect runs first, so the city test link (?city-test=) reaches the right address intact', () => {
  const redirect = HTML.indexOf('%VITE_CANONICAL_ORIGIN%'), consent = HTML.indexOf("'txpv-consent'"), strip = HTML.indexOf('city-test')
  assert.ok(redirect > 0 && redirect < consent && redirect < strip, 'the redirect script comes before the consent script and the test-key handling')
  assert.equal(visit('http://www.travelx.bg/plovdiv/bg/?city-test=0123456789abcdef0123456789abcdef'), 'https://travelx.bg/plovdiv/bg/?city-test=0123456789abcdef0123456789abcdef')
  assert.equal(visit('https://www.travelx.bg/plovdiv/bg/?q=%D0%9F%D0%BB%D0%BE%D0%B2%D0%B4%D0%B8%D0%B2&a=1&a=2#awards'), 'https://travelx.bg/plovdiv/bg/?q=%D0%9F%D0%BB%D0%BE%D0%B2%D0%B4%D0%B8%D0%B2&a=1&a=2#awards')
  assert.equal(visit('http://travelx.bg/plovdiv'), 'https://travelx.bg/plovdiv', 'a path without the trailing slash is kept as it is')
})
