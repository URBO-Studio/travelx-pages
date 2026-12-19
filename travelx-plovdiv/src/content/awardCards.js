// The nine award cards of the Awards carousel, shared by the homepage (AwardsCarousel.jsx) and the
// Awards page (2.3.0, AwardsBoard.jsx).
// `file` is the award's ID: the nomination category, the ?nominate= and ?category= value and the
// React key. `img` is its photograph without text (the designer's originals, 1284×2280): the title
// and the button label are HTML over it, in the page's language (content `awards.titles`,
// `awards.cardButton`). Alt texts are per language, in content `awards.items`, in the same order
// (the links there are unused while the nomination popup, design change 17, is in).
export const CARDS = [
  { file: 'award-culinary', img: 'award-culinary-photo' },
  { file: 'award-heritage', img: 'award-heritage-photo' },
  { file: 'award-spa', img: 'award-spa-photo' },
  { file: 'award-wine', img: 'award-wine-photo' },
  { file: 'award-alternative', img: 'award-alternative-photo' },
  { file: 'award-sports', img: 'award-sports-photo' },
  { file: 'award-municipality', img: 'award-municipality-photo' },
  // the client's own photograph (12.11.2026), centre crop of 810×1024; a new name so no cached copy shows
  { file: 'award-destination', img: 'award-destination-photo-v2' },
  // the client's own photograph (12.11.2026), 643×1140, already the card's shape; a new name as above
  { file: 'award-event', img: 'award-event-photo-v2' },
].map((c) => ({ ...c, h: 994 }))
