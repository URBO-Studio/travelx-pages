# Design changes

Changes made on the `design-refinement` branch after the reconstruction of the
original site (baseline commit on `main`). Each entry records the original
values, so it can be reverted on its own.

## 1. Dark colour refinement

Design tokens in `src/index.css` (`@theme`):

| Token | Original | New |
|---|---|---|
| `--color-bg` (page background) | `#2a2a2a` | `#202020` |
| `--color-bg-raised` (cards, program panel) | `#323232` | `#2b2b2b` |
| `--color-bg-sunk` (mobile menu) | `#222222` | `#171717` |
| `--color-text` (primary text) | `#ffffff` | `#f5f5f5` |

Hard-coded copies of the page background, now following the token:

| Where | Original | New |
|---|---|---|
| `src/components/layout/Header.jsx`, sticky bar | `bg-[rgba(42,42,42,.9)]` | `bg-bg/90` (the page background at 90%) |
| `index.html`, `<meta name="theme-color">` | `#2a2a2a` | `#202020` |

Unchanged on purpose: brand gold `#ecb73c` and its shades, the black `#0d0d0d`
of the hero and the promo panel, the cream `#f4f1ea` of the promo, the
translucent-white tokens (`--color-text-soft`, `--color-text-faint`,
`--color-hair`, `--color-hair-strong`), image scrims and overlays, the speaker
card gradient, the grey carousel buttons with white arrows, the white
masterclass arrow disc, and the favicon.

## 2. Dashes used as punctuation

Em dashes (—) used as punctuation, rewritten in `src/content/en.js`,
`src/content/bg.js` and `index.html`:

| Text | Original | New |
|---|---|---|
| Page title, EN | TravelX Conference 2027 — Plovdiv, 13–15 January | TravelX Conference 2027: Plovdiv, 13–15 January |
| Page title, BG | TravelX Conference 2027 — Пловдив, 13–15 януари | TravelX Conference 2027: Пловдив, 13–15 януари |
| Footer credits, EN | … Web Design & Creative — URBO Studio. … | … Web Design & Creative: URBO Studio. … |
| Footer credits, BG | … Уеб дизайн и криейтив — URBO Studio. … | … Уеб дизайн и криейтив: URBO Studio. … |
| Search description, EN | … TravelX Conference 2027 — 13–15 January 2027, International Fair Plovdiv. … | … TravelX Conference 2027: 13–15 January 2027, International Fair Plovdiv. … |
| Search description, BG | … TravelX Conference 2027 — 13–15 януари 2027, Международен панаир Пловдив. … | … TravelX Conference 2027: 13–15 януари 2027, Международен панаир Пловдив. … |
| Logo label (screen readers), EN | TravelX — all events | TravelX: all events |
| Logo label (screen readers), BG | TravelX — всички събития | TravelX: всички събития |
| Masterclass labels (screen readers), EN ×4 | Masterclass, 10:00 to 11:00 — coming soon | Masterclass, 10:00 to 11:00, coming soon |
| Masterclass labels (screen readers), BG ×4 | Мастърклас, 10:00 – 11:00 — очаквайте скоро | Мастърклас, 10:00 – 11:00, очаквайте скоро |

Kept: en dashes in date ranges (13–15) and time ranges (09:00 – 10:00), and
the nomination email subjects, which are part of the mailto URLs.

## 3. Hero overlay and readability

Only the `hero-scrim` utility in `src/index.css` (the `::after` overlay on the
hero photo, used only by `Hero.jsx`). Photo, text, sizes and layout unchanged.

Original (one rule for all widths; the side fade was drawn on top):

```css
background:
  linear-gradient(95deg,rgba(0,0,0,.72) 0%,rgba(0,0,0,.5) 34%,rgba(0,0,0,.08) 62%,transparent 80%),
  linear-gradient(180deg,rgba(0,0,0,.25) 0%,transparent 22%,transparent 70%,rgba(0,0,0,.45) 100%);
```

New:

- Layer order swapped, so the vertical blend is drawn on top.
- Side fade with more, eased stops: `.74 → .66 → .54 → .36 → .18 → .06 → transparent` at `0/16/32/46/60/72/84%`.
- Bottom now fades into the page background (`var(--color-bg)`: 30% at 76%,
  72% at 91%, solid at 100%) instead of darkening to 45% black.
- New rule at `max-width:600px`: the side fade reaches across the whole width
  (`.6 → .46 → .3 → .18`) and the top is slightly darker
  (`.2 → .1 → transparent` at `0/40/58%`), because the headline spans the full
  width there.

Measured on the photo behind the text (worst 5% of pixels, WCAG contrast):

| | 1440 EN / BG | 900 EN / BG | 375 EN / BG |
|---|---|---|---|
| Headline, before → after | 10.89 → 11.45 / 10.56 → 11.14 | 6.41 → 7.06 / 5.51 → 6.13 | 1.71 → 3.48 / 1.79 → 3.58 |
| Bottom edge vs page background, before → after | step 25 → 0 | step 23 → 0 | step 21 → 0 |
| Overall hero brightness | −6% | −7% | −37% |

## 4. Hero typography

Only `src/components/sections/Hero.jsx` (class names on the heading and the
date/venue line). Font family, sizes, line height, text, colours, buttons and
layout unchanged.

Original values (computed at 1440px):

| Element | Property | Original |
|---|---|---|
| Heading `h1` | `letter-spacing` | `.005em` (0.38px), class `tracking-[.005em]` |
| Heading `h1` | `text-wrap` | `wrap` (no class) |
| Heading `h1` | `font-weight` / gold `em` | `400` / `600` (unchanged) |
| Heading `h1` | `font-size` / `line-height` | `76px` / `1.08` (unchanged) |
| Date/venue `p` | `font-weight` | `600`, class `font-semibold` |
| Date/venue `p` | `letter-spacing` | `normal` (no class) |
| Date/venue icons | `color` | primary text `#f5f5f5` (inherited) |

Original heading lines: EN `BULGARIA: / EUROPE’S NEXT / TOURISM / SUCCESS STORY?`,
BG `БЪЛГАРИЯ: / СЛЕДВАЩИЯТ / ТУРИСТИЧЕСКИ / УСПЕХ НА / ЕВРОПА?`.

New values:

| Element | Property | New |
|---|---|---|
| Heading `h1` | `letter-spacing` | `-.005em` (−0.38px), class `tracking-[-.005em]` |
| Heading `h1` | `text-wrap` | `balance`, class `text-balance` |
| Date/venue `p` | `font-weight` | `500`, class `font-medium` |
| Date/venue `p` | `letter-spacing` | `.01em`, class `tracking-[.01em]` |
| Date/venue icons | `color` | brand gold `#ecb73c`, class `[&_svg]:text-gold-500` |

## 5. Hero CTA hover and focus

Only the two hero buttons. `src/components/ui/Button.jsx` gets two new
variants, `hero-gold` and `hero-line`, and `src/components/sections/Hero.jsx`
uses them instead of `gold` and `line`. Every other button keeps the original
variants and transition. To revert, switch `Hero.jsx` back to
`variant="gold"` (the default) and `variant="line"`.

Original hover (shared with all buttons):

