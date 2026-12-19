// Local stand-in for www.googletagmanager.com, for testing the consent banner and the GTM loader
// without sending anything to Google or Meta (see src/consent/README.md). The dev site uses it when
// .env.development.local holds
//   VITE_GTM_ID=GTM-TSB3V9KM
//   VITE_GTM_ORIGIN=http://localhost:4302
//
//   node backend/dev/mock-gtm-server.mjs          (port 4302)
//
// GET /gtm.js?id=…  a script that behaves like the container configured as in the README:
//   - reads Google's consent state from the dataLayer (default, then every update)
//   - GA4 page_view: on the event txpv_consent_update with analytics_storage granted, once a page
//   - Meta PageView: on txpv_consent_update with ad_storage and ad_user_data granted, once a page
//   - GA4 enhanced measurement "form_submit": only the form's id and name, as GA4 does
//   Each "hit" is a GET to this server (/g/collect or /tr) carrying what the real tag would read
//   from the page: the address, the referrer, the title. It also sets a first-party cookie (_ga /
//   _fbp) like the real tags, so withdrawing consent can be seen to remove them.
// GET /log    every request received so far (method, path, query), newest last
// GET /reset  empties the log
import { createServer } from 'node:http'

const PORT = Number(process.env.PORT || 4302)
const PIXEL = '1183343674015857'
const log = []

const containerJs = (origin) => `
;(function () {
  var O = ${JSON.stringify(origin)}, dl = window.dataLayer = window.dataLayer || []
  var consent = {}, fired = {}
  function hit(path, params) {
    var q = Object.keys(params).map(function (k) { return k + '=' + encodeURIComponent(params[k]) }).join('&')
    new Image().src = O + path + '?' + q
  }
  function page() { return { dl: location.href, dr: document.referrer, dt: document.title } }
  function handle(item) {
    if (item && item[0] === 'consent' && item[2]) { for (var k in item[2]) consent[k] = item[2][k]; return }
    if (!item || item.event !== 'txpv_consent_update') return
    if (consent.analytics_storage === 'granted' && !fired.ga) {
      fired.ga = true
      document.cookie = '_ga=GA1.1.mock; path=/'
      var p = page(); p.v = 2; p.tid = 'G-MOCK'; p.en = 'page_view'; hit('/g/collect', p)
    }
    if (consent.ad_storage === 'granted' && consent.ad_user_data === 'granted' && !fired.meta) {
      fired.meta = true
      document.cookie = '_fbp=fb.1.mock; path=/'
      var m = page(); m.id = ${JSON.stringify(PIXEL)}; m.ev = 'PageView'; hit('/tr', m)
    }
  }
  for (var i = 0; i < dl.length; i++) handle(dl[i])
  var push = dl.push
  dl.push = function () { var r = push.apply(dl, arguments); for (var j = 0; j < arguments.length; j++) handle(arguments[j]); return r }
  document.addEventListener('submit', function (e) {
    if (consent.analytics_storage !== 'granted') return
    var f = e.target, p = page(); p.v = 2; p.tid = 'G-MOCK'; p.en = 'form_submit'; p['ep.form_id'] = f.id || ''; p['ep.form_name'] = f.getAttribute('name') || ''
    hit('/g/collect', p)
  }, true)
})()
`

createServer((req, res) => {
  const url = new URL(req.url, `http://localhost:${PORT}`)
  if (url.pathname === '/log') { res.writeHead(200, { 'Content-Type': 'application/json', 'Access-Control-Allow-Origin': '*', 'Cache-Control': 'no-store' }); return res.end(JSON.stringify(log)) }
  if (url.pathname === '/reset') { log.length = 0; res.writeHead(200, { 'Access-Control-Allow-Origin': '*' }); return res.end('ok') }
  log.push({ at: new Date().toISOString(), method: req.method, path: url.pathname, query: Object.fromEntries(url.searchParams), referer: req.headers.referer || '' })
  if (url.pathname === '/gtm.js') {
    res.writeHead(200, { 'Content-Type': 'text/javascript', 'Cache-Control': 'no-store' })
    return res.end(containerJs(`http://localhost:${PORT}`))
  }
  // a 1×1 GIF for the hits
  res.writeHead(200, { 'Content-Type': 'image/gif', 'Cache-Control': 'no-store' })
  res.end(Buffer.from('R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==', 'base64'))
}).listen(PORT, () => console.log(`mock GTM on http://localhost:${PORT}`))
