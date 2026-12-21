// Packages the site as the TravelX Plovdiv WordPress plugin zip.
//
//   node scripts/build-wordpress-package.mjs
//   node scripts/build-wordpress-package.mjs --check   steps 1–4 only: builds and checks the staged
//                                                      site, writes no zip (allowed for -dev versions)
//
// 1. Builds the React/Vite app (production mode: base /plovdiv/, from .env.production).
// 2. Checks the build: base path, bundles, every file of public/assets copied.
// 3. Stages dist/wordpress/travelx-plovdiv/: the plugin (wordpress/travelx-plovdiv.php, its
//    "Version:" header synced from TXPV_VERSION, as tools/build.py did) and site/:
//      index.html      English, with its own SEO head
//      bg/index.html   Bulgarian, the same build with the Bulgarian SEO head
//      awards/index.html, bg/awards/index.html   the Awards page (2.3.0), the same build with
//                      the Awards page's own head (the app picks the page from the address)
//      assets/         images and fonts (from public/assets)
//      static/         the hashed JS and CSS bundles
//      .htaccess, static/.htaccess   from wordpress/site.htaccess, wordpress/static.htaccess
// 4. Checks the staged site: both heads, every /plovdiv/… reference resolves to a
//    file, nothing that must not ship (source maps, localhost, Apps Script URLs).
// 5. Writes dist/wordpress/travelx-plovdiv-<version>.zip.
//
// Bump TXPV_VERSION in wordpress/travelx-plovdiv.php before building an update:
// WordPress republishes /plovdiv/ only when the version differs from the published one.
// Only Node built-ins are used; nothing is uploaded anywhere.

import { spawnSync } from 'node:child_process'
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs'
import { dirname, join, relative, resolve, sep } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { crc32, deflateRawSync } from 'node:zlib'

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const DIST = join(ROOT, 'dist')
// inside dist/, which Git, the linter and Tailwind ignore (vite build empties it, so every run starts clean)
const RELEASE = join(DIST, 'wordpress')
const PLUGIN = 'travelx-plovdiv'
const STAGE = join(RELEASE, PLUGIN)
const SITE_ORIGIN = 'https://travelx.bg' // the live pages' canonical origin
const BASE = '/plovdiv/'

const CHECK_ONLY = process.argv.includes('--check')
const problems = []
const fail = (msg) => { console.error(`build-wordpress-package: ${msg}`); process.exit(1) }
const check = (ok, msg) => { if (!ok) problems.push(msg) }
const files = (dir) => readdirSync(dir, { recursive: true, withFileTypes: true })
  .filter((d) => d.isFile()).map((d) => relative(dir, join(d.parentPath, d.name)).split(sep).join('/')).sort()

// ── 1. version and build ─────────────────────────────────────────────
let php = readFileSync(join(ROOT, 'wordpress', `${PLUGIN}.php`), 'utf8')
const version = php.match(/const TXPV_VERSION\s*=\s*'([^']+)'/)?.[1]
if (!version) fail('TXPV_VERSION not found in wordpress/travelx-plovdiv.php')
// a development version (-dev) is never packaged as it is:
// its unfinished Awards code ships only as 2.3.0, after approval
// (--check builds and checks it without packaging)
if (/-dev$/.test(version) && !CHECK_ONLY) fail(`v${version} is a development version: no package is built from it`)
php = php.replace(/(\* Version:\s*)\S+/, `$1${version}`)

