const { db, getSetting, setSetting } = require('./db');
const { hashPassword } = require('./auth');
const config = require('./config');

const img = (name) => `/img/seed/${name}.webp`;

const company = {
  name: 'Vaani Builders',
  founder: 'Aman Kathuria',
  phone: '90517-00003',
  whatsapp: '919051700003',
  email: 'vaanibuilders0013@gmail.com',
  address: '287/13, Patharo Wali Gali, Dogran Mohalla, Hisar',
  officeShort: 'Dogran Mohalla, Hisar',
  mapQuery: 'Dogran Mohalla, Hisar, Haryana',
  tagline: 'Quality Construction You Can Trust — Hisar.',
  metaDescription: 'Hisar me residential aur commercial construction, renovation aur architectural design. Free site visit aur estimate.',
};

const calculator = { basementRate: 0, liftCost: 0, rateNote: 'Rates approx hain. Final rate site visit ke baad likhit me milega.' };

const content = {
  hero: {
    eyebrow: 'Hisar · Construction company',
    title: 'Building Dreams… Together',
    text: 'Residential aur commercial construction, renovation aur architectural design — ek hi team, ek hi zimmedari. Naksha se chaabi tak.',
    mobileText: 'Hisar · naksha se chaabi tak',
    image: img('hero'),
  },
  stats: [
    { value: '50+', label: 'Projects delivered' },
    { value: '10+', label: 'Years experience' },
    { value: '4', label: 'Core services' },
    { value: '100%', label: 'Transparent billing' },
  ],
  services: { eyebrow: 'Our services', title: 'Ek company, poora construction' },
  why: {
    eyebrow: 'Why Vaani Builders',
    title: 'Quality Construction You Can Trust',
    items: [
      { icon: 'brick-wall', title: 'Branded material', text: 'Cement, sariya, wiring — brand aur grade likh kar' },
      { icon: 'clipboard-list', title: 'Fixed rate per sq ft', text: 'Package me kya shaamil hai, pehle se clear' },
      { icon: 'camera', title: 'Weekly site updates', text: 'Photos + progress WhatsApp par' },
      { icon: 'timer', title: 'On-time handover', text: 'Stage-wise timeline aur payment' },
    ],
    photos: [img('site-work'), img('architect'), img('blueprint'), img('living-room')],
  },
  process: {
    eyebrow: 'How we work',
    title: '5 steps me aapka ghar',
    steps: [
      { title: 'Consultation', text: 'Site visit, zaroorat aur budget' },
      { title: 'Design', text: 'Naksha, 3D elevation, estimate' },
      { title: 'Agreement', text: 'Package, timeline, payment stages' },
      { title: 'Construction', text: 'Foundation se finishing tak' },
      { title: 'Handover', text: 'Final inspection aur chaabi' },
    ],
  },
  projects: { eyebrow: 'Our projects', title: 'Kaam jo bolta hai' },
  cta: { title: 'Apna ghar banwana hai?', text: 'Free site visit aur estimate — Aman Kathuria se baat karein' },
  about: {
    title: 'Hisar ki bharosemand construction company',
    text: 'Vaani Builders ghar, dukaan aur commercial buildings banata hai — design, approval, construction aur finishing ek hi chhat ke neeche. Hamara focus: achha material, saaf hisaab aur waqt par kaam.',
    image: img('kathuria-residence'),
    values: [
      { title: 'Mission', text: 'Har parivar ko mazboot, sundar aur budget me ghar' },
      { title: 'Vision', text: 'Hisar aur aas-paas ki sabse bharosemand builder team' },
      { title: 'Quality', text: 'IS-grade material, stage-wise checks' },
      { title: 'Transparency', text: 'Rate, material list aur payment pehle se likhit' },
    ],
  },
  team: [
    { name: 'Aman Kathuria', role: 'Founder · site & client', icon: '', photo: '' },
    { name: 'Architect', role: 'Naksha & 3D', icon: 'drafting-compass', photo: '' },
    { name: 'Site engineers', role: 'Quality & supervision', icon: 'construction', photo: '' },
    { name: 'Skilled team', role: 'Mason, steel, electric, plumbing', icon: 'hard-hat', photo: '' },
  ],
};

