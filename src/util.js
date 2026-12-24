const icons = require('./icons.json');

const TYPES = { residential: 'Residential', commercial: 'Commercial', renovation: 'Renovation', architectural: 'Architectural' };
const PROJECT_STATUS = { ongoing: 'Ongoing', completed: 'Completed' };
const ENQUIRY_STATUS = { new: 'New', visit: 'Site visit', quote: 'Quote sent', won: 'Won', lost: 'Lost' };
const SOURCES = { form: 'Form', calculator: 'Calculator', whatsapp: 'WhatsApp', call: 'Call' };
const START_TIMES = ['Turant', 'Next 3 months', '3–6 months', '6 months ke baad', 'Abhi sirf jaankari chahiye'];
const SERVICE_ICONS = ['house', 'building-2', 'hammer', 'drafting-compass', 'paint-roller', 'wrench', 'ruler', 'brick-wall', 'construction', 'hard-hat',
  'clipboard-list', 'camera', 'timer', 'shield-check', 'star', 'key-round', 'users'];

const icon = (name, cls = '') => (icons[name]
  ? `<svg class="ic ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name]}</svg>`
  : '');

const inr = (n) => `₹${Math.round(n).toLocaleString('en-IN')}`;
const inrShort = (n) => {
  if (n >= 1e7) return `₹${+(n / 1e7).toFixed(2)} Cr`;
  if (n >= 1e5) return `₹${+(n / 1e5).toFixed(1)} L`;
  return inr(n);
};
const lines = (text) => String(text || '').split('\n').map((l) => l.trim()).filter(Boolean);
const floorsLabel = (n) => (n === 1 ? 'G (1 floor)' : `G+${n - 1} (${n} floors)`);
const slugify = (text) => String(text).toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60);
const text = (value, max = 200) => (typeof value === 'string' ? value : '').replace(/\r\n/g, '\n').trim().slice(0, max);
const digits = (value) => String(value || '').replace(/\D/g, '');

/** Ten-digit Indian mobile number, or '' when the input is not one. */
function mobile(value) {
  const d = digits(value).replace(/^(?:0091|91|0)(?=\d{10}$)/, '');
  return /^[6-9]\d{9}$/.test(d) ? d : '';
}

const wa = (number, message) => `https://wa.me/${digits(number)}${message ? `?text=${encodeURIComponent(message)}` : ''}`;
const tel = (phone) => `tel:+91${digits(phone).slice(-10)}`;

const dateFmt = new Intl.DateTimeFormat('en-IN', { timeZone: 'Asia/Kolkata', day: 'numeric', month: 'short', year: 'numeric' });
const timeFmt = new Intl.DateTimeFormat('en-IN', { timeZone: 'Asia/Kolkata', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
const date = (iso) => (iso ? dateFmt.format(new Date(iso.length === 10 ? `${iso}T00:00:00+05:30` : iso)) : '');
const dateTime = (iso) => timeFmt.format(new Date(iso));
/** Today in Hisar as YYYY-MM-DD. */
const today = () => new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 10);
/** The UTC instant at which an Indian calendar day starts. */
const istStart = (day) => new Date(`${day}T00:00:00+05:30`).toISOString();

function projectMeta(p, withLocation = true) {
  return [withLocation && p.location, TYPES[p.type] || p.type, p.floors, p.built_up].filter(Boolean).join(' · ');
}

module.exports = {
  TYPES, PROJECT_STATUS, ENQUIRY_STATUS, SOURCES, START_TIMES, SERVICE_ICONS,
  icon, inr, inrShort, lines, floorsLabel, slugify, text, digits, mobile, wa, tel, date, dateTime, today, istStart, projectMeta,
};