const envBase = readFileSync(join(ROOT, '.env.production'), 'utf8').match(/^VITE_BASE_PATH=(.*)$/m)?.[1].trim()
if (envBase !== BASE) fail(`.env.production must set VITE_BASE_PATH=${BASE} (found ${envBase})`)
// the GTM container (2.2.3): .env.production names it (or leaves it empty: tracking off) and
// Google's own host
const envProd = readFileSync(join(ROOT, '.env.production'), 'utf8')
const GTM_ID = envProd.match(/^VITE_GTM_ID=(.*)$/m)?.[1].trim()
if (GTM_ID === undefined || (GTM_ID !== '' && !/^GTM-[A-Z0-9]+$/.test(GTM_ID))) fail(`.env.production must set VITE_GTM_ID to a container ID or to nothing (found ${GTM_ID})`)
if (envProd.match(/^VITE_GTM_ORIGIN=(.*)$/m)?.[1].trim() !== 'https://www.googletagmanager.com') fail('.env.production must set VITE_GTM_ORIGIN=https://www.googletagmanager.com')
console.log(`Tracking: ${GTM_ID ? `ON (${GTM_ID}, after consent)` : 'OFF (no GTM container in this build; no cookie bar)'}`)
// the site's one address (2.2.11): www. and http:// copies of the page send visitors there
if (envProd.match(/^VITE_CANONICAL_ORIGIN=(.*)$/m)?.[1].trim() !== SITE_ORIGIN) fail(`.env.production must set VITE_CANONICAL_ORIGIN=${SITE_ORIGIN}`)

console.log(`Building the site (v${version}, base ${BASE})…`)
const vite = join(ROOT, 'node_modules', 'vite', 'bin', 'vite.js')
if (!existsSync(vite)) fail('Vite is not installed (run npm install first)')
if (spawnSync(process.execPath, [vite, 'build'], { cwd: ROOT, stdio: 'inherit' }).status !== 0) fail('vite build failed')

// ── 2. check the build ───────────────────────────────────────────────
const indexHtml = readFileSync(join(DIST, 'index.html'), 'utf8')
const unexpected = readdirSync(DIST).filter((n) => !['index.html', 'assets', 'static'].includes(n))
if (unexpected.length) fail(`unexpected files in dist/: ${unexpected.join(', ')} (review before shipping)`)
const bundles = files(join(DIST, 'static'))
check(bundles.some((f) => f.endsWith('.js')) && bundles.some((f) => f.endsWith('.css')), 'dist/static has no JS or CSS bundle')
check(indexHtml.includes(`src="${BASE}static/`), `dist/index.html does not load its bundle from ${BASE}static/`)
for (const f of files(join(ROOT, 'public', 'assets'))) {
  const built = join(DIST, 'assets', f)
  check(existsSync(built) && statSync(built).size === statSync(join(ROOT, 'public', 'assets', f)).size, `public/assets/${f} is missing from dist/assets`)
}

// ── 3. the pages ─────────────────────────────────────────────────────
const load = async (file) => (await import(pathToFileURL(join(ROOT, 'src', 'content', file)).href))
const CONTENT = { en: (await load('en.js')).default, bg: (await load('bg.js')).default }
const { TIERS } = await load('tickets.js')
// locale and town name per language, as on the legacy pages
const LANGS = {
  en: { path: '', locale: 'en_GB', locality: 'Plovdiv' },
  bg: { path: 'bg/', locale: 'bg_BG', locality: 'Пловдив' },
}
// the pages: the landing page and (2.3.0) the Awards page, each in both languages
const PAGES = { home: '', awards: 'awards/' }
const url = (lang, kind = 'home') => `${SITE_ORIGIN}${BASE}${LANGS[lang].path}${PAGES[kind]}`
const pageFile = (lang, kind) => `${LANGS[lang].path}${PAGES[kind]}index.html`
const metaOf = (lang, kind) => (kind === 'awards' ? CONTENT[lang].awardsPage.meta : CONTENT[lang].meta)
const attr = (s) => String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
const OG_IMAGE = 'og.jpg' // 1200 × 630, the image the live pages share
const prices = TIERS.map((t) => Number(t.price))