const services = [
  {
    slug: 'residential', title: 'Residential Construction', icon: 'house', image: img('house-white'), banner: img('modern-villa'), show_packages: 1,
    short: 'Kothi, independent floors aur villas — naksha se chaabi tak.',
    description: 'Kothi, independent floor ya villa — plot ki jaanch, naksha, structure design, approval, construction aur finishing. Aap ek hi team se baat karte hain.',
    includes: ['Soil test & site layout', 'Architectural naksha + 3D', 'Structural design', 'Map approval support', 'Civil work (RCC, brick)', 'Electrical & plumbing', 'Flooring, paint, POP', 'Final cleaning & handover'],
    photos: ['site-work', 'blueprint', 'living-hall', 'kitchen'],
  },
  {
    slug: 'commercial', title: 'Commercial Construction', icon: 'building-2', image: img('commercial-frame'), banner: img('banner-commercial'), show_packages: 0,
    short: 'Shops, showroom, offices aur complexes — time aur budget me.',
    description: 'Dukaan, showroom, office ya poora complex — layout planning se lekar structure, services aur finishing tak. Kaam stage-wise timeline par chalta hai.',
    includes: ['Site survey & soil test', 'Shop / office layout planning', 'Structural design', 'Map approval support', 'RCC frame & brickwork', 'Electrical & plumbing', 'Front elevation & flooring', 'Final inspection & handover'],
    photos: ['commercial-frame', 'office-tower', 'site-work', 'blueprint'],
  },
  {
    slug: 'renovation', title: 'Renovation & Remodeling', icon: 'hammer', image: img('kitchen'), banner: img('banner-renovation'), show_packages: 0,
    short: 'Purane ghar ko naya — kitchen, bathroom, flooring, extension.',
    description: 'Purane ghar ya dukaan ko naya roop — kitchen, bathroom, flooring, extra kamra ya poori renovation. Pehle site dekhte hain, phir likhit estimate dete hain.',
    includes: ['Site inspection & estimate', 'Kitchen remodeling', 'Bathroom renovation', 'Flooring & tiles', 'Extra room / floor extension', 'Electrical & plumbing upgrade', 'Paint, POP & false ceiling', 'Cleaning & handover'],
    photos: ['kitchen', 'living-room', 'living-hall', 'house-white'],
  },
  {
    slug: 'architectural', title: 'Architectural Solutions', icon: 'drafting-compass', image: img('architect'), banner: img('banner-architecture'), show_packages: 0,
    short: 'Naksha, 3D elevation, structure design aur approvals.',
    description: 'Construction se pehle poori planning — aapke plot aur budget ke hisaab se naksha, 3D elevation, structure design aur approval me madad.',
    includes: ['Plot measurement', '2D floor plan (naksha)', '3D elevation', 'Structure design', 'Electrical & plumbing drawings', 'Map approval support', 'Material quantity estimate', 'Site guidance'],
    photos: ['architect', 'blueprint', 'kathuria-residence', 'modern-villa'],
  },
];

const packages = [
  { name: 'Basic', rate: 1650, popular: 0, features: ['M-sand + OPC 43 cement', 'Fe-500 TMT', 'Vitrified tiles ₹45/sq ft', 'Standard sanitary'] },
  { name: 'Standard', rate: 1950, popular: 1, features: ['OPC 53 cement', 'Fe-550D TMT', 'Tiles ₹65/sq ft + granite stairs', 'ISI branded sanitary & fittings'] },
  { name: 'Premium', rate: 2350, popular: 0, features: ['Premium brand cement & TMT', 'Italian / large-format tiles', 'Modular kitchen + false ceiling', 'Designer elevation & lighting'] },
];

