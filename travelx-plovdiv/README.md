# TravelX Conference 2027 — Plovdiv

The site at https://travelx.bg/plovdiv/ (English) and https://travelx.bg/plovdiv/bg/ (Bulgarian),
with the TravelX Awards page at `/plovdiv/awards/`. It is published by the WordPress plugin
"TravelX Plovdiv" (prefix `txpv_`), from version 2.x a React app.

| Part | What it is | Where |
|---|---|---|
| Frontend | React 19, Vite 8, Tailwind CSS 4, React Router | `src/`, `public/`, `index.html` |
| Build | Builds the site and packages it with the plugin as the WordPress ZIP | `scripts/build-wordpress-package.mjs` |
| Server rules | `.htaccess` files the plugin writes into the published folders | `wordpress/*.htaccess` |
| Tests | Node tests for the page head: canonical address, cookie consent and Google Tag Manager | `backend/test/` |
| Local mock | A local stand-in for Google Tag Manager | `backend/dev/mock-gtm-server.mjs` |
| Design notes | Design decisions and their values | `DESIGN-CHANGES.md` |

**Not in this repository yet:** the WordPress plugin (`wordpress/travelx-plovdiv.php`), the Google Apps Script, their tests and local mocks, and the backend and deployment docs. They will be added in a later pull request. Until then the plugin ZIP cannot be built from this repository; the frontend builds and runs on its own.

## Requirements

Node.js 22 or later and npm.

## Local development

    npm install
    npm run dev                         # http://localhost:5173/ (EN) and /bg/ (BG)

- `.env` sets the base path `/` for local development.
- `.env.production` sets `/plovdiv/`, the public route paths and the public Google Tag Manager ID for the release build.
- Neither holds a secret.
- Locally the nomination and Awards forms have no server: they show "temporarily unavailable" and send nothing.

Where things are:

- `src/content/en.js`, `src/content/bg.js`: all page text, in the same shape in both languages.
- `src/components/`: layout, sections and shared UI.
- `src/pages/AwardsPage.jsx`, `src/components/awards/`, `src/lib/awardsApi.js`: the Awards page.
- `src/consent/README.md`: the cookie banner and Google Tag Manager. GTM loads only after consent.
- `public/assets/`: images and fonts, copied as they are.
- `_unused-assets/`: earlier artwork, kept for reference and not shipped.

## Tests

    npm run lint
    node --test backend/test/*.test.mjs
    npm run build

## Versioning and releases

- The version is the plugin's `TXPV_VERSION`. Every release bumps it; a released version is never rebuilt or reused.
- Released ZIPs are attached to the GitHub release of their tag (`plovdiv-X.Y.Z`), like the other TravelX pages.

## Deploying to WordPress (manual only)

Nothing deploys automatically. This repository has no CI deployment, and must never get one. The ZIP is uploaded in WordPress by the WordPress administrator: Plugins → Add New → Upload Plugin → **Replace current with uploaded**. Never deactivate or delete the plugin.

## Secrets and personal data

Never commit credentials, secrets, `wp-config.php`, backups (`*.txpvbak`), spreadsheet or database exports, or anyone's email address or name from the site's forms. `.gitignore` blocks the usual file types, but it is not a check: read `git diff --cached` before every commit.

## Working on the repository

- **`main`** holds released, stable source only.
- **Changes:** a feature branch from `main` (for example `feature/plovdiv-…` or `fix/…`), then a pull request into `main`, reviewed before merging.
- **A pull request** says what changed, how it was tested, and whether it needs a new version and ZIP.
- **Commit messages:** English and factual.