function page(lang, kind = 'home') {
  const c = CONTENT[lang], other = lang === 'en' ? 'bg' : 'en', meta = metaOf(lang, kind)
  // the Event block of the legacy pages, with this site's texts
  const event = {
    '@context': 'https://schema.org', '@type': 'Event', name: 'TravelX Conference 2027',
    // 16.12.2026: the hero title is now a lead (БЪЛГАРИЯ) and a smaller line (titleSub + titleEm)
    description: c.hero.titleSub ? `${c.hero.titleLead} – ${c.hero.titleSub} ${c.hero.titleEm}` : `${c.hero.titleLead} ${c.hero.titleEm}`,
    startDate: c.hero.dateTime, endDate: '2027-01-15',
    eventAttendanceMode: 'https://schema.org/OfflineEventAttendanceMode', eventStatus: 'https://schema.org/EventScheduled',
    location: { '@type': 'Place', name: c.hero.venue, address: { '@type': 'PostalAddress', addressLocality: LANGS[lang].locality, addressCountry: 'BG' } },
    organizer: { '@type': 'Organization', name: 'URBO Studio' },
    offers: { '@type': 'AggregateOffer', priceCurrency: TIERS[0].currency, lowPrice: String(Math.min(...prices)), highPrice: String(Math.max(...prices)), url: `${url(lang)}#tickets` },
  }
  const head = [
    `<meta name="description" content="${attr(meta.description)}" />`,
    `<link rel="canonical" href="${url(lang, kind)}" />`,
    `<link rel="alternate" hreflang="en" href="${url('en', kind)}" />`,
    `<link rel="alternate" hreflang="bg" href="${url('bg', kind)}" />`,
    `<link rel="alternate" hreflang="x-default" href="${url('en', kind)}" />`,
    `<meta property="og:type" content="website" />`,
    `<meta property="og:title" content="${attr(meta.title)}" />`,
    `<meta property="og:description" content="${attr(meta.description)}" />`,
    `<meta property="og:url" content="${url(lang, kind)}" />`,
    `<meta property="og:image" content="${SITE_ORIGIN}${BASE}assets/${OG_IMAGE}" />`,
    `<meta property="og:image:width" content="1200" />`,
    `<meta property="og:image:height" content="630" />`,
    `<meta property="og:locale" content="${LANGS[lang].locale}" />`,
    `<meta property="og:locale:alternate" content="${LANGS[other].locale}" />`,
    `<meta name="twitter:card" content="summary_large_image" />`,
    // the Event block belongs to the landing page only
    ...(kind === 'home' ? [`<script type="application/ld+json">${JSON.stringify(event).replace(/</g, '\\u003c')}</script>`] : []),
  ].join('\n    ')
  const replace = (html, from, to, what) => { if (!html.includes(from)) fail(`dist/index.html: ${what} not found`); return html.replace(from, to) }
  let html = replace(indexHtml, '<html lang="en">', `<html lang="${lang}">`, '<html lang="en">')
  html = html.replace(/<title>[^<]*<\/title>/, `<title>${attr(meta.title)}</title>`)
  html = replace(html, '<meta name="description" content="" />', head, 'the empty description meta')
  return html
}

// ── 4. stage ─────────────────────────────────────────────────────────
if (!STAGE.startsWith(join(ROOT, 'dist', 'wordpress') + sep)) fail('unexpected staging path')
rmSync(STAGE, { recursive: true, force: true }) // only our own staging folder
const SITE = join(STAGE, 'site')
mkdirSync(SITE, { recursive: true })
writeFileSync(join(STAGE, `${PLUGIN}.php`), php)
for (const kind of Object.keys(PAGES)) {
  for (const lang of ['en', 'bg']) {
    const f = join(SITE, pageFile(lang, kind))
    mkdirSync(dirname(f), { recursive: true })
    writeFileSync(f, page(lang, kind))
  }
}
cpSync(join(DIST, 'assets'), join(SITE, 'assets'), { recursive: true })
cpSync(join(DIST, 'static'), join(SITE, 'static'), { recursive: true })
cpSync(join(ROOT, 'wordpress', 'site.htaccess'), join(SITE, '.htaccess'))
cpSync(join(ROOT, 'wordpress', 'static.htaccess'), join(SITE, 'static', '.htaccess'))