const projects = [
  {
    slug: 'kathuria-residence', name: 'Kathuria Residence', type: 'residential', location: 'Sector 14, Hisar', floors: 'G+1', built_up: '3,200 sq ft',
    package: 'Standard', duration: '11 months', status: 'completed', completed_on: 'Oct 2026', show_home: 1,
    timeline: ['Foundation | Month 1–2', 'Structure (RCC) | Month 3–6', 'Brickwork & MEP | Month 6–8', 'Finishing | Month 9–11'],
    photos: ['kathuria-residence', 'living-room', 'kitchen', 'living-hall', 'site-work'],
  },
  { slug: 'modern-villa', name: 'Modern Villa', type: 'residential', location: 'Urban Estate II', floors: 'G+2', built_up: '4,500 sq ft', status: 'completed', show_home: 1, photos: ['modern-villa'] },
  { slug: 'commercial-complex', name: 'Commercial Complex', type: 'commercial', location: 'Delhi Road', floors: '', built_up: '12 shops', status: 'ongoing', show_home: 1, photos: ['commercial-frame'] },
  { slug: 'family-home', name: 'Family Home', type: 'residential', location: 'Model Town', floors: 'G+1', built_up: '2,400 sq ft', status: 'completed', show_home: 0, photos: ['house-white'] },
  { slug: 'kitchen-remodel', name: 'Kitchen Remodel', type: 'renovation', location: 'PLA', floors: '', built_up: '220 sq ft', status: 'completed', show_home: 0, photos: ['kitchen'] },
  { slug: 'office-block', name: 'Office Block', type: 'commercial', location: 'Rajgarh Road', floors: 'G+3', built_up: '', status: 'ongoing', show_home: 0, photos: ['office-tower'] },
];

const seedContent = db.transaction(() => {
  setSetting('company', company);
  setSetting('calculator', calculator);
  setSetting('content', content);
  // Search engines stay blocked until the sample projects and rates are replaced.
  setSetting('site', { indexable: false });

  const addService = db.prepare(`INSERT INTO services (slug,title,short,description,includes,icon,image,banner,photos,show_packages,sort)
    VALUES (@slug,@title,@short,@description,@includes,@icon,@image,@banner,@photos,@show_packages,@sort)`);
  services.forEach((s, i) => addService.run({ ...s, includes: s.includes.join('\n'), photos: JSON.stringify(s.photos.map(img)), sort: i }));

  const addPackage = db.prepare('INSERT INTO packages (name,rate,features,popular,sort) VALUES (@name,@rate,@features,@popular,@sort)');
  packages.forEach((p, i) => addPackage.run({ ...p, features: p.features.join('\n'), sort: i }));

  const addProject = db.prepare(`INSERT INTO projects (slug,name,type,location,floors,built_up,package,duration,status,completed_on,timeline,photos,show_home,sort)
    VALUES (@slug,@name,@type,@location,@floors,@built_up,@package,@duration,@status,@completed_on,@timeline,@photos,@show_home,@sort)`);
  projects.forEach((p, i) => addProject.run({
    package: '', duration: '', completed_on: '', ...p,
    timeline: (p.timeline || []).join('\n'), photos: JSON.stringify(p.photos.map(img)), sort: i,
  }));

  const addMedia = db.prepare('INSERT OR IGNORE INTO media (url, created_at) VALUES (?, ?)');
  ['hero', 'kathuria-residence', 'modern-villa', 'house-white', 'commercial-frame', 'office-tower', 'kitchen', 'living-room', 'living-hall',
    'architect', 'blueprint', 'site-work', 'banner-commercial', 'banner-renovation', 'banner-architecture']
    .forEach((name) => addMedia.run(img(name), new Date().toISOString()));

  // Enquiry numbers start at EQ-101.
  db.prepare("INSERT INTO sqlite_sequence (name, seq) VALUES ('enquiries', 100)").run();
});

module.exports = function seed() {
  if (!getSetting('company')) seedContent();
  if (!db.prepare('SELECT 1 FROM users').get()) {
    if (config.adminPassword.length >= 8) {
      db.prepare('INSERT INTO users (username, password) VALUES (?, ?)').run(config.adminUsername, hashPassword(config.adminPassword));
    } else {
      console.warn('No admin user yet. Set ADMIN_PASSWORD (8+ characters) and restart to create one.');
    }
  }
};
module.exports.defaults = { company, calculator, content };