| | Gold "Get your ticket" | Outline "Learn more" |
|---|---|---|
| Background | `#ecb73c` → `#f3d27f` (gold-300) | `rgba(0,0,0,.18)` → `rgba(236,183,60,.12)` |
| Text | unchanged | gold-300 → primary text |
| Border | unchanged | unchanged |
| Movement | lifts 2px (`translate: 0 -2px`) | lifts 2px |
| Shadow | gold glow `0 10px 28px rgba(236,183,60,.22)` | none |
| Transition | translate, box-shadow .25s; colours .2s; `cubic-bezier(.22,.61,.36,1)` | same |
| Keyboard focus | site-wide 2px gold outline, 3px offset | same |
| Reduced motion | not handled | not handled |

New hover:

| | Gold "Get your ticket" | Outline "Learn more" |
|---|---|---|
| Background | `#ecb73c` → `color-mix(in srgb, #ecb73c 86%, white)` (about `#efc157`) | `rgba(0,0,0,.18)` → `rgba(236,183,60,.1)` |
| Text | unchanged | gold-300 → primary text |
| Border | unchanged | gold → gold-300 |
| Movement | none | none |
| Shadow | none | none |
| Transition | background-color, color, border-color, `200ms ease-out` | same |
| Keyboard focus | same gold outline, plus the hover colours | same |
| Reduced motion | transition off (`transition-property: none`) | same |

## 6. Speaker card edge and hover

Only the card `li` in `src/components/sections/Speakers.jsx`. Card background,
placeholder, image overlay, text, size, grid and carousel unchanged.

Original values:

| Part | Original |
|---|---|
| Edge at rest | none (`box-shadow: none`) |
| Hover | `box-shadow: inset 0 0 0 1px rgba(236,183,60,.55)` on the card itself, so the bottom of the ring sits under the `::after` overlay and fades out |
| Transition | `box-shadow .3s cubic-bezier(.22,.61,.36,1)` |
| Reduced motion | not handled |
| Classes | `transition-shadow duration-300 ease-brand hover:shadow-[inset_0_0_0_1px_rgba(236,183,60,.55)]` |

New values (drawn on a `::before` layer above the image overlay, so the edge
is not hidden along the dark bottom; it adds no size or layout):

| Part | New |
|---|---|
| Edge at rest | `box-shadow: inset 0 0 0 1px var(--color-hair)` (white at 10%) |
| Hover | `box-shadow: inset 0 0 0 1px rgba(236,183,60,.45)`, visible all the way round |
| Transition | `box-shadow 200ms ease-out` |
| Reduced motion | transition off (`transition-property: none`) |
| Hover devices only | Tailwind's `hover:` applies only under `@media (hover: hover)` |

Edge contrast against the page (1440px): top 1.46 → 1.99, sides 1.24 → 1.65,
bottom unchanged (the dark bottom of the card already separates it).

## 7. Topic tile hover

Only the tiles in `src/components/sections/Topics.jsx`. Images, cropping,
sizes, rows and the mobile strip unchanged.

No overlay was added: the topic titles are part of the artwork (the alt text
carries them), so a darkening layer would darken each title together with
its background and lower its contrast instead of raising it.

Original values:

| Part | Original |
|---|---|
| Overlay | none |
| Hover | the photo zooms: `scale: 1.035` on the `img` (via `group-hover` on the `figure`), which also shifts the visible crop |
| Transition | `scale .8s cubic-bezier(.16,1,.3,1)` |
| Reduced motion | not handled; the zoom still runs |
| Classes on the `img` | `transition-[scale] duration-800 ease-brand-out group-hover:scale-[1.035]` |
| Classes on the `figure` | `group` (used only for that zoom) |

New values:

| Part | New |
|---|---|
| Overlay | none (unchanged, see above) |
| Hover | no zoom; a 1px edge on a `::after` layer of the `figure`: `box-shadow: inset 0 0 0 1px rgba(236,183,60,0)` → `rgba(236,183,60,.45)`, the same ring as the speaker cards |
| Transition | `box-shadow 200ms ease-out` |
| Reduced motion | transition off |
| Hover devices only | Tailwind's `hover:` applies only under `@media (hover: hover)` |
| `img` classes | `h-full w-full object-cover` (zoom classes removed) |
| `figure` | `group` removed; `after:` classes added |

Removing the zoom also keeps each baked-in title fully inside the tile on
hover (the zoom cropped titles that sit near an edge).

## 8. Program: active day and time labels

Only `src/components/sections/Program.jsx` (the day tab buttons and the time
label of each schedule row). Content, sizes, layout, timeline and keyboard
behaviour unchanged.

Original values:

| Part | Property | Original |
|---|---|---|
| Active tab | `background-color` | `rgba(255,255,255,.07)`, class `bg-[rgba(255,255,255,.07)]` |
| Active tab | `box-shadow` | none |
| Inactive tab, hover | `background-color` | unchanged (transparent) |
| Tabs | `transition` | `color .2s, background-color .25s`, `cubic-bezier(.22,.61,.36,1)`; class `transition-[color,background-color] duration-[.2s,.25s] ease-brand` |
| Tabs | reduced motion | not handled (colour fade and the underline scale still animate) |
| Time label | `font-weight` | `500`, class `font-medium` |

New values:

| Part | Property | New |
|---|---|---|
| Active tab | `background-color` | `rgba(255,255,255,.1)` |
| Active tab | `box-shadow` | `inset 0 0 0 1px var(--color-hair-strong)` (white at 20%) |
| Inactive tab, hover | `background-color` | `rgba(255,255,255,.04)` |
| Tabs | `transition` | `color .2s, background-color .25s, box-shadow .25s`, same easing |
| Tabs | reduced motion | tab transition and underline transition off |
| Time label | `font-weight` | `600`, class `font-semibold` |

Unchanged on purpose: the title (400) and description styles, the gold
"Panel" labels, the break rows, the timeline and dots, the row spacing (no
separators added: the timeline dots already mark each row), and the keyboard
behaviour. Measured: every row height on all three days, both languages, at
1440/900/375px is identical; the widest time label at 600 is 106px inside its
140px column.

## 9. Award card edge and selected-card hover

Only the card link in `src/components/sections/AwardsCarousel.jsx` (its
`::after` ring). Artwork, sizes, spacing, the selected card's scale and drop
shadow, the dimming of the other cards, and all carousel behaviour unchanged.

Original values:

| Part | Original |
|---|---|
| Edge at rest (`::after`) | `box-shadow: inset 0 0 0 0 #ecb73c` (no visible edge) |
| Selected card, hover | `box-shadow: inset 0 0 0 2px #ecb73c` (solid 2px gold) |
| Ring transition | `box-shadow .3s cubic-bezier(.22,.61,.36,1)` |
| Ring, reduced motion | not handled |
| Classes | `after:shadow-[inset_0_0_0_0_var(--color-gold-500)] after:transition-shadow after:duration-300 after:ease-brand`, selected: `hover:after:shadow-[inset_0_0_0_2px_var(--color-gold-500)]` |
| Other cards, hover | `brightness(.62)` → `brightness(.8)` (kept) |

New values:

| Part | New |
|---|---|
| Edge at rest (`::after`, every card) | `box-shadow: inset 0 0 0 1px var(--color-hair)` (white at 10%) |
| Selected card, hover | `box-shadow: inset 0 0 0 1px rgba(236,183,60,.75)`: thinner than before, and brighter than the speaker and topic rings (`.45`), so the awards keep their more golden character |
| Ring transition | `box-shadow 220ms ease-out` |
| Ring, reduced motion | transition off |
| `::after` | `pointer-events: none` added |
| Hover devices only | Tailwind's `hover:` applies only under `@media (hover: hover)` |

