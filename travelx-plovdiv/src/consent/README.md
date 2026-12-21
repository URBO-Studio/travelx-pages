# Cookie consent, Google Tag Manager and Meta Pixel (2.2.3)

**Status: switched ON from plugin 2.2.4** (`VITE_GTM_ID=GTM-TSB3V9KM` in `.env.production`): the
cookie bar and the footer's "Cookie settings" show, and GTM loads only after the visitor allows
analytics or marketing. In 2.2.3 it was off (`VITE_GTM_ID=` empty: no GTM, no bar, no footer link);
2.2.3 stays the rollback without tracking.

Scope: https://travelx.bg/plovdiv/ and /plovdiv/bg/ (the root redirects there). Not the ticket site
(travelx.urboapp.com, URBO's platform), /sliven/ or the payment pages.

## How the page works

- `index.html`, first thing in `<head>` (both language pages come from it):
  1. Google Consent Mode v2 defaults, every non-essential purpose **denied**.
  2. The City proposals test key (`?city-test=…`) is taken out of the address before any tag could
     read it, and kept for the tab (`window.__txpvCityTest`, used by `CityProposal.jsx`).
  3. **Basic consent mode:** GTM (`GTM-TSB3V9KM`) is loaded only after the visitor allows analytics
     or marketing, and only once the page is actually shown (never while it is prerendered on hover).
     Without a choice, or after "Reject all", nothing is requested from Google or Meta.
  4. No noscript fallback (it would track without consent). No Meta Pixel in the page: it lives in
     the GTM container only, so PageView is never counted twice.
- `src/components/layout/CookieConsent.jsx`: the banner (Accept all, Reject all, Settings) and the
  settings panel (strictly necessary always on; analytics and marketing off by default). The footer
  link "Cookie settings" reopens it. The choice is kept in `localStorage` (`txpv-consent`, with a
  version number and the time), shared by both language pages.
- Withdrawing a purpose that was allowed: the page sets the consent signals to denied, removes the
  Google and Meta cookies on this site (`_ga*`, `_gid`, `_gat*`, `_gcl*`, `_fbp`, `_fbc`) and reloads,
  so the container is no longer loaded.
- What the page tells GTM, in this order: `consent default` (all denied), `consent update` (the
  visitor's choice), the event **`txpv_consent_update`** with `txpv_analytics` and `txpv_marketing`
  (`granted` / `denied`), then `gtm.js`. When a visitor allows more later in the same page view, a
  new `consent update` and `txpv_consent_update` follow (GTM is not loaded twice).
- Build settings: `.env.production` (`VITE_GTM_ID`, `VITE_GTM_ORIGIN`). An empty `VITE_GTM_ID`
  builds the page without GTM. `scripts/build-wordpress-package.mjs` refuses a package without exactly
  one GTM loader per page, with the defaults after it, a noscript fallback, or a hard-coded Pixel.

## GTM container GTM-TSB3V9KM: configuration for the marketing team

Do these in a workspace and test in Preview before publishing. Nothing here was changed in the live
container.

1. **Container settings:** turn on *Enable consent overview*.
2. **Variables** (Data Layer Variable, version 2):
   - `DLV – txpv_analytics` → name `txpv_analytics`
   - `DLV – txpv_marketing` → name `txpv_marketing`
3. **Triggers** (Custom Event, event name `txpv_consent_update`):
   - `Consent – analytics granted`: fires on *Some Custom Events*, `DLV – txpv_analytics` equals `granted`
   - `Consent – marketing granted`: fires on *Some Custom Events*, `DLV – txpv_marketing` equals `granted`
4. **Google Analytics 4** (Google tag with your GA4 measurement ID, `G-…`):
   - Trigger: `Consent – analytics granted` only. **Not** *All Pages* or *Initialization – All Pages*
     (with Basic mode the container loads after the choice; those triggers would add a second page view).
   - Advanced settings → Tag firing options: **Once per page**.
   - Consent settings → *Require additional consent for tag to fire*: `analytics_storage`.
   - In GA4, enhanced measurement: *Page changes based on browser history events* can be off (the page
     never changes its address); *Form interactions* sends only form IDs, never field values.
5. **Meta Pixel** (Pixel ID **1183343674015857**), only here and nowhere else:
   - A Meta Pixel tag from the Community Template Gallery, or a Custom HTML tag with Meta's base code
     and `fbq('track', 'PageView')`.
   - Trigger: `Consent – marketing granted` only. Tag firing options: **Once per page**.
   - Consent settings → *Require additional consent*: `ad_storage` and `ad_user_data`.
   - So analytics-only consent never fires the Pixel or any advertising tag.
6. **Other tags:** every advertising tag (Google Ads, remarketing, other pixels) uses
   `Consent – marketing granted` and requires `ad_storage`; every analytics tag uses
   `Consent – analytics granted` and requires `analytics_storage`.
7. **Meta Events Manager**, for this Pixel: turn **off** *Automatic advanced matching* (it reads email
   and phone fields in forms) and *Track events automatically without code*.
8. **Never** add tags that read form fields (Custom HTML reading inputs, DOM-scraping variables) or
   session recording (Hotjar, Clarity) to this container: the page has nomination and city-proposal
   forms with names, email addresses and phone numbers.
9. **Test** with Tag Assistant (Preview) on the live page only after approval: before a choice nothing
   loads; "Reject all" → nothing; analytics only → GA4 page view, no Pixel; Accept all → one GA4 page
   view and one Pixel PageView; footer "Cookie settings" → withdraw → reload, nothing.

## Switching tracking on (a new plugin version, after all of these)

1. The marketing team has configured the container as above, in a workspace, **not yet published**,
   and someone has reviewed it (every tag has a consent trigger and a consent check; no form or session
   recording tags; Meta's automatic advanced matching and automatic events are off).
2. The responsible person has confirmed the data controller and a cookie / privacy policy that covers
   travelx.bg, Google Analytics and Meta; the banner link (`LEGAL_URLS[1]` in
   `src/content/contacts.js`) points to it; the banner and panel texts are approved.
3. In `.env.production`: `VITE_GTM_ID=GTM-TSB3V9KM` (keep `VITE_GTM_ORIGIN=https://www.googletagmanager.com`).
4. Bump `TXPV_VERSION` and run `node scripts/build-wordpress-package.mjs`. The build prints
   `Tracking: ON (GTM-TSB3V9KM, after consent)` and refuses a page without exactly one loader, with the
   consent defaults after it, with a noscript fallback or with a hard-coded Pixel.
5. Upload the zip (Replace current with uploaded). Then in a private window: the cookie bar appears;
   before a choice the browser's network panel shows no request to googletagmanager.com, google-analytics
   or facebook; "Reject all" → still none.
6. Marketing tests with Tag Assistant (GTM Preview) on https://travelx.bg/plovdiv/ and /plovdiv/bg/, then
   publishes the container.
7. To switch off again: `VITE_GTM_ID=` and a new version (visitors' stored choices are then ignored).

## Local testing (no requests to Google or Meta)

`backend/dev/mock-gtm-server.mjs` (port 4302) stands in for www.googletagmanager.com and behaves like
the container configured above; `.env.development.local` points the dev site at it. It logs every
request (`GET /log`). `backend/test/consent.test.mjs` runs the head script against a fake page.

## Open decisions (not for the code)

- The banner and settings texts in `src/content/bg.js` / `en.js` (`cookies`) are **drafts**.
- The data controller of travelx.bg is not named anywhere; the banner links the cookie policy the
  footer already links (urboapp.com). Whether that policy covers this site, and its contents, is for
  the responsible person.
- How long a choice is kept before asking again (now: until the visitor changes it, or the text's
  version number changes).