// ── 5. check the staged site ─────────────────────────────────────────
const shipped = files(SITE)
const text = shipped.filter((f) => /\.(html|css|js|htaccess)$|^\.htaccess$|\/\.htaccess$/.test(f))
for (const [lang, kind] of [['en', 'home'], ['bg', 'home'], ['en', 'awards'], ['bg', 'awards']]) {
  const f = pageFile(lang, kind), html = readFileSync(join(SITE, f), 'utf8'), meta = metaOf(lang, kind)
  check(html.includes(`<html lang="${lang}">`), `${f}: lang is not ${lang}`)
  check(html.includes(`<title>${attr(meta.title)}</title>`), `${f}: wrong title`)
  check(html.includes(`<meta name="description" content="${attr(meta.description)}" />`), `${f}: wrong description`)
  check((html.match(/rel="canonical"/g) || []).length === 1 && html.includes(`rel="canonical" href="${url(lang, kind)}"`), `${f}: canonical is not ${url(lang, kind)}`)
  check(['en', 'bg', 'x-default'].every((h) => html.includes(`hreflang="${h}" href="${url(h === 'x-default' ? 'en' : h, kind)}"`)), `${f}: hreflang incomplete`)
  check(html.includes(`property="og:url" content="${url(lang, kind)}"`), `${f}: wrong og:url`)
  if (kind === 'home') { try { JSON.parse(html.match(/<script type="application\/ld\+json">([^<]*)<\/script>/)[1]) } catch { problems.push(`${f}: JSON-LD missing or invalid`) } }
  else check(!html.includes('application/ld+json'), `${f}: has the landing page's Event block`)
  // tracking (2.2.3): exactly one GTM loader, for the live container on Google's own host, with the
  // consent defaults before it, and no <noscript> fallback (it would track without consent)
  const loader = html.indexOf('/gtm.js?id='), defaults = html.indexOf("gtag('consent', 'default'")
  check((html.match(/\/gtm\.js\?id=/g) || []).length === 1, `${f}: not exactly one GTM loader`)
  check(html.includes(`var GTM_ID = '${GTM_ID}', GTM_ORIGIN = 'https://www.googletagmanager.com'`), `${f}: the GTM container or host is not ${GTM_ID} on www.googletagmanager.com`)
  check(defaults > 0 && defaults < loader, `${f}: the consent defaults are missing or come after the GTM loader`)
  check(!/ns\.html\?id=|<noscript/.test(html), `${f}: has a <noscript> tracking fallback`)
  // the redirect to the site's one address comes first, before consent and tracking
  const canonical = html.indexOf(`var C = '${SITE_ORIGIN}'`)
  check(canonical > 0 && canonical < defaults, `${f}: the redirect to ${SITE_ORIGIN} is missing or not first`)
}
check(shipped.includes(`assets/${OG_IMAGE}`), `assets/${OG_IMAGE} (the share image) is missing`)
const refs = new Set()
for (const f of text) {
  const body = readFileSync(join(SITE, f), 'utf8')
  // references are looked for in the pages and bundles only (the .htaccess comments name paths too)
  if (/\.(html|css|js)$/.test(f)) for (const m of body.matchAll(/\/plovdiv\/((?:assets|static)\/[^"'()\s?#,]+)/g)) refs.add(m[1])
  check(!/sourceMappingURL/.test(body), `${f}: contains a source map reference`)
  // a dev server address (React Router itself uses a bare "http://localhost" only to parse URLs)
  check(!/localhost:\d|127\.0\.0\.1/.test(body), `${f}: refers to a local server`)
  check(!/script\.google\.com|script\.googleusercontent\.com|\/macros\/s\//.test(body), `${f}: contains an Apps Script URL`)
  // Meta Pixel belongs in the GTM container only, never hard-coded (it would count PageView twice)
  check(!/fbevents\.js|connect\.facebook\.net|fbq\(|1183343674015857/.test(body), `${f}: contains a hard-coded Meta Pixel`)
}
for (const r of refs) check(shipped.includes(r), `referenced file missing: ${BASE}${r}`)
const hidden = shipped.filter((f) => f.split('/').some((p) => p.startsWith('.')))
check(hidden.every((f) => f === '.htaccess' || f === 'static/.htaccess'), `unexpected hidden files: ${hidden.join(', ')}`)
check(!shipped.some((f) => f.endsWith('.map')), 'source maps would ship')
if (problems.length) fail(`the package failed its checks:\n  - ${problems.join('\n  - ')}`)
if (CHECK_ONLY) {
  console.log(`\nChecked, no zip written (--check): ${shipped.length} site files, ${refs.size} /plovdiv/ references, v${version}, staged in ${relative(ROOT, STAGE).split(sep).join('/')}`)
  process.exit(0)
}

// ── 6. zip ───────────────────────────────────────────────────────────
// Entries use "/" and carry Unix modes (0755 folders, 0644 files), like a zip made on Linux.
const now = new Date()
const dosTime = (now.getHours() << 11) | (now.getMinutes() << 5) | (now.getSeconds() >> 1)
const dosDate = ((now.getFullYear() - 1980) << 9) | ((now.getMonth() + 1) << 5) | now.getDate()
const entries = []
const dirs = new Set()
for (const f of files(STAGE)) {
  const parts = f.split('/')
  for (let i = 1; i < parts.length; i++) dirs.add(parts.slice(0, i).join('/') + '/')
}
for (const d of [...dirs].sort()) entries.push({ name: `${PLUGIN}/${d}`, data: Buffer.alloc(0), dir: true })
for (const f of files(STAGE)) entries.push({ name: `${PLUGIN}/${f}`, data: readFileSync(join(STAGE, f)), dir: false })
entries.unshift({ name: `${PLUGIN}/`, data: Buffer.alloc(0), dir: true })

const chunks = [], central = []
let offset = 0
for (const e of entries) {
  const name = Buffer.from(e.name, 'utf8')
  const packed = e.dir ? e.data : deflateRawSync(e.data, { level: 9 })
  const method = e.dir ? 0 : 8, crc = crc32(e.data)
  const local = Buffer.alloc(30)
  local.writeUInt32LE(0x04034b50, 0); local.writeUInt16LE(20, 4); local.writeUInt16LE(0x0800, 6); local.writeUInt16LE(method, 8)
  local.writeUInt16LE(dosTime, 10); local.writeUInt16LE(dosDate, 12); local.writeUInt32LE(crc, 14)
  local.writeUInt32LE(packed.length, 18); local.writeUInt32LE(e.data.length, 22); local.writeUInt16LE(name.length, 26); local.writeUInt16LE(0, 28)
  chunks.push(local, name, packed)
  const cd = Buffer.alloc(46)
  cd.writeUInt32LE(0x02014b50, 0); cd.writeUInt16LE((3 << 8) | 20, 4); cd.writeUInt16LE(20, 6); cd.writeUInt16LE(0x0800, 8); cd.writeUInt16LE(method, 10)
  cd.writeUInt16LE(dosTime, 12); cd.writeUInt16LE(dosDate, 14); cd.writeUInt32LE(crc, 16); cd.writeUInt32LE(packed.length, 20); cd.writeUInt32LE(e.data.length, 24)
  cd.writeUInt16LE(name.length, 28); cd.writeUInt16LE(0, 30); cd.writeUInt16LE(0, 32); cd.writeUInt16LE(0, 34); cd.writeUInt16LE(0, 36)
  cd.writeUInt32LE((((e.dir ? 0o40755 : 0o100644) << 16) | (e.dir ? 0x10 : 0)) >>> 0, 38); cd.writeUInt32LE(offset, 42)
  central.push(cd, name)
  offset += local.length + name.length + packed.length
}
const cdBuf = Buffer.concat(central)
const end = Buffer.alloc(22)
end.writeUInt32LE(0x06054b50, 0); end.writeUInt16LE(entries.length, 8); end.writeUInt16LE(entries.length, 10)
end.writeUInt32LE(cdBuf.length, 12); end.writeUInt32LE(offset, 16)
const zipPath = join(RELEASE, `${PLUGIN}-${version}.zip`)
writeFileSync(zipPath, Buffer.concat([...chunks, cdBuf, end]))

console.log(`\n${relative(ROOT, zipPath).split(sep).join('/')}  ${(statSync(zipPath).size / 1024).toFixed(0)} KB  ` +
  `(${shipped.length} site files, ${refs.size} /plovdiv/ references checked, v${version})`)