Measured: x, width and height of all nine cards, the strip position, carousel
results (next, previous, dot, arrow key), swipe and links are identical in
both languages at 1440/900/375px.

## 10. Premium ticket card

Only the ticket `article` in `src/components/sections/Tickets.jsx`. Prices,
names, texts, features, buttons, links, sizes and layout unchanged; the
Standard card's look unchanged.

Original values:

| Part | Standard | Premium |
|---|---|---|
| `background` | `#2b2b2b` (card token), no image | `#2b2b2b`, no image |
| `border-color` | white 10%, hover 20% | `#ecb73c`, hover `#f3d27f` |
| Hover | `translate: 0 -3px` | same |
| `transition` | `border-color .25s cubic-bezier(.22,.61,.36,1), translate .3s cubic-bezier(.16,1,.3,1)` | same |
| Reduced motion | not handled (the lift still animates) | same |

New values:

| Part | Standard | Premium |
|---|---|---|
| `background` | unchanged | `#2b2b2b` plus `background-image: linear-gradient(180deg, rgba(236,183,60,.07) 0%, rgba(236,183,60,0) 45%)`: a faint gold wash at the top that is gone before the feature list |
| Border, hover | unchanged | unchanged |
| Reduced motion | transition off (`motion-reduce:transition-none`) | same |

Measured (EN and BG, 1440/900/375px): card and inner element sizes, all
text, prices and both URBO links identical. Lowest text contrast on the
Premium card 8.22 → 7.38 (the gold name label), Standard unchanged.

## 11. Awards carousel navigation

Only the controls under the awards strip in
`src/components/sections/AwardsCarousel.jsx`, two screen-reader label lists
in `src/content/en.js` / `bg.js`, and an optional stroke width on the shared
chevron in `src/components/ui/icons.jsx` (default unchanged). Award cards,
their styling, the carousel logic (one award at a time, looping), keys and
swipe unchanged.

Original:

| Part | Original |
|---|---|
| Dots | 9, one per award; `9×9px`, `gap: 10px`; active `#ecb73c`, others white 20% (`--color-hair-strong`); `background-color .25s cubic-bezier(.22,.61,.36,1)`; label "Award 1" … "Award 9" (`awards.dotLabel`); click selects that award |
| Arrows | `44×44px` square, `border-radius: 5px`, background `#5b5b5b`, white 20px chevron with `stroke-width: 2`; hover: background `#ecb73c`, chevron `#141414`; `transition: background-color, opacity .2s cubic-bezier(.22,.61,.36,1)` |
| Layout | arrow, dots, arrow, centred, `gap: 24px`, `margin-top: 12px` |

New:

| Part | New |
|---|---|
| Dots | 3 (`GROUP = 3`): dot 1 = awards 1 to 3, dot 2 = 4 to 6, dot 3 = 7 to 9. The active dot is the group of the selected award, so it follows arrows, keys, swipe and card clicks; clicking a dot selects the middle award of its group (2, 5 or 8). Each dot is a `24×24px` button with an `8×8px` circle; active `#ecb73c`, others white 20%; `background-color 200ms ease-out`, off with reduced motion. Labels from `awards.groupLabels` ("Awards 1 to 3" / "Награди от 1 до 3" …) |
| Arrows | `44×44px` round tap area holding a `36×36px` circle: background `--color-bg-sunk` (`#171717`), `1px` border white 20%, chevron `#f5f5f5` at `stroke-width: 1.5`; hover: border and chevron `#ecb73c`; `border-color, color 200ms ease-out`, off with reduced motion |
| Layout | unchanged: arrow, dots, arrow, centred, `gap: 24px`, `margin-top: 12px` |
| Carousel | unchanged: one award at a time, looping; arrows, keys, swipe and card clicks behave as before |

To revert: restore the dots block and `AwardButton` in `AwardsCarousel.jsx`
from the values above (or from `main`), and remove `GROUP` and `groupLabels`.
`awards.dotLabel` is left in the content files unused.

## 12. Partner logo without a card

Only the logo slot and logo in `src/components/sections/Partners.jsx`. Heading,
partner name (alt text), links (none), section size and the asset file
unchanged.

Asset: `public/assets/partner-urbo-city.svg`, unchanged. It is transparent (no
background shape; colours `#50288C` purple and `#FBB03C` orange), so the light
box came only from CSS. No other URBO City file exists, and none is needed.

