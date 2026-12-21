// Downloads the original TravelX Plovdiv assets into public/assets/.
// Usage: node scripts/download-assets.mjs
// The list was taken from the live page (img/src, srcset, CSS url()) on 21.10.2026.
import { mkdir, writeFile } from 'node:fs/promises'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const SOURCE = 'https://travelx.bg/plovdiv/assets/'
const OUT = join(dirname(fileURLToPath(import.meta.url)), '..', 'public', 'assets')

const FILES = [
  'award-alternative-360.avif', 'award-alternative-640.avif', 'award-alternative.jpg',
  'award-culinary-360.avif', 'award-culinary-640.avif', 'award-culinary.jpg',
  'award-destination-360.avif', 'award-destination-640.avif', 'award-destination.jpg',
  'award-event-360.avif', 'award-event-640.avif', 'award-event.jpg',
  'award-heritage-360.avif', 'award-heritage-640.avif', 'award-heritage.jpg',
  'award-municipality-360.avif', 'award-municipality-640.avif', 'award-municipality.jpg',
  'award-spa-360.avif', 'award-spa-640.avif', 'award-spa.jpg',
  'award-sports-360.avif', 'award-sports-640.avif', 'award-sports.jpg',
  'award-wine-360.avif', 'award-wine-640.avif', 'award-wine.jpg',
  'fonts/asap-latin-ext.woff2', 'fonts/asap-latin.woff2', 'fonts/roboto-cyrillic.woff2',
  'hero-1600.avif', 'hero-1600.jpg', 'hero-960.avif',
  'logo-travelx.webp',
  'org-digital4.webp', 'org-plovdiv-crest.webp', 'org-urbo-studio.webp', 'org-visit-plovdiv.webp',
  'partner-urbo-city.svg',
  'press-economic.svg', 'press-fakti.svg', 'press-flagman.webp', 'press-focus.webp', 'press-lider.svg',
  'press-moreto.webp', 'press-sofia24.webp', 'press-travelnews.webp', 'press-travelradar.webp',
  'promo-plovdiv-1400.avif', 'promo-plovdiv-800.avif', 'promo-plovdiv.jpg',
  'topic-ai-480.avif', 'topic-ai-960.avif', 'topic-ai.jpg',
  'topic-buy-bulgaria-480.avif', 'topic-buy-bulgaria-529.avif', 'topic-buy-bulgaria.jpg',
  'topic-common-voice-480.avif', 'topic-common-voice-528.avif', 'topic-common-voice.jpg',
  'topic-data-480.avif', 'topic-data-960.avif', 'topic-data.jpg',
  'topic-events-444.avif', 'topic-events.jpg',
  'topic-flavours-480.avif', 'topic-flavours-960.avif', 'topic-flavours.jpg',
  'topic-getting-here-446.avif', 'topic-getting-here.jpg',
  'topic-place-to-stay-480.avif', 'topic-place-to-stay-960.avif', 'topic-place-to-stay.jpg',
  'topic-sun-ski-480.avif', 'topic-sun-ski-960.avif', 'topic-sun-ski.jpg',
  'topic-traveller-480.avif', 'topic-traveller-960.avif', 'topic-traveller.jpg',
]

let total = 0
const failed = []
for (const file of FILES) {
  const res = await fetch(SOURCE + file)
  if (!res.ok) { failed.push(`${file} (${res.status})`); continue }
  const buf = Buffer.from(await res.arrayBuffer())
  await mkdir(dirname(join(OUT, file)), { recursive: true })
  await writeFile(join(OUT, file), buf)
  total += buf.length
}
console.log(`Saved ${FILES.length - failed.length}/${FILES.length} files, ${(total / 1024).toFixed(0)} KB`)
if (failed.length) { console.log('Failed:\n  ' + failed.join('\n  ')); process.exitCode = 1 }
