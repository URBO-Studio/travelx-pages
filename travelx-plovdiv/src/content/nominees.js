// Awards voting prototype (design change 17): the nominees of each award,
// keyed by the card file in AwardsCarousel.jsx. Placeholders for now, the same
// in both languages; replace an award's list with its real nominees later.
const PLACEHOLDERS = Array.from({ length: 5 }, (_, i) => ({ id: `nominee-${i + 1}`, name: `Nominee ${i + 1}` }))

export const NOMINEES = {
  'award-culinary': PLACEHOLDERS,
  'award-heritage': PLACEHOLDERS,
  'award-spa': PLACEHOLDERS,
  'award-wine': PLACEHOLDERS,
  'award-alternative': PLACEHOLDERS,
  'award-sports': PLACEHOLDERS,
  'award-municipality': PLACEHOLDERS,
  'award-destination': PLACEHOLDERS,
  'award-event': PLACEHOLDERS,
}