| Part | Original | New |
|---|---|---|
| Slot background | `linear-gradient(160deg, #fbf9f4 0%, #ebe5d9 100%)` | none |
| Slot shadow | `0 20px 44px rgba(0,0,0,.3)` | none |
| Slot radius | `14px` | none |
| Slot size | `min-height: 150px; flex: 0 1 270px; padding: 24px` (≤600px: `124px`, `240px`, `18px`) | unchanged (keeps the section's spacing) |
| Slot hover | `translate: 0 -6px`, shadow `0 30px 60px rgba(0,0,0,.4), 0 0 0 2px rgba(236,183,60,.7)`, `.45s` | none (the logo is not a link) |
| Logo colour | original purple and orange | `filter: brightness(0) invert(1); opacity: .7` (light grey, as the media strip's 70% logos) |
| Logo height | `64px` (≤600px: `48px`) | `56px` (≤600px: `44px`), width automatic |
| Logo hover | `scale: 1.06` | none |

Measured: logo proportions 1.855 (file 1.87, rounding of the rendered box),
logo contrast against the page 8.58 (was about 1.02 against its cream card),
section height and the next section's position identical at 1440/900/375px
in both languages.

## 13. Section spacing

`src/index.css` (the spacing token) plus `src/components/sections/Program.jsx`
and `Partners.jsx` (which switch to the original value). Nothing inside the
sections changes; only the space after them.

Original values:

| Where | Original | 1440 / 900 / 375px |
|---|---|---|
| `--section-y` (bottom padding of Press, Speakers, Topics, Program, Masterclasses, Awards, Tickets, Partners) | `clamp(64px,8vw,112px)` | 112 / 72 / 64px |
| Hero, Stats, Press top, Promo, Footer | own values, not `--section-y` | unchanged |
| Heading → content | `clamp(36px,5vw,72px)` (Press `clamp(28px,3.5vw,48px)`) | unchanged |
| Page height, EN | | 8348 / 7963 / 8287px |

New values:

| Where | New | 1440 / 900 / 375px |
|---|---|---|
| `--section-y` (Press, Speakers, Topics, Masterclasses, Awards, Tickets) | `clamp(70px,9.2vw,132px)` | 132 / 83 / 70px (+18% / +15% / +9%) |
| `--section-y-tight` (new token, the original value) used by Program and Partners | `clamp(64px,8vw,112px)` | 112 / 72 / 64px (unchanged), so Program stays close to Masterclasses and Partners stays close to the Promo band |
| Hero → Stats, Stats → Press, Promo → Footer | unchanged | |
| Heading → content | unchanged | |
| Page height, EN | | 8468 / 8028 / 8323px (+1.4% / +0.8% / +0.4%) |

To revert: set `--section-y` back to `clamp(64px,8vw,112px)` (and optionally
switch Program and Partners back to `pb-(--section-y)` and remove
`--section-y-tight`).

## 14. More space between sections

Only the `--section-y` token in `src/index.css`. Same sections as change 13;
connected pairs, Hero, Footer, headings and cards unchanged.

Previous value (change 13):

| Token | Previous | 1440 / 900 / 375px |
|---|---|---|
| `--section-y` | `clamp(70px,9.2vw,132px)` | 132 / 83 / 70px |
| `--section-y-tight` | `clamp(64px,8vw,112px)` | 112 / 72 / 64px (unchanged by this change) |
| Page height, EN | | 8468 / 8028 / 8323px |

New value:

| Token | New | 1440 / 900 / 375px |
|---|---|---|
| `--section-y` (after Press, Speakers, Topics, Masterclasses, Awards, Tickets) | `clamp(80px, calc(40px + 7.5vw), 148px)` | 148 / 108 / 80px |
| `--section-y-tight` (Program → Masterclasses, Partners → Promo) | unchanged | 112 / 72 / 64px |
| Page height, EN | | 8564 / 8176 / 8383px (vs the original site +2.6% / +2.7% / +1.2%) |

Compared with change 13: +12% / +30% / +14%. Compared with the original
site: +32% / +50% / +25%. The `40px + 7.5vw` curve gives the tablet width the
largest step (it was the tightest) while keeping phones at 80px.

To revert: set `--section-y` back to `clamp(70px,9.2vw,132px)` (change 13) or
`clamp(64px,8vw,112px)` (original).

## 15. Full-page section spacing

`src/index.css` (the spacing token), `Program.jsx` and `Partners.jsx` (back to
the shared token). Replaces the approach of changes 13 and 14 with one
spacing rule for all main transitions, instead of adding to it.

Previous state (changes 13 + 14), measured in the browser with fade-ins
settled; each visible gap equals the previous section's bottom padding (no
top padding, no margins, no collapsing):

| Token / rule | Previous | 1440 / 900 / 375px |
|---|---|---|
| `--section-y` (after Press, Speakers, Topics, Masterclasses, Awards, Tickets) | `clamp(80px,calc(40px + 7.5vw),148px)` | 148 / 108 / 80px |
| `--section-y-tight` (after Program and Partners) | `clamp(64px,8vw,112px)` | 112 / 72 / 64px |
| Hero → Stats, Stats → Press, Promo → Footer | own values | 64/45/40, 120/90/72, 96/96/96px |
| Page height, EN | | 8564 / 8176 / 8383px |

## 16. Space between topic tiles

Only the tile track in `src/components/sections/Topics.jsx`. Images, aspect
ratios, edges, hover, order, rows, the mobile strip and the space above and
below the section are unchanged. No shared styles touched.

Original values (rendered gaps measured in the browser, EN and BG identical):

| Part | Original | 1440 / 900 / 375px |
|---|---|---|
| Track (rows on desktop, the strip below 900px) | `gap-[7px] max-900:gap-[10px]` | 7 / 10 / 10px |
| Each row (tiles side by side, desktop) | `gap-[7px]` | 7px |
| Tile sizes, desktop row 1 | | 502.6 / 419.8 / 503.5 × 424.5px |

New values:

| Part | New | 1440 / 900 / 375px |
|---|---|---|
| Track | `gap-[26px] max-900:gap-[22px] max-600:gap-[18px]` | 26 / 22 / 18px |
| Each row | `gap-[26px]` | 26px |
| Tile sizes, desktop row 1 | | 489.2 / 408.6 / 490.1 × 413.2px |

No width adjustment was needed. On desktop each row still fills the width,
so its tiles become about 2.7% smaller with their aspect ratios kept; the
section height stays the same (1556 → 1557px at 1440). The tablet and phone
strip tiles keep their size; only the spacing between them grows, and the
next tile still shows at the edge as a swipe cue.

To revert: set the three gap classes back to the original values above.

## 17. Awards voting prototype (test popup)

A front-end prototype for reviewing the design only. No vote is sent,
stored or tracked: no server call, no database, no localStorage, no
analytics, nothing in WordPress. The confirmation says it is a demo.

Files:

| File | Change |
|---|---|
| `src/components/sections/AwardVoteDialog.jsx` | new: the popup |
| `src/content/nominees.js` | new: nominees per award, keyed by card file; five placeholders ("Nominee 1" to "Nominee 5") shared by all nine awards for now |
| `src/components/sections/AwardsCarousel.jsx` | each card is a button that selects its award and opens the popup; the popup is rendered after the carousel region |
| `src/content/en.js`, `src/content/bg.js` | `awards.titles` (the card alt texts without "Nominate:" / "Номинация:") and `awards.vote` (the popup's interface text) |

Original values:

| Part | Original |
|---|---|
| Card element | `<a href={item.href} tabIndex={on ? 0 : -1}>` with the nomination email link (`mailto:`) from `awards.items[k].href` |
| Click on a card that is not selected | selects it (link not followed) |
| Click on the selected card | opens the nomination email |
| `li` | `onClick={(e) => { if (!on) { e.preventDefault(); go(k) } }}` |

New values:

| Part | New |
|---|---|
| Card element | `<button type="button" aria-haspopup="dialog" tabIndex={on ? 0 : -1}>`, same classes plus `w-full cursor-pointer`; card design and hover unchanged |
| Click on any card | selects it and opens its popup |
| `li` | no click handler |
| Swipe | unchanged; the click that ends a swipe is still swallowed, so it doesn't open the popup |
| Popup | native modal `<dialog>` labelled by the award title: the award image and title, a "Demo preview" label, "Choose your nominee", five rows as a radio group (native radios, so arrow keys work), Vote (disabled until a nominee is picked), close button |
| Look | panel `#2b2b2b` with a 1px hairline edge, 18px radius (16px on phones), soft shadow, max width 700px; rows `#202020` with a hairline edge, gold edge and faint gold tint when selected; backdrop black at 72% |
| Vote | shows "Demo vote recorded for Nominee N. This is a preview only." / "Тестов избор за Nominee N. Това е само демонстрация." in a status message |
| Closing | Escape, a click on the dimmed backdrop, or the close button; focus returns to the card; the page can't scroll while it's open |
| State | the popup is mounted afresh for each opening: no nominee selected, Vote disabled, no confirmation |

The `href` values stay in the content files, unused while the prototype is in.

To revert: in `AwardsCarousel.jsx` restore the card `<a>` and the `li` click
handler from the table above and remove the popup, `cardRefs`, `voting` and
`closeVote`; delete `AwardVoteDialog.jsx` and `nominees.js`; remove
`awards.titles` and `awards.vote` from both content files.

## 18. Voting prototype: award information and email field

Adds to the test popup of change 17; still front end only. The email is
never sent, stored or logged: it lives only in the popup's React state and
is gone when the popup closes. There is no `<form>` and the field has no
`name`, so the browser never submits it. No storage, cookies or analytics.

Files: `src/components/sections/AwardVoteDialog.jsx`,
`src/components/sections/AwardsCarousel.jsx` (passes the description), and
`src/content/en.js` / `bg.js` (`awards.descriptions`, new `awards.vote` texts).

Original values (change 17):

| Part | Original |
|---|---|
| Layout | header (image, label, title) fixed; only the nominee list scrolled; Vote fixed |
| Header | image 68 to 104px wide, padding 20 to 36px, title column padded right for the close button |
| Nominee rows | 54px high, 10px apart, padding 20 to 36px around the list |
| Vote enabled when | a nominee is selected |
| Content | no description, no email field |

New values:

| Part | New |
|---|---|
| Layout | everything above the Vote button scrolls together when the screen is short; the close button (top right) and the Vote button stay in place |
| Header | image 68 to 96px wide, padding 20 to 32px; "About this award" / "За наградата" with a description below the title (below the image row on phones) |
| Description | `awards.descriptions`, one per award in the order of `titles`; the same temporary demo text for all nine for now |
| Nominee rows | 50px high, 8px apart |
| Email field | label "Your email address" / "Вашият имейл адрес", `type="email"`, `autocomplete="email"`, placeholder you@example.com; 50px high, `#202020` with a light hairline border, gold border and gold focus outline |
| Validation | the browser's email check plus a dot in the domain (`pattern`); after leaving the field, an invalid address gets `aria-invalid` and "Enter a valid email address." / "Въведете валиден имейл адрес." (linked with `aria-describedby`, announced politely) |
| Privacy note | always visible below the field: "Demo only. Your email is not sent or stored." / "Само демонстрация. Имейлът ви не се изпраща и не се съхранява." |
| Vote enabled when | a nominee is selected and the email is valid; disabled state unchanged (40% opacity, not-allowed cursor) |
| Confirmation | unchanged; never includes the email |

To revert to change 17: restore the original dialog layout above, remove the
description block, the email field, its messages and `email` state from
`AwardVoteDialog.jsx`, the `description` prop in `AwardsCarousel.jsx`, and
`awards.descriptions` plus the `about`, `email`, `emailPlaceholder`,
`emailInvalid` and `privacy` texts from both content files.

## 19. Voting popup: dark glass panel

Visual only, `src/components/sections/AwardVoteDialog.jsx` (the panel and the
backdrop colour). Size, layout, spacing, type, content and behaviour unchanged;
nominee rows, the email field, the close button and Vote stay opaque.

| Part | Original (changes 17, 18) | New |
|---|---|---|
| Panel background | `#2b2b2b` (bg-raised), solid | `rgba(38,38,38,.82)` where the browser supports `backdrop-filter`, otherwise `rgba(38,38,38,.96)` |
| Blur behind the panel | none | `backdrop-filter: blur(18px)` (Tailwind also writes `-webkit-backdrop-filter`) |
| Top highlight | none | `linear-gradient(180deg, rgba(255,255,255,.05), transparent 160px)` on the panel, plus `inset 0 1px 0 rgba(255,255,255,.06)` |
| Edge | `1px solid rgba(255,255,255,.10)` | `1px solid rgba(255,255,255,.12)` |
| Shadow | `0 24px 60px rgba(0,0,0,.55)` | `0 24px 70px rgba(0,0,0,.45)` |
| Backdrop | `rgba(0,0,0,.72)`, no blur | `rgba(0,0,0,.62)`, no blur (only the panel blurs) |

To revert: put the original values back in the panel's and the dialog's class names.

### 19a. Glass panel opacity lowered

Only the panel background where the browser can blur:
`rgba(38,38,38,.82)` → `rgba(32,32,32,.75)`. Blur, edge, shadow, top
highlight, backdrop (`rgba(0,0,0,.62)`), the fallback without blur
(`rgba(38,38,38,.96)`) and everything inside the panel are unchanged.
To revert, set the value back to `rgba(38,38,38,.82)`.

## 20. Voting popup: stronger dark frosted glass

`src/components/sections/AwardVoteDialog.jsx` only. Replaces the values of
change 19 / 19a. Size, layout, spacing, type sizes, content and behaviour
unchanged.

Why 19a looked solid (inspected in the browser): the blur itself worked (no
parent opacity, filter or transform in the way; header, content and footer
already transparent), but (1) the 62% black backdrop plus the 75% panel let
only about 9.5% of the page's brightness through, and (2) the nominee rows and
the email field are solid `#202020`, the panel's own colour, and covered about
a third of the panel. A third limit stays: behind the popup the site is mostly
its plain `#202020` background, so only the award photos show through.

| Part | Previous (19a) | New |
|---|---|---|
| Backdrop | `rgba(0,0,0,.62)` | `rgba(0,0,0,.35)` |
| Panel background (blur supported) | `rgba(32,32,32,.75)` | `rgba(32,32,32,.55)`; `rgba(32,32,32,.62)` at 600px and below, where the page's large headings sit right behind the description |
| Panel background (no blur) | `rgba(38,38,38,.96)` | `rgba(32,32,32,.95)` |
| Blur | `blur(18px)` | `blur(16px) saturate(1.4)`, also `-webkit-` (24px was tried: the photos behind turned into shapeless colour, 12px pushed the description under 4.5:1) |
| Reflection | `linear-gradient(180deg, rgba(255,255,255,.05), transparent 160px)` | `linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.02) 35%, transparent 65%)` |
| Edge | `rgba(255,255,255,.12)` | `rgba(255,255,255,.18)` |
| Shadow | `0 24px 70px rgba(0,0,0,.45), inset 0 1px 0 rgba(255,255,255,.06)` | `0 25px 80px rgba(0,0,0,.45), inset 0 1px 0 rgba(255,255,255,.08)` |
| Nominee rows | `#202020` (bg) | `rgba(14,14,14,.45)` |
| Email field | `#202020` (bg) | `rgba(14,14,14,.5)` |
| "About this award" heading, privacy note | 50% white (text-faint) | 74% white (text-soft), to keep contrast over the glass |

Contrast, measured on screenshots with the text hidden (brightest pixel
behind each text), EN and BG at 1440, 900, 375×812 and 375×667, awards 2, 5
and 8: lowest 4.6:1 (the description on phones); everything else higher.

To revert to 19a: put the previous values above back.

## 21. Program panel: dark glass

`src/components/sections/Program.jsx`, the panel only. Tabs, timeline, text,
spacing and layout unchanged (panel and page heights measured identical).

Inspected: nothing is behind the panel except transparent wrappers over the
page's solid `#202020`, so the blur has nothing to show; the glass look comes
from the reflection, the edge and the shadow. The suggested
`rgba(32,32,32,.55)` composites to exactly `#202020` over that page, which
made the panel disappear into the background (checked in a screenshot), so
the tint is a shade lighter and lands on the panel's original `#2b2b2b`.

| Part | Original | New |
|---|---|---|
| Background colour | `#2b2b2b` (bg-raised) | `rgba(52,52,52,.55)` (over the page: `#2b2b2b`) |
| Reflection | none | `linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.02) 35%, transparent 65%)` |
| Blur | none | `blur(16px) saturate(1.4)`, also `-webkit-` |
| Edge | `inset 0 0 0 1px rgba(255,255,255,.10)` | `inset 0 0 0 1px rgba(255,255,255,.18)` (an inset ring, not a border, so the size is unchanged) |
| Shadow | none | `0 25px 80px rgba(0,0,0,.25)` |

Lowest text contrast after: 6.6:1 (was 8.5:1; the reflection lightens the top left).

To revert: put the original values back in the panel's class names.

## 22. Ticket cards: dark glass

`src/components/sections/Tickets.jsx`, the two cards only. Content, sizes,
padding, buttons, badge, layout and the mobile ticket bar unchanged (card
sizes and page heights measured identical).

Same situation as change 21: only the solid page is behind the cards, so the
same lighter tint is used.

| Part | Original | New |
|---|---|---|
| Background colour, both | `#2b2b2b` (bg-raised) | `rgba(52,52,52,.55)` (over the page: `#2b2b2b`) |
| Background image, Standard | none | `linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.02) 35%, transparent 65%)` |
| Background image, Premium | the change 10 gold wash `linear-gradient(180deg, rgba(236,183,60,.07) 0%, rgba(236,183,60,0) 45%)` | the same reflection on top of the same gold wash |
| Blur, both | none | `blur(16px) saturate(1.4)`, also `-webkit-` |
| Border, Standard | `1px rgba(255,255,255,.10)` (hover `.20`) | `1px rgba(255,255,255,.16)` (hover `.20`, unchanged) |
| Border, Premium | `1px #ecb73c` (hover `#f3d27f`) | unchanged |
| Shadow, both | none | `0 25px 80px rgba(0,0,0,.20)` |

Lowest text contrast after: 4.6:1, the small "Registration in advance
required" note on Premium (was 4.7:1); everything else 5.1:1 or higher.

To revert: put the original values back in the card's class names.

## 23. Program panel: glass correction

Corrects change 21 in place (`src/components/sections/Program.jsx`, the
panel's class names; nothing stacked on top). Change 21 made the panel look
like a raised grey box: the `0 25px 80px rgba(0,0,0,.25)` shadow left a dark
halo around and below it, and the large 135° sheen lightened its top half.

| Part | Original (before 21) | Change 21 | Now |
|---|---|---|---|
| Background colour | `#2b2b2b` | `rgba(52,52,52,.55)` | `rgba(52,52,52,.55)` (over the page: `#2b2b2b`; `rgba(32,32,32,.55)` would blend into the page) |
| Background image | none | `linear-gradient(135deg, rgba(255,255,255,.10), rgba(255,255,255,.02) 35%, transparent 65%)` | `linear-gradient(180deg, rgba(255,255,255,.03), transparent 96px)`, a faint light at the top only |
| Edge | `inset 0 0 0 1px rgba(255,255,255,.10)` | `inset 0 0 0 1px rgba(255,255,255,.18)` | `inset 0 0 0 1px rgba(255,255,255,.12)` plus `inset 0 1px 0 rgba(255,255,255,.06)` on the top edge |
| Drop shadow | none | `0 25px 80px rgba(0,0,0,.25)` | none |
| Blur | none | `blur(16px) saturate(1.4)` | unchanged (nothing behind the panel to blur, so it has no visible effect) |

Compared side by side with the original (EN and BG, 1440, 900, 375, same
scroll positions, including the bottom edge): the same surface and a clean
bottom edge, with a slightly clearer outline and a barely visible light along
the top. Not worse than the original, so it was kept instead of restoring
the pre-glass styling. Text contrast is back to the original values (lowest
8.2:1). Tabs, sizes and page heights unchanged.

To restore the pre-glass panel: `bg-bg-raised shadow-[inset_0_0_0_1px_var(--color-hair)]`
in place of the background, shadow and backdrop classes.

## 24. Program: soft gold light behind the panel

`src/components/sections/Program.jsx`, the wrapper of the Program section
only. One light source, no new DOM element: a `::before` layer on the
section's `.wrap` (which gets `relative isolate`), `pointer-events: none`,
behind the heading and the panel. It is not on the panel itself: the panel's
`backdrop-filter` makes it a stacking context, so a layer inside it would
paint over the glass instead of behind it. Panel styling (change 23),
content, tabs, sizes and spacing unchanged.

| Part | Value |
|---|---|
| Gradient | `radial-gradient(ellipse at center, rgba(236,183,60,.10) 0%, rgba(236,183,60,.04) 35%, rgba(236,183,60,0) 70%)` |
| Size | width `clamp(280px, 30vw + 100px, 540px)`, aspect 10:7: 532 × 372px at 1440, 370 × 259px at 900, 280 × 196px at 375 |
| Position | centre at 42% of the content width (left of centre) and `clamp(380px, 32vw, 560px)` from the top of the section's content (460px at 1440, 380px at 900 and 375), which is the upper third of the panel's visible schedule |
| Layering | `z-index: -1` inside the isolated wrapper: above the page background, behind the heading, the panel and everything in it |

Rendered effect (largest colour change between before and after screenshots,
same viewport and scroll position): the panel's `#2b2b2b` becomes at most
`rgb(52,49,42)` at the centre of the light, seen through the panel's glass,
fading out smoothly. The same strength on all sizes, so no separate mobile
reduction was needed. Lowest text contrast 7.9:1 (was 8.2:1). No overflow,
page heights unchanged, tabs work.

To revert: set the wrapper's class back to `wrap`.

## 25. Tickets: gold ambient light and darker glass cards

`src/components/sections/Tickets.jsx` only. Builds on change 22. Content,
badge, buttons, sizes, padding, layout and the mobile ticket bar unchanged
(card sizes and page heights measured identical). No reference image was
attached to the request; this follows its written description.

**The light:** one `::before` layer on the cards' grid (`[data-tiers]`, which
gets `relative isolate`), `pointer-events: none`, `z-index: -1`: above the
page background, behind both cards and everything in them.

| Part | Desktop and tablet | Phones (600px and below) |
|---|---|---|
| Gradient | `radial-gradient(ellipse at center, rgba(236,183,60,.24) 0%, rgba(236,183,60,.10) 35%, rgba(236,183,60,0) 75%)` | `radial-gradient(ellipse at center, rgba(236,183,60,.18) 0%, rgba(236,183,60,.07) 35%, rgba(236,183,60,0) 72%)` |
| Size | width `clamp(360px, 78vw, 1000px)`, 16:10 (1000 × 625px at 1440, 702 × 439px at 900) | width `96vw`, 4:5 (360 × 450px at 375; narrower than the screen, so no overflow) |
| Position | centred horizontally, centre at 40% of the cards' height | centred horizontally, centre at 34% of the stacked cards' height (behind the Standard card) |

The suggested `.18 / .08` was tried first: it showed only as a faint haze
at the sides, so the centre was raised to `.24 / .10` and the light made a
little smaller to sit around the cards' upper and middle parts.

**The cards:**

| Part | Change 22 | Now |
|---|---|---|
| Background colour | `rgba(52,52,52,.55)` | `rgba(32,32,32,.55)`: darker glass, so the light reads through it |
| Reflection | 135° `rgba(255,255,255,.10)` → `.02` at 35% → transparent at 65% | `linear-gradient(180deg, rgba(255,255,255,.06), transparent 120px)` along the top |
| Premium background image | the same reflection over the change 10 gold wash | the new reflection over the same gold wash |
| Shadow, Standard | `0 25px 80px rgba(0,0,0,.20)` | `inset 0 1px 0 rgba(255,255,255,.08), 0 10px 30px rgba(0,0,0,.18)` |
| Shadow, Premium | `0 25px 80px rgba(0,0,0,.20)` | `inset 0 1px 0 rgba(243,210,127,.35), 0 10px 30px rgba(0,0,0,.18)`: a warm line along the top edge |
| Blur, borders | `blur(16px) saturate(1.4)`; Standard `rgba(255,255,255,.16)`, Premium `#ecb73c` | unchanged |

Lowest text contrast: 4.9:1, the small Premium note (was 4.6:1); everything
else 6.3:1 or higher.

To revert to change 22: set the grid's classes back (remove the `relative
isolate` and `before:` classes) and put the change 22 card values back.

## 26. Tickets: matched to the approved reference image

Tunes change 25 in place to the approved reference ("Premium TravelX Ticket
Passes"), `src/components/sections/Tickets.jsx` only. Content, sizes,
padding, layout, buttons, badge and the mobile ticket bar unchanged.

Method: the same points (relative to the Standard card) sampled in the
reference and in the page at 1440px, then the values adjusted until the
brightness matched. Final brightness, reference / page: light above the cards
77 / 66; Standard inside, top 70 / 69, middle 44 / 41, bottom 37 / 41;
Standard corner reflection 74 / 78; Premium inside, top 56 / 53; Premium
corner reflection 105 / 82; just outside Premium's border 38 to 47 / 39 to 54.

| Part | Change 25 | Now |
|---|---|---|
| Light position | centred, at 40% of the cards' height | centre at 38% of the cards' width and 8% of their height: just above their top edge, left of centre |
| Light size | `clamp(360px, 78vw, 1000px)`, 16:10 | `clamp(360px, 72vw, 1150px)`, 16:9 (1037 × 583px at 1440, 648 × 365px at 900) |
| Light gradient | `rgba(236,183,60,.24)` 0%, `.10` 35%, `0` 75% | `.34` 0%, `.16` 28%, `.05` 52%, `0` 72% |
| Light on phones | `.18` / `.07` / `0` at 72%, centre at 34% | `.24` 0%, `.10` 32%, `0` 70%, centre at 12% (behind the top of the Standard card); `96vw`, 4:5 |
| Card tint | `rgba(32,32,32,.55)` | `rgba(50,50,50,.45)`: more light through, and the glass slightly lighter than the page, as in the reference |
| Standard reflection | top fade `rgba(255,255,255,.06)` → transparent 120px | corner reflection `linear-gradient(135deg, rgba(255,255,255,.12) 0%, rgba(255,255,255,.04) 12%, transparent 24%)` plus a top fade at `.05` |
| Premium reflection | top fade `.06` over the gold wash | warm corner reflection `linear-gradient(135deg, rgba(243,210,127,.16) 0%, rgba(243,210,127,.04) 8%, transparent 16%)` over the gold wash (no white top fade) |
| Premium shadow | `inset 0 1px 0 rgba(243,210,127,.35), 0 10px 30px rgba(0,0,0,.18)` | `inset 0 1px 0 rgba(243,210,127,.4), 0 0 24px rgba(236,183,60,.18), 0 10px 30px rgba(0,0,0,.18)`: a soft gold glow around the border |
| Standard shadow, borders, blur | | unchanged |

Kept softer than the reference on purpose: Premium's corner flare (at the
reference's brightness the gold "PREMIUM PASS" label dropped to 3.7:1; now
4.7:1). Not reproduced: the light running down the left side of Standard
(it would also brighten the gap between the cards). Lowest text contrast
now 4.7:1; no overflow; card sizes and page heights unchanged.

To revert to change 25: put the change 25 values back.

## 27. Tickets: painterly light (replaces the oval of changes 25 and 26)

`src/components/sections/Tickets.jsx` only. Replaces the single radial
gradient of changes 25/26 (the `before:` layer on the cards' grid); cards,
content, sizes, layout and the mobile ticket bar unchanged.

Why it looked like a brown patch: one `radial-gradient(ellipse at center, …)`
gives concentric, even rings around one point, a symmetric oval with a
visible shape. The reference's light is not centred on anything: a bright
haze just above the Standard card, a beam slanting down to the left, fainter
streaks beside it, and charcoal everywhere else (checked on a warmth map of
the reference).

How it is built (CSS only, no image or SVG):

- `::before` on the grid: five soft radial shapes of different size, position
  and strength (`LIGHT` in the component), blurred together with
  `filter: blur(28px)`: a flat haze along the top edge
  (`ellipse 24% 9% at 40% 17%`, `.26`), a fan into the top of Standard
  (`30% 30% at 34% 37%`, `.19`), a feathered spill down its left side
  (`15% 28% at 14% 57%`, `.10`), a trace over the top left of Premium
  (`15% 17% at 55% 30%`, `.08`) and a broad haze above (`45% 20% at 47% 15%`,
  `.07`). The layer reaches 40% beyond the cards at each side and 30% above
  them, and ends 10% above their bottom.
- `::after` on the grid (desktop and tablet): the brushed rays (`RAYS`), a
  `conic-gradient` from a point just above the badge (38% 14%): the main beam
  at 221° (`.17`, measured on the reference), fainter streaks at 206° and 238°
  (`.07`) and a short one at 117° towards Premium (`.06`), masked by
  `radial-gradient(ellipse 30% 46% at 34% 24%, #000 10%, transparent)` so
  every ray fades out, and softened with `blur(10px)`.
- Phones (stacked cards): four soft shapes (`LIGHT_PHONE`) over the top of the
  Standard card, a small spill at its left and a trace over the top of
  Premium; no rays.
- The gradients live in the component as CSS variables on the grid
  (`--tickets-light`, `--tickets-light-phone`, `--tickets-rays`,
  `--tickets-rays-mask`). Both layers have `pointer-events: none` and sit at
  `z-index: -1` in the isolated grid, behind the cards and their content.
- The section gets `overflow-x: clip`, so the light can reach past the cards
  without widening the page (clip, not hidden: no scroll container).

Against the reference at 1440px (brightness, reference / page): light above
the cards 77 / 66, between the cards at the top 49 / 47, left of Standard
45 / 48, below the cards 30 / 32, Standard inside top 70 / 57.
Lowest text contrast 4.6:1 ("STANDARD PASS" at 900px); no overflow; card
sizes and page heights unchanged.

To revert to change 26: remove `LIGHT`, `RAYS`, `LIGHT_PHONE` and their
variables, the `after:` classes and `overflow-x-clip`, and put the change 26
`before:` classes back.

## 28. Tickets: painted light image (replaces the CSS light of changes 25 to 27)

`src/components/sections/Tickets.jsx` and the new asset
`public/assets/tickets-golden-light.png`. Removed: the CSS light of changes
25 to 27 (`LIGHT`, `LIGHT_PHONE`, `RAYS`, `RAYS_MASK`, their CSS variables,
the `before:` gradient layer with its blur and the `after:` rays layer).
Kept: the card glass and borders (change 26), and `overflow-x: clip` on the
section. Content, sizes, layout and the mobile ticket bar unchanged.

The image: `Golden Light Smoke Overlay.png` from Downloads, copied byte for
byte (2,267,042 bytes; the original is untouched). 1774 × 887px (2:1), RGBA
8-bit with real transparency: edges at most 17/255 alpha, the light warm
gold up to about 250/255 in its centre, the smoky outer parts semi-transparent
warm brown. No blend mode needed.

| Part | Value |
|---|---|
| Layer | `::before` on the cards' grid, `pointer-events: none`, `z-index: -1` in the isolated grid: behind the cards and everything in them |
| Image | `background-image: url(assets/tickets-golden-light.png)` (via a CSS variable set in the component), `background-size: 100% 100%` on a 2:1 box, so never stretched; no blur or gradient |
| Width | `min(1100px, 100vw)` (1100px at 1440, 900px at 900); phones `140%` of the stacked cards (472px at 375) |
| Position | centre at 25% of the cards' width and 7% of their height, which puts the image's bright core just above the Standard card, left of centre, as in the reference; phones: 16% of the stacked cards' height |
| Opacity | `.28` desktop, `.22` from 1100px down to 601px, `.28` on phones |

How the values were chosen (rendered, not by value): 900px centred on the
cards put the core over the gap and Premium (light above the gap 76 vs 49 in
the reference, above Standard 32 vs 77); moved up and left, the core matched
the reference (78 vs 77) but sat behind the gold "STANDARD PASS" label
(3.7:1). Moved up further and lowered from `.35` to `.28` (and `.22` on
tablets, where the narrower image puts its core nearer the labels).

Against the reference at 1440px (brightness, reference / page): light above
the cards 77 / 69, between the cards at the top 49 / 55, Standard inside top
70 / 60, Premium inside top 56 / 49, below the cards 30 / 32. Not reproduced:
the light down the left side of Standard (45 / 32). The image's upper left
streaks reach behind the left part of the section heading on desktop.

Lowest text contrast: 4.5:1 (the gold card names, measured against the
brightest pixel behind them). No overflow; card sizes and page heights
unchanged.

To revert to change 27: put the change 27 constants and classes back (the
image file can stay or be deleted).

## 29. Ticket cards: white glass reflection

`src/components/sections/Tickets.jsx`, the two cards only. The gold light
image (change 28), the card glass colour, borders, shadows, content, sizes and
the mobile ticket bar are unchanged: comparing before and after screenshots,
every changed pixel lies inside the two cards.

The corner reflections that change 26 had put in the cards' background
(Standard `linear-gradient(135deg, rgba(255,255,255,.12) 0%, rgba(255,255,255,.04) 12%, transparent 24%)`,
Premium the warm `linear-gradient(135deg, rgba(243,210,127,.16) 0%, rgba(243,210,127,.04) 8%, transparent 16%)`)
move to a dedicated layer, white on both cards, so nothing is stacked twice.
Standard keeps its top fade and Premium its gold wash in the background.

| Part | Value |
|---|---|
| Layer | `::before` on each card, `pointer-events: none`, `z-index: -1` (the card's `backdrop-filter` makes it a stacking context, so this is over the glass and under the text, badge and buttons) |
| Area | the upper 60% of the card, `border-radius: 13px` (the card's 14px minus its 1px border), lower edge feathered with `mask-image: linear-gradient(180deg, #000 40%, transparent)` |
| Standard | `linear-gradient(135deg, rgba(255,255,255,.16) 0px, rgba(255,255,255,.09) 32px, rgba(255,255,255,.03) 50px, rgba(255,255,255,.02) 150px, transparent 260px)` |
| Premium | the same shape, a touch stronger: `.18`, `.10`, `.035`, `.025` |

Stops are in pixels so the reflection has the same shape on every card size.
The suggested `.15 / .07 at 12% / .02 at 28% / transparent at 45%` put the
bright part under the gold card names (3.9 to 4.4:1); here the bright part
stays within about 45px of the corner, ahead of the names, with a long faint
fade towards the centre. Lowest text contrast 4.5:1 ("PREMIUM PASS" at
900px); no overflow.

To revert to change 28: remove the `before:` classes and put the two corner
gradients above back into the cards' background classes.

## 30. Program panel: the Tickets light, glass and reflection

`src/components/sections/Program.jsx` only; Tickets and the light image itself
are unchanged. Brings the panel in line with the approved Tickets look
(changes 28 and 29), more restrained because the panel holds much more text.

Removed: the gradient glow of change 24 (the radial `before:` layer on the
wrapper).

| Part | Before | Now |
|---|---|---|
| Light | `radial-gradient(ellipse at center, rgba(236,183,60,.10) 0%, rgba(236,183,60,.04) 35%, rgba(236,183,60,0) 70%)`, 532 × 372px | the same image as Tickets, `assets/tickets-golden-light.png` (`url()` via a CSS variable), on the wrapper's `::before`, 2:1 so never stretched, no blur |
| Light size | | `108%` of the wrapper's width (1296px at 1440, 972px at 900); phones `140%` (525px at 375) |
| Light position | | centre at 29% of the wrapper's width (27% on phones) and 318px from its top (292px at 1100 and below, 263px at 900 and below, 212px on phones). From the panel's measured position at each width, this puts the image's bright core (57% across, 38% down the image) over the panel's upper left, about 35% across and 90px below its top edge |
| Light opacity | | `.22` (Tickets `.28`) |
| Panel tint | `rgba(52,52,52,.55)` | `rgba(50,50,50,.48)` (Tickets cards `.45`) |
| White reflection | none | `::before` on the panel, `pointer-events: none`, `z-index: -1` (over the glass, under the content), top left area `60%` wide × `min(420px, 60%)` high, `linear-gradient(135deg, rgba(255,255,255,.15) 0px, .08 44px, .03 80px, .02 220px, transparent 380px)`, mask `radial-gradient(ellipse 100% 100% at 0 0, #000 35%, transparent 100%)` so it fades out before the area's edges at every width |
| Section | | `overflow-x: clip`, so the light can reach past the panel without widening the page |

Edge ring, top fade, blur, radius, padding, tabs, timeline and text are
unchanged; no drop shadow. Lowest text contrast 6.4:1 (date and venue on
phones; was 8.3:1). Tabs work, no overflow, page heights unchanged, the
bottom edge of the panel stays clean.

To revert to change 24: put the change 24 wrapper classes back, remove
`LIGHT_IMAGE`, the panel's `before:` classes and `overflow-x-clip`, and set
the panel tint back to `rgba(52,52,52,.55)`.

## 31. Program: light moved to the middle of the panel and enlarged

`src/components/sections/Program.jsx` only. Same image
(`assets/tickets-golden-light.png`), same opacity (`.22`); panel glass,
reflection, edge, radius, content and Tickets unchanged.

The light now hangs on a new plain wrapper around the panel (`relative
isolate mx-auto max-w-[1000px]`, exactly the panel's size) instead of the
section's `.wrap`, so its position is measured against the panel itself and
follows the height of whichever day is shown (Day 3 is about 300px tall,
Days 1 and 2 1,200 to 2,400px). It cannot sit on the panel: the panel's
blur makes it a stacking context, so a layer inside would paint over the
glass.

| Part | Change 30 | Now |
|---|---|---|
| Layer on | the section's `.wrap` | a wrapper the size of the panel |
| Vertical | 318px from the top of the section's content (292px, 263px, 212px at smaller widths), the core about 90px below the panel's top | centre at `top: 50%` of the panel |
| Horizontal | centre at 29% of the content width (27% on phones) | centre at 38% of the panel's width; the image's light weighs to the right of its centre, so it reads at about 40 to 45% (measured 38 to 47%) |
| Width | `108%` of the content width (1296px at 1440, 972px at 900); phones `140%` (525px) | 1.4 times that: `181%` of the panel (1810px at 1440), `168%` at 1100 and below (1361px at 900), `217%` on phones (733px at 375); 2:1 kept |
| Opacity | `.22` | `.22` (unchanged) |

Measured (warmth centre of the visible light): Days 1 and 2 at about 48%
down the panel on every width (was 18 to 27% on desktop and tablet). On
Day 3 the panel is shorter than the light, which reaches a little behind the
"Program" heading, as before. Lowest text contrast at the top of the panel
6.8:1; no overflow; tabs work; page heights unchanged.

To revert to change 30: remove the new wrapper (and its closing tag), and put
the change 30 `before:` classes and `relative isolate` back on `.wrap`.
