// English content, copied verbatim from https://travelx.bg/plovdiv/.
// Sections still set to null are filled in later parts of Phase 3, extracted
// from the live page, never retyped or translated. bg.js keeps the same shape.

export default {
  lang: 'en',
  meta: {
    title: 'TravelX Conference 2027: Plovdiv, 13–15 January',
    description: 'Bulgaria: Europe’s next tourism success story? TravelX Conference 2027: 13–15 January 2027, International Fair Plovdiv. Speakers, program, masterclasses and the TravelX Tourism Excellence Awards.',
  },
  header: {
    logoLabel: 'TravelX: all events',
    navLabel: 'Primary',
    links: [
      { href: '#program', label: 'Program' },
      { href: '#speakers', label: 'Speakers' },
      { href: '#partners', label: 'Partners and sponsors' },
      { href: '#contacts', label: 'Contacts' },
    ],
    langLabel: 'Language',
    // the gold link to the Awards page (2.3.0; was the Awards section), right before the ticket button (desktop)
    awards: { label: 'TravelX Awards' },
    ticket: 'Get your ticket',
    menuLabel: 'Menu',
    drawerLabel: 'Mobile',
    drawerLinks: [
      { href: '#program', label: 'Program' },
      { href: '#speakers', label: 'Speakers' },
      { href: '#awards', label: 'TravelX Awards' },
      { href: '#tickets', label: 'Tickets' },
      { href: '#partners', label: 'Partners and sponsors' },
      { href: '#contacts', label: 'Contacts' },
    ],
  },
  hero: {
    // 16.12.2026: BULGARIA large, then the rest on its own lines in a smaller size (Hero.jsx)
    titleLead: 'Bulgaria',
    titleSub: 'Europe’s next successful tourism',
    titleEm: 'destination',
    dateTime: '2027-01-13',
    date: 'January 13–15, 2027',
    venue: 'International Fair Plovdiv',
    primary: 'Get your ticket',
    secondary: 'Learn more',
  },
  organizers: {
    label: 'Organizers',
    crestAlt: 'Municipality of Plovdiv',
  },
  stats: [
    { value: '500+', label: 'Visitors' },
    { value: '20+', label: 'Topics' },
    { value: '40+', label: 'Speakers' },
    { value: '30+', label: 'Exhibitors' },
  ],
  press: {
    heading: { before: 'Featured ', em: 'in', after: '' },
  },
  mediaPartner: { label: 'Main media partner', logoAlt: 'Focus' },
  speakers: {
    heading: { before: '', em: '2027', after: ' Speakers' },
    prevLabel: 'Previous speakers',
    nextLabel: 'Next speakers',
    listLabel: 'Speakers',
    moreLabel: 'More speakers',
    // LOCAL PREVIEW ONLY: one per photo in Speakers.jsx, in the same order
    cards: [
      { name: 'Dr. Ilin Dimitrov', role: 'Minister of Tourism of the Republic of Bulgaria' },
      { name: 'Kostadin Dimitrov', role: 'Mayor of Plovdiv' },
      { name: 'Plamen Panov', role: 'Deputy Mayor, Municipality of Plovdiv' },
      { name: 'Genoveva Hristova', role: 'Co-owner and Managing Director, Ligna Group and MISSIA23' },
      { name: 'Dr. Daniela Stoeva', role: 'ABTTA Representative at ECTAA' },
      { name: 'Yuliana Yordanova', role: 'Director, Tourism Directorate, Municipality of Plovdiv' },
      { name: 'Natalia Gadzheva', role: 'Chairperson, Plovdiv Wine Routes Association' },
      { name: 'Svetoslav Georgiev', role: 'Managing Partner, HotelOne' },
      { name: 'Shakir Ahmedov', role: 'Founder, OmniChannel' },
      { name: 'Gencho Genchev', role: 'Radio and TV host, Sport Presentation Manager, Volleyball' },
      { name: 'Anton Penev', role: 'Director, Municipal Enterprise “Tourism”, Sofia' },
      { name: 'Aleksandar Kovachev', role: 'CEO, RBI Sport' },
      { name: 'Dimitrina Goranova', role: 'Deputy Chair, ABTTA; Regional Manager, Happy Tour Group' },
      { name: 'Vladimir Kochanov', role: 'Operations Manager, Radisson Hotel Plovdiv' },
      { name: 'Hristo Yanev', role: 'Owner, VisitBulgariaOn.com and MeOnTour.com' },
      { name: 'Andrey Lilov', role: 'CEO URBO Studio' },
      // HIDDEN (16.12.2026): removed from the page; remove hidden: true to restore
      { name: 'Milena Draganova', role: 'Managing Director, DAN Travel, GO2PLOVDIV', hidden: true },
      { name: 'Preslav Bobev', role: 'CEO, IMG Connect' },
      { name: 'Kostadin Shankov', role: 'Chairperson, Filibeliyski Maystorlatsi Association' },
      { name: 'Chef Hugues Boutin', role: 'Program Director and Head Chef Instructor, Culinary Arts Institute at VUM' },
      { name: 'Teodora Zhilkova', role: 'Executive Director, Bulgarian Convention Bureau' },
      { name: 'Krasimir Stavrev', role: 'Co-founder, CEO and Creative Director, Studio PUNKT' },
      { name: 'Amelia Gesheva', role: 'Executive Director, Bulgarian Museums Association' },
      { name: 'Elitsa Stoilova', role: 'CEO, Umni.bg' },
      { name: 'Lyubozar Fratev', role: 'Chairperson, Plovdiv Tourism Council Association' },
      { name: 'Yuliana Decheva', role: 'Program Director, America for Bulgaria Foundation' },
      { name: 'Martin Bakardzhiev', role: 'Director, Risk Management and Cyber Security for CEE, Visa' },
      { name: 'Krasimir Aleksandrov', role: 'Chairperson, Association of Higher Education Institutions' },
      { name: 'Teodora Arsova', role: 'Managing Director, THERMA NUMERA Longevity SPA, Burgas' },
      { name: 'Eleonora Mihova', role: 'Head of Events, Fest Team' },
      { name: 'Doncho Donchev', role: 'Co-founder, AI4BG' },
      { name: 'Dimitar Trendafilov', role: 'Commercial Director, Clock Hotel Software' },
      { name: 'Iva Gatseva', role: 'Secretary of the Management Board, Bulgarian Hotel Association' },
      { name: 'Dimo Zhelev', role: 'CEO, Hotelbox.bg' },
      // 19.12.2026
      { name: 'Desislava Dimova', role: 'Customer Success Manager, Hotelbox' },
      { name: 'Aleksandar Aleksiev', role: 'Business Development Manager, Hotelspoint' },
      // 19.12.2026
      { name: 'Milena Zheleva', role: 'Deputy Mayor for Culture and Tourism, Municipality of Stara Zagora' },
      // 21.12.2026
      { name: 'Antoaneta Ignatova', role: 'General Manager, Alexandria Club Hotels' },
      { name: 'Marina Begletsova', role: 'Regional Manager, Booking.com' },
      { name: 'Laura Sanchez', role: 'Senior Business Development Manager, Expedia Group' },
      { name: 'Assoc. Prof. Dr. Petranka Nedelcheva', role: 'Head of Exhibitions and International Activities, National Museum of History' },
      { name: 'Nina Chamova', role: 'General Manager, Suntours; Business Development Manager, Wave Resort' },
      { name: 'Anna Bozhkova', role: 'Member of the Management Board, BUBSPA; General Manager, Arte and Kashmir hotels' },
      { name: 'Petya Rusinova', role: 'Senior Manager, Payment Solutions, Visa' },
      { name: 'Anita Velinova', role: 'Managing Partner and Co-founder, Anstea Synergy | Exely' },
      // 23.12.2026 (Vladi): the card is back, but he stays off the program
      { name: 'Nedim Jašić', role: 'Senior Project Specialist, UN Tourism' },
      // shown again 21.12.2026 (hidden since 10.12.2026): both are on the current program
      { name: 'Vesna Baltina', role: 'Deputy Mayor for Strategic Development and Ecology, Digitalisation and Climate Change Adaptation, Municipality of Burgas' },
      { name: 'Dinko Todorov', role: 'Co-founder and CEO, Hotelspoint' },
      // 23.12.2026
      { name: 'Julie Sloan', role: 'Consultant, Gastronomy Tourism and Sustainable Destination Development' },
      { name: 'Kliment Yonchev', role: 'CEO, Key Academy and Aniventure Comic Con' },
      { name: 'Sirma Ivanova', role: 'Founder, Places You Will Love; Visitor and Guest Experience Consultant for Destinations and Hotels' },
    ],
  },
  topics: {
    heading: { before: 'Emerging ', em: 'topics', after: '' },
    // the headline over each tile's photo, in page order: the words of `alts`, in lines as on the
    // designer's artwork, each 'l' light, 's' light and smaller, 'b' bold or 'B' bold and larger
    cards: [
      [['Finding a', 'b'], ['common voice:', 'b'], ['the identity of a destination', 's']],
      [['Getting here', 'l'], ['is part', 'b'], ['of the product', 'b']],
      [['Can you', 'l'], ['actually', 'l'], ['buy Bulgaria?', 'b']],
      [['Events that', 'l'], ['make', 'l'], ['destinations', 'b']],
      [['The potential', 'l'], ['beyond', 'l'], ['sun & ski', 'b']],
      [['Flavours', 'l'], ['that tell', 'l'], ['a story', 'b']],
      [['More than', 'l'], ['a place to stay', 'b']],
      [['AI is changing', 'l'], ['travel.', 'B'], ['How does it affect', 'l'], ['the industry?', 'l']],
      [['The data', 'l'], ['language', 'l'], ['of a destination:', 'l'], ['you can’t manage', 'l'], ['what you don’t', 'b'], ['measure', 'B']],
      [['The European', 'l'], ['traveller', 'l'], ['is changing.', 'l'], ['Are we?', 'B']],
    ],
    // alt text of the ten tiles, in page order (the same headline, read by screen readers)
    alts: [
      'Finding a common voice: the identity of a destination',
      'Getting here is part of the product',
      'Can you actually buy Bulgaria?',
      'Events that make destinations',
      'The potential beyond sun & ski',
      'Flavours that tell a story',
      'More than a place to stay',
      'AI is changing travel. How does it affect the industry?',
      'The data language of a destination: you can’t manage what you don’t measure',
      'The European traveller is changing. Are we?',
    ],
  },
  // past editions, shown between the partners and the Plovdiv banner (cards: PastEvents.jsx)
  // "Suggest your city": the section after Past events and its form (CityProposal.jsx).
  // The consent and privacy wording is a DRAFT for review before the form goes live.
  cityProposal: {
    heading: { before: 'Want the next TravelX to be in ', em: 'your city', after: '?' },
    cta: 'Suggest your city',
    form: {
      title: 'Bring TravelX to your city',
      testNote: 'Test mode: this entry is marked as a test',
      close: 'Close',
      city: 'City',
      cityPlaceholder: 'For example Veliko Tarnovo',
      name: 'Full name',
      namePlaceholder: 'Your first and last name',
      email: 'Email',
      emailPlaceholder: 'name@example.com',
      organization: 'Organisation / Company',
      organizationPlaceholder: 'Optional',
      phone: 'Phone number',
      phonePlaceholder: '+359 88 123 4567',
      message: 'Tell us more',
      messagePlaceholder: 'Why is your city a good fit for the next TravelX? Tell us about the opportunities, ideas or potential partnerships.',
      optional: 'optional',
      required: 'This field is required.',
      emailInvalid: 'Please enter a valid email address.',
      phoneInvalid: 'Please enter a valid phone number (digits, spaces and + only).',
      consentBefore: 'I agree that my details may be used to contact me about this suggestion. I have read the ',
      consentLink: 'Privacy Policy',
      consentAfter: '.',
      consentRequired: 'We need your consent to send the suggestion.',
      submit: 'Send suggestion',
      sending: 'Sending…',
      sent: 'Suggestion sent',
      success: 'Thank you for your suggestion! Together we can bring TravelX to your city. Our team will contact you if there is interest in the suggested destination.',
      rateLimited: 'Too many attempts. Please try again in a few minutes.',
      invalid: 'Please check your details and try again.',
      unavailable: 'Suggestions are temporarily unavailable. Please try again later.',
      error: 'Your suggestion could not be sent. Your details are kept. Please try again.',
    },
  },
  pastEvents: {
    heading: { before: '', em: 'Past', after: ' events' },
    photoSoon: 'Photo coming soon',
    viewGallery: 'View gallery',
    gallery: {
      close: 'Close the gallery',
      prev: 'Previous photo',
      next: 'Next photo',
      photo: 'Photo {n} of {total}',
      thumbs: 'All photos',
      eventPage: 'Event page',
    },
  },
  // extracted from https://travelx.bg/plovdiv/ by script (program, masterclasses, awards), not retyped
  program: {
    heading: { before: 'Program', em: '', after: '' },
    tablistLabel: 'Conference days',
    venueSuffix: ' · International Fair Plovdiv',
    // 15.12.2026: participant lines under a slot (only the confirmed ones are listed)
    participants: { moderator: 'Moderator:', panellists: 'Panellists:', panellist: 'Panellist:', speaker: 'Speaker:', speakers: 'Speakers:' },
    days: [
      {
        tab: 'Day 1',
        meta: 'Wednesday, 13 January 2027',
        // 21.12.2026: from Dragostina's speaker tracker, sheet "Website Info"; TBD seats and
        // unnamed representatives are left out until confirmed
        slots: [
          { time: '09:00 – 10:00', break: true, title: 'Registration & Welcome Reception' },
          {
            time: '10:00 – 10:45',
            title: 'Official Opening',
            desc: 'Official opening of TRAVEL X 2027 with representatives of the Ministry of Tourism, the Municipality of Plovdiv and TRAVEL X.',
            speakers: [
              { name: 'Ministry of Tourism' },
              { name: 'Kostadin Dimitrov', org: 'Mayor of Plovdiv' },
              { name: 'Andrey Lilov', org: 'URBO Studio' },
              { name: 'Preslav Bobev', org: 'IMG Connect' },
            ],
          },
          {
            time: '10:45 – 11:40',
            kind: 'Panel 1',
            panellists: [
              { name: 'Laura Sanchez', org: 'Expedia Group' },
              { name: 'Dinko Todorov', org: 'HotelsPoint' },
              { name: 'Andrey Lilov', org: 'URBO Studio' },
              { name: 'Neziha Mutlu Kahraman', org: 'San Sejour Ltd.' },
              { name: 'Stoilka Arsova', org: 'BORICA' },
            ],
            title: 'Can You Actually Buy Bulgaria?',
            desc: 'How easy is it for a traveller to combine a hotel, a winery visit, a cultural tour or an event in one trip? The panel looks at how easy Bulgarian offers are to discover, book and pay for.',
          },
          {
            time: '11:40 – 12:15',
            kind: 'Keynote',
            speaker: { name: 'Yuliana Yordanova', org: 'Municipality of Plovdiv' },
            title: 'Finding a Common Voice: The Identity of a Destination',
            desc: 'The Municipality of Plovdiv will present its new approach to city branding, supporting the tourism positioning and recognition of the destination.',
          },
          {
            time: '12:15 – 13:15',
            kind: 'Panel 2',
            panellists: [
              { name: 'Dr. Ilin Dimitrov', org: 'Minister of Tourism, Republic of Bulgaria' },
              { name: 'Dr. Daniela Stoeva', org: 'ABTTA / ECTAA' },
            ],
            title: 'The European Traveller Is Changing. Are We?',
            desc: 'Is the modern traveller changing? Their choices, spending, preferred markets, seasonality and booking patterns.',
          },
          { time: '13:15 – 14:30', break: true, title: 'Lunch break' },
          {
            time: '14:30 – 15:20',
            kind: 'Panel 3',
            moderator: { name: 'Krasimir Aleksandrov', org: 'Association of Higher Education Institutions Training Tourism Professionals' },
            panellists: [
              { name: 'Svetoslav Georgiev', org: 'Hotel.One' },
              { name: 'Georgi Penchev', org: 'World Bank' },
              { name: 'Martin Bakardzhiev', org: 'Visa' },
            ],
            title: 'The Data Language of a Destination: You Can’t Manage What You Don’t Measure',
            desc: 'Can tourism be managed effectively without a common data framework? The panel will explore how consistent data collection, comparable indicators and connected analysis can improve decisions and the development of the tourism product.',
          },
          {
            time: '15:20 – 16:00',
            kind: 'Panel 4',
            moderator: { name: 'Aleksandar Aleksiev', org: 'HotelsPoint' },
            panellists: [
              { name: 'Eng. Lyubozar Fratev', org: 'Plovdiv Tourism Council' },
              { name: 'Anton Penev', org: 'Municipal Enterprise “Tourism” – Visit Sofia' },
              { name: 'Anna Bozhkova', org: 'Arte Spa & Park Hotel / Kashmir Wellness & SPA Hotel' },
              { name: 'Amelia Gesheva', org: 'Bulgarian Museums Association' },
            ],
            title: 'The Potential Beyond Sun & Ski',
            desc: 'Which tourism verticals can become Bulgaria’s next growth engine, attract new audiences, extend the season and strengthen the country’s international competitiveness?',
          },
          { time: '16:00 – 16:20', break: true, title: 'Coffee & Networking' },
          {
            time: '16:20 – 17:20',
            kind: 'Panel 5',
            moderator: { name: 'Genoveva Hristova', org: 'Ligna Group' },
            panellists: [
              { name: 'Aleksandar Kovachev', org: 'RBI Sport Ltd.' },
              { name: 'Eleonora Mihova', org: 'Fest Team' },
              { name: 'Teodora Zhilkova', org: 'Bulgarian Convention Bureau' },
              { name: 'Kliment Yonchev', org: 'Aniventure Comic Con' },
            ],
            title: 'Events That Make Destinations',
            desc: 'Festivals, concerts, sports and cultural events as a driver of tourist flows, new audiences, a longer season and lasting recognition for destinations.',
          },
          { time: '19:30 – 00:00', break: true, title: 'Official Gala Dinner', desc: 'Venue to be announced.' },
        ],
      },
      {
        tab: 'Day 2',
        meta: 'Thursday, 14 January 2027',
        slots: [
          {
            time: '10:30 – 11:00',
            kind: 'Keynote',
            speaker: { name: 'Marina Begletsova', org: 'Booking.com' },
            title: 'Looking Ahead: The Future of Travel',
          },
          {
            time: '11:00 – 11:50',
            kind: 'Panel 6',
            moderator: { name: 'Iva Gatseva', org: 'Bulgarian Hotel Association' },
            panellists: [
              { name: 'Vladimir Kochanov', org: 'Radisson Hotel Plovdiv' },
              { name: 'Antoaneta Ignatova', org: 'Alexandria Club Hotels' },
              { name: 'Iveta Todorova', org: 'Albena AD' },
              { name: 'Dimitar Trendafilov', org: 'Clock Software' },
              { name: 'Teodora Arsova', org: 'Therma Numera' },
            ],
            title: 'More Than a Place to Stay',
            desc: 'Travellers increasingly expect more than accommodation. How are hotels, resorts, SPA and wellness concepts evolving into complete experiences that drive loyalty, longer stays and higher value?',
          },
          {
            time: '11:50 – 12:40',
            kind: 'Panel 7',
            moderator: { name: 'Yuliana Decheva', org: 'America for Bulgaria Foundation' },
            panellists: [
              { name: 'Milena Zheleva', org: 'Municipality of Stara Zagora' },
              { name: 'Plamen Panov', org: 'Municipality of Plovdiv' },
              { name: 'Vesna Baltina', org: 'Municipality of Burgas' },
              { name: 'Assoc. Prof. Dr. Petranka Nedelcheva', org: 'National Museum of History' },
            ],
            title: 'Places, Culture & Experiences Worth Travelling For',
            desc: 'Cultural heritage, iconic landmarks, the urban environment and authentic local experiences as a reason to travel in their own right.',
          },
          {
            time: '12:40 – 13:20',
            kind: 'Panel 8',
            moderator: { name: 'Dr. Daniela Stoeva', org: 'ABTTA / ECTAA' },
            panellists: [
              { name: 'Nina Chamova', org: 'Suntours / Wave Resort' },
              { name: 'Hristo Yanev', org: 'VisitBulgariaOn.com / MeOnTour.com' },
            ],
            title: 'Bulgaria: The View From Outside',
            desc: 'The role of tour operators, travel agents and international partners in positioning and selling Bulgaria abroad – and how the country can reach new audiences and generate stronger demand.',
          },
          { time: '13:20 – 14:30', break: true, title: 'Lunch break' },
          {
            time: '14:30 – 15:10',
            kind: 'Panel 9',
            moderator: { name: 'Elitsa Stoilova', org: 'Umni.bg' },
            panellists: [
              { name: 'Doncho Donchev', org: 'AI4BG' },
              { name: 'Shakir Ahmedov', org: 'OmniChannel' },
              { name: 'Petya Rusinova, PMP', org: 'Visa' },
              { name: 'Stefan Karapanchev', org: 'Anstea Synergy | Exely' },
            ],
            title: 'AI Is Changing Travel. How Does It Affect the Industry?',
            desc: 'AI already influences which destinations travellers discover, how they plan their trips and what they book. How can tourism businesses and the public sector stay visible and reach travellers when AI increasingly takes part in their choices?',
          },
          {
            time: '15:10 – 16:00',
            kind: 'Panel 10',
            moderator: { name: 'Chef Andrey Tokev' },
            panellists: [
              { name: 'Natalia Gadzheva', org: 'Dragomir Winery' },
              { name: 'Chef Hugues Boutin', org: 'Culinary Arts Institute (CAI) at Varna University of Management (VUM)' },
              { name: 'Kostadin Shankov', org: 'Filibeliyski Maystorlatsi Association' },
              { name: 'Julie Sloan', org: 'Gastronomy Tourism Consultant' },
            ],
            title: 'Flavours That Tell a Story',
            desc: 'How can food, wine and local culinary traditions become a recognisable part of Bulgaria’s identity and a powerful reason to discover the country through its regions, culture and people?',
          },
          { time: '16:00 – 16:20', break: true, title: 'Coffee & Networking' },
          {
            time: '16:20 – 17:00',
            kind: 'Panel 11',
            panellists: [
              { name: 'Krasimir Stavrev', org: 'Studio PUNKT' },
            ],
            title: 'Marketing panel – title to be announced',
          },
          { time: '19:00 – 00:00', break: true, title: 'Festive Cocktail & TravelX Excellence Awards' },
        ],
      },
      {
        tab: 'Day 3',
        meta: 'Friday, 15 January 2027',
        slots: [
          {
            time: '11:00 – 14:00',
            kind: 'Exclusive city tour',
            title: 'The Living City: A Journey Through the Ages',
            desc: 'An immersive exploration of Plovdiv’s history with an audio guide. Pre-registration required.',
          },
        ],
      },
    ],
  },
  masterclasses: {
    heading: { before: '', em: 'Master', after: 'classes' },
    dialog: { kicker: 'Masterclass', more: 'Learn more', close: 'Close', cta: 'Get your ticket' },
    // 01.12.2026: the first two masterclasses, text as supplied; no time yet, so the host is shown
    cards: [
      {
        // 22.12.2026: Stefan Karapanchev joins Anita Velinova (Dragostina). The card splits the host at the first
        // comma, so this shows one name per line, the company after the second, and the titles stay level
        host: 'Anita Velinova, Stefan Karapanchev, Exely',
        title: 'Everything Changes, Yet Nothing Really Does: The New Hotelier’s Playbook for Success in 2027',
        photo: 'masterclass-exely',
        desc: [
          'AI Search & Booking Era is here. Technology keeps developing and gives a lot of new opportunities.',
          'Shaping the Next Era of Hospitality.',
          'Guests, along with their habits & behaviors, have also changed. How to adapt to all the novelties and stay relevant & found? What remains key important in our work as hoteliers?',
          'The Path to the Next Era of Hospitality.',
        ],
      },
      {
        host: 'Hristo Yanev, VisitBulgariaOn.com',
        title: 'AI for the Seeker & the Storyteller',
        photo: 'masterclass-yanev',
        desc: [
          'Every great travel memory comes down to two people: the Seeker—a traveler looking for something real—and the Storyteller—the local guide, artisan, or operator who brings a place to life.',
          'For years, big algorithms favored big budgets, leaving small local experiences invisible. Today, AI is flipping that script. It gives the Seeker a hyper-personal compass to find hidden gems, while giving the Storyteller an intelligent back office to compete globally without losing their human touch.',
        ],
      },
      // 16.12.2026: the two Hotelbox masterclasses (titles only so far; no photo, so the gold X stays)
      {
        host: 'Dimo Zhelev, Hotelbox.bg',
        title: 'Ads Pulse: Is Advertising That Drives Direct Bookings an Alternative to Distribution on Booking?',
        desc: [],
      },
      {
        host: 'Desislava Dimova, Hotelbox.bg',
        title: 'Social Media Innovation for Hotels: Do Strategy, Experience and Data Matter More, or Can AI Already Do It All on Its Own?',
        desc: [],
      },
    ],
  },
  // nomination links are the original mailto URLs, encoding unchanged
  // The Awards page (2.3.0, /plovdiv/awards/): approved nominees with their votes, and the vote
  // popup. Category names are `awards.titles`. The privacy note is a draft for review before launch.
  awardsPage: {
    meta: {
      title: 'TravelX Awards 2027: vote for Bulgarian tourism | TravelX Conference Plovdiv',
      description: 'Vote in the TravelX Tourism Excellence Awards 2027: nine categories, from the culinary experience to the destination of the year. One vote per email address in each category.',
    },
    eyebrow: 'TravelX Conference 2027 · Plovdiv',
    title: { before: 'TravelX Awards ', em: '2027' },
    intro: 'Vote for the people, places and experiences shaping Bulgarian tourism. You have one vote in each of the nine categories.',
    // the homepage's award carousel, with this label on its cards: a card shows its nominees below
    cardButton: 'View nominees',
    cardLabel: 'View nominees: {title}',
    status: {
      open: 'Voting is open',
      closed: 'Voting has closed. Thank you for taking part.',
      notOpen: 'Voting has not opened yet. The nominees will appear here as soon as it does.',
      loading: 'Loading the nominees…',
      error: 'The nominees could not be loaded. Check your connection and try again.',
      stale: 'The latest vote counts could not be loaded. The numbers shown may be a little behind.',
      // shown when the server has stopped new votes after a failed safety check (2.3.0)
      suspended: 'Voting is temporarily unavailable while we carry out a technical check. Votes already cast are safe. The results shown are the last verified ones. Please try again later.',
      retry: 'Try again',
    },
    // the administrator's preview (only signed-in administrators see it, while the Awards are Off or Test)
    preview: {
      label: 'Administrator preview, not public.',
      test: 'Test mode: votes and nominations sent here go to test data only and never count.',
      off: 'The Awards are off: view only.',
    },
    empty: 'There are no nominees in this category yet.',
    // the nomination form below the nominees
    nominateHeading: 'Can’t find your favourite? Nominate them!',
    noLogo: 'No logo',
    votes: { one: 'vote', other: 'votes' },
    voteButton: 'Vote',
    voteLabel: 'Vote for {name}',
    closedButton: 'Voting closed',
    unavailableButton: 'Temporarily unavailable',
    dialog: {
      title: 'Confirm your vote',
      category: 'Category',
      nominee: 'Nominee',
      email: 'Your email address',
      emailPlaceholder: 'you@example.com',
      emailRequired: 'Enter your email address.',
      emailInvalid: 'Enter a valid email address in Latin letters, for example name@example.com.',
      // DRAFT for approval (19.12.2026): emails reach the organisers' Google Sheets spreadsheet
      privacy: 'We use your email address to make sure each person votes once per category. A nomination you made on the homepage counts as your vote in that category. Your vote and email address are stored on this website and in the TravelX organisers’ spreadsheet in Google Sheets. Your email is not shown publicly.',
      submit: 'Confirm vote',
      sending: 'Sending…',
      sent: 'Vote counted',
      close: 'Close',
      success: 'Thank you! Your vote for {name} has been counted.',
      duplicate: 'This email address has already been used in this category, for a vote or a nomination. Each email counts once per category.',
      rateLimited: 'Too many attempts from your network. Please try again in a few minutes.',
      rateLimitedWait: 'Too many attempts from your network. Please try again in {min} min.',
      invalidField: 'Please check your email address and try again.',
      notVotable: 'This nominee cannot receive votes at the moment. The list has been refreshed.',
      closed: 'Voting has closed.',
      origin: 'This page was opened from an address that cannot send votes. Please open',
      originLink: 'travelx.bg/plovdiv/awards',
      unavailable: 'Voting is not available right now. Please try again later.',
      error: 'A temporary server error. Please try again shortly.',
      network: 'No connection to the server. Check your internet connection and try again.',
    },
  },
  awards: {
    heading: { before: '', em: 'TravelX', after: ' Tourism Excellence Awards' },
    roledescription: 'carousel',
    label: 'Award categories',
    slideRoledescription: 'slide',
    slideLabels: [
      '1 of 9',
      '2 of 9',
      '3 of 9',
      '4 of 9',
      '5 of 9',
      '6 of 9',
      '7 of 9',
      '8 of 9',
      '9 of 9',
    ],
    prevLabel: 'Previous award',
    nextLabel: 'Next award',
    dotLabel: 'Award',
    // design change 11: screen-reader labels of the three group dots
    groupLabels: ['Awards 1 to 3', 'Awards 4 to 6', 'Awards 7 to 9'],
    // the gold label on every award card (shown in capitals, over the photo with `titles`)
    cardButton: 'Nominate now',
    // the designer's line breaks of each card title (the same words as `titles`, in the same
    // order), as on the original English artwork; a language without them wraps naturally
    cardLines: [
      ['Culinary', 'Experience', 'of the Year'],
      ['Cultural &', 'Heritage', 'Experience', 'of the Year'],
      ['Spa & Wellness', 'Experience', 'of the Year'],
      ['Wine Tourism', 'Experience of', 'the Year'],
      ['Alternative', 'Tourism', 'Experience', 'of the Year'],
      ['Sports', 'Tourism', 'Initiative', 'of the Year'],
      ['Most', 'Innovative', 'Municipality', 'in Tourism'],
      ['Destination', 'of the Year'],
      ['Event', 'Impact Award'],
    ],
    // design change 17 (voting prototype): award names for the test popup (the
    // card alt texts without "Nominate:") and the popup's interface text
    titles: [
      'Culinary Experience of the Year',
      'Cultural & Heritage Experience of the Year',
      'Spa & Wellness Experience of the Year',
      'Wine Tourism Experience of the Year',
      'Alternative Tourism Experience of the Year',
      'Sports Tourism Initiative of the Year',
      'Most Innovative Municipality in Tourism',
      'Destination of the Year',
      'Event Impact Award',
    ],
    // the award popup: a nomination form, sent through the WordPress plugin (backend/NOMINATIONS.md)
    vote: {
      close: 'Close',
      about: 'About this award',
      nominee: 'Who would you like to nominate?',
      nomineePlaceholder: 'Enter nominee name',
      nomineeLong: 'The name is too long: 150 characters at most.',
      nomineeRequired: 'Enter who you would like to nominate.',
      email: 'Your email address',
      emailPlaceholder: 'you@example.com',
      emailRequired: 'Enter your email address.',
      emailInvalid: 'Enter a valid email address in Latin letters, for example name@example.com.',
      submit: 'Submit Nomination',
      // sending and its outcomes (see AwardVoteDialog.jsx). The privacy note is a draft for review before launch.
      privacy: 'We ask for your email only to make sure each person nominates once per category, and to contact you about your nomination if needed. It is not shown publicly.',
      sending: 'Sending…',
      sent: 'Nomination sent',
      success: 'Thank you. Your nomination has been received.',
      duplicate: 'This email address has already been used for a nomination in this category.',
      // 2.2.11: each failure says what to do; the typed values always stay in the form
      rateLimited: 'Too many attempts from your network. Please try again in a few minutes.',
      rateLimitedWait: 'Too many attempts from your network. Please try again in {min} min.',
      invalidField: 'Please correct the marked field and send again.',
      invalid: 'The nomination could not be accepted. Please close the form, open it again and retry.',
      origin: 'This page was opened from an address that cannot send nominations. Please open',
      originLink: 'travelx.bg/plovdiv',
      unavailable: 'Nominations are temporarily unavailable. Please try again later.',
      error: 'A temporary server error. What you typed is kept in the form. Please try again shortly.',
      network: 'No connection to the server. Check your internet connection and try again. What you typed is kept.',
    },
    // design change 18: one description per award, in the order of `titles`.
    // The same temporary demo text for all nine for now; replace each one later.
    descriptions: Array.from({ length: 9 }, () =>
      'This award celebrates excellence, innovation and outstanding experiences in the tourism industry. Nominate the person, business or place you think deserves it.'),
    items: [
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Culinary%20Experience%20of%20the%20Year',
        alt: 'Nominate: Culinary Experience of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Cultural%20%26%20Heritage%20Experience%20of%20the%20Year',
        alt: 'Nominate: Cultural & Heritage Experience of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Spa%20%26%20Wellness%20Experience%20of%20the%20Year',
        alt: 'Nominate: Spa & Wellness Experience of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Wine%20Tourism%20Experience%20of%20the%20Year',
        alt: 'Nominate: Wine Tourism Experience of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Alternative%20Tourism%20Experience%20of%20the%20Year',
        alt: 'Nominate: Alternative Tourism Experience of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Sports%20Tourism%20Initiative%20of%20the%20Year',
        alt: 'Nominate: Sports Tourism Initiative of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Most%20Innovative%20Municipality%20in%20Tourism',
        alt: 'Nominate: Most Innovative Municipality in Tourism',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Destination%20of%20the%20Year',
        alt: 'Nominate: Destination of the Year',
      },
      {
        href: 'mailto:dragostina@urbostudio.com?subject=TravelX%20Awards%202027%20nomination%20%E2%80%94%20Event%20Impact%20Award',
        alt: 'Nominate: Event Impact Award',
      },
    ],
  },
  // extracted from https://travelx.bg/plovdiv/ by script (tickets, partners, promo), not retyped.
  // Prices and ticket URLs are the same in both languages: src/content/tickets.js
  tickets: {
    heading: { before: 'Get your ', em: 'ticket', after: ' now' },
    badge: 'Early bird',
    tiers: [
      {
        name: 'Standard Pass',
        sub: { before: 'The Travel', after: ' core program' },
        features: [
          { text: 'All panel discussions and strategic sessions' },
          { text: 'Keynote presentations and international case studies' },
          { text: 'Access to expert-led masterclasses' },
          { text: 'Networking with speakers & international partners' },
          { text: 'Coffee & snacks all day' },
          { text: 'Access to the partner and exhibition area' },
          // 03.12.2026: moved here from Premium
          { text: 'Festive cocktail & TravelX Excellence Awards' },
        ],
        cta: 'Get your ticket',
      },
      {
        name: 'Premium Pass',
        sub: { before: 'The full Travel', after: ' experience' },
        lead: 'Everything in the Standard Pass, plus:',
        features: [
          // 03.12.2026: the cocktail moved to Standard; Premium gets the gala dinner
          { text: 'Official Gala Dinner' },
          { text: 'The Living City exclusive tour: A journey through the ages', note: '(*registration in advance required)' },
        ],
        cta: 'Get your ticket',
      },
    ],
  },
  partners: { heading: { before: '', em: 'Partners', after: ' and sponsors' }, newTab: '(opens in a new tab)', groups: { media: 'Media partners', sponsors: 'Sponsors' } },
  // the approved acknowledgment, shown with the Ministry's official logo in the hero, above the
  // sponsors and in the footer; logoAlt describes the logo itself (its own words)
  support: {
    text: 'With the official support of the Ministry of Tourism',
    logoAlt: 'Republic of Bulgaria, Ministry of Tourism',
  },
  promo: {
    label: 'Plovdiv and TravelX 2027',
    imageAlt: 'The Roman theatre of Plovdiv',
    heading: 'Ancient city. Modern spirit. Perfect stage.',
    cta: 'Discover Plovdiv',
    text: 'Three days of ideas, connections and inspiration for anyone who believes in the power of tourism to build a better future.',
    closing: 'Be part of it.',
  },
  // extracted from https://travelx.bg/plovdiv/ by script (footer, mobile CTA), not retyped.
  // the cookie banner and its settings (2.2.3, src/components/layout/CookieConsent.jsx).
  // DRAFT for approval (01.12.2026): no controller named, no claim of legal compliance.
  cookies: {
    label: 'Cookies',
    // the slim bar's one line (the categories are explained in the settings panel)
    text: 'We use analytics and marketing cookies only with your consent.',
    policy: 'Cookie policy',
    acceptAll: 'Accept all',
    rejectAll: 'Reject all',
    settings: 'Settings',
    settingsTitle: 'Cookie settings',
    settingsText: 'Choose which cookies you allow. Analytics and marketing stay off until you turn them on.',
    save: 'Save choices',
    close: 'Close',
    on: 'On',
    always: 'Always on',
    categories: [
      { id: 'necessary', name: 'Strictly necessary', desc: 'Needed for the site to work and to remember your cookie choice. They cannot be turned off.' },
      { id: 'analytics', name: 'Analytics', desc: 'Help us understand how the site is used, for example which sections people look at, so we can improve it (Google Analytics through Google Tag Manager).' },
      { id: 'marketing', name: 'Marketing', desc: 'Let us measure TravelX advertising campaigns and show more relevant ads (for example Meta Pixel through Google Tag Manager).' },
    ],
  },
  // Contact details and legal URLs are the same in both languages: src/content/contacts.js
  footer: {
    contactHeading: 'Contact us',
    legalHeading: 'Terms of Use',
    cookieSettings: 'Cookie settings',
    legal: [
      'General terms and conditions',
      'Cookies',
      'Privacy Policy',
    ],
    organizedBy: 'Organized by',
    copyright: [
      { text: '© 2026 Powered by ' },
      { bold: 'URBO Studio' },
      { text: '. Web Design & Creative: ' },
      { bold: 'URBO Studio' },
      { text: '. All rights reserved.' },
    ],
  },
  mobileCta: { label: 'Get your ticket · from 49 EUR' },
}
