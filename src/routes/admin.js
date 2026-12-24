const express = require('express');
const multer = require('multer');
const { rateLimit } = require('express-rate-limit');
const { db, getSetting, setSetting } = require('../db');
const auth = require('../auth');
const u = require('../util');
const enquiries = require('../enquiries');
const images = require('../images');
const notify = require('../notify');

const router = express.Router();
const upload = multer({ storage: multer.memoryStorage(), limits: { fileSize: 15 * 1024 * 1024, files: 1 } });
const all = (sql, ...args) => db.prepare(sql).all(...args);
const get = (sql, ...args) => db.prepare(sql).get(...args);
const run = (sql, ...args) => db.prepare(sql).run(...args);

const MESSAGES = {
  saved: 'Save ho gaya.', added: 'Jud gaya.', deleted: 'Hata diya.', password: 'Password badal gaya. Doosre devices se logout ho gaya.',
};

router.use((req, res, next) => {
  res.set({ 'Cache-Control': 'no-store', 'X-Robots-Tag': 'noindex' });
  next();
});

// ---------- Login ----------
const loginLimit = rateLimit({
  windowMs: 15 * 60 * 1000, limit: 10, skipSuccessfulRequests: true, requestWasSuccessful: (req, res) => res.statusCode < 400,
  handler: (req, res) => res.status(429).render('admin/login', { error: 'Bahut baar galat login hua. 15 minute baad try karein.', username: '' }),
});
router.get('/login', (req, res) => (auth.currentSession(req) ? res.redirect('/admin') : res.render('admin/login', { error: '', username: '' })));
router.post('/login', loginLimit, (req, res) => {
  const body = req.body || {};
  const username = u.text(body.username, 60);
  const password = typeof body.password === 'string' ? body.password.slice(0, 200) : '';
  if (auth.login(req, res, username, password)) return res.redirect(303, '/admin');
  return res.status(401).render('admin/login', { error: 'Username ya password galat hai.', username });
});

router.use(auth.requireAdmin);
router.use((req, res, next) => {
  Object.assign(res.locals, {
    csrf: req.session.csrf,
    username: req.session.username,
    company: getSetting('company'),
    newCount: get("SELECT COUNT(*) n FROM enquiries WHERE status = 'new'").n,
    flash: MESSAGES[req.query.ok] || '',
    error: '',
  });
  next();
});

// Uploads carry the CSRF token in a header, so the check can run before the file is read.
router.post('/media', auth.requireCsrf, upload.single('photo'), async (req, res) => {
  if (!req.file) return res.status(400).json({ error: 'Photo nahi mili.' });
  return res.json(await images.store(req.file.buffer));
});
router.use(auth.requireCsrf);

router.post('/logout', (req, res) => { auth.logout(req, res); res.redirect(303, '/admin/login'); });

// ---------- Input helpers ----------
const oneOf = (value, allowed, fallback) => (Object.hasOwn(allowed, String(value)) ? String(value) : fallback);
const day = (value) => (/^\d{4}-\d{2}-\d{2}$/.test(value || '') && !Number.isNaN(Date.parse(value)) ? value : '');
const amount = (value) => { const n = Math.round(Number(String(value || '').replace(/[,₹\s]/g, ''))); return Number.isFinite(n) && n > 0 && n < 1e12 ? n : 0; };
const toList = (value) => (Array.isArray(value) ? value : value && typeof value === 'object' ? Object.values(value) : value ? [value] : []);
const isPhoto = (url) => typeof url === 'string' && Boolean(get('SELECT 1 FROM media WHERE url = ?', url));
const photoList = (value, max = 24) => [...new Set(toList(value))].filter(isPhoto).slice(0, max);
const photo = (value) => (isPhoto(toList(value)[0]) ? toList(value)[0] : '');

function uniqueSlug(table, name, id) {
  const base = u.slugify(name) || 'item';
  let slug = base;
  for (let n = 2; get(`SELECT 1 FROM ${table} WHERE slug = ? AND id <> ?`, slug, id || 0); n += 1) slug = `${base}-${n}`;
  return slug;
}

// ---------- Dashboard ----------
router.get('/', (req, res) => {
  const today = u.today();
  const month = u.istStart(`${today.slice(0, 7)}-01`);
  const counts = Object.fromEntries(all('SELECT status, COUNT(*) n FROM enquiries WHERE created_at >= ? GROUP BY status', month).map((r) => [r.status, r.n]));
  res.render('admin/dashboard', {
    title: 'Dashboard', nav: 'dashboard', today,
    month: new Date().toLocaleString('en-IN', { month: 'short', timeZone: 'Asia/Kolkata' }),
    counts, total: Object.values(counts).reduce((a, b) => a + b, 0),
    week: get('SELECT COUNT(*) n FROM enquiries WHERE created_at >= ?', new Date(Date.now() - 7 * 864e5).toISOString()).n,
    wonValue: get("SELECT COALESCE(SUM(value), 0) n FROM enquiries WHERE status = 'won' AND created_at >= ?", month).n,
    recent: all('SELECT * FROM enquiries ORDER BY id DESC LIMIT 8'),
    due: all("SELECT * FROM enquiries WHERE follow_up <> '' AND follow_up <= ? AND status NOT IN ('won','lost') ORDER BY follow_up LIMIT 8", today),
    packages: all('SELECT * FROM packages ORDER BY sort, id'),
    projects: all('SELECT id, name, status FROM projects ORDER BY id DESC LIMIT 4'),
  });
});

// ---------- Enquiries ----------
function enquiryFilter(query) {
  const status = oneOf(query.status, u.ENQUIRY_STATUS, '');
  const q = u.text(query.q, 60);
  const where = [];
  const args = [];
  if (status) { where.push('status = ?'); args.push(status); }
  if (q) {
    const like = `%${q.replace(/[\\%_]/g, '\\$&')}%`;
    where.push("(name LIKE ? ESCAPE '\\' OR mobile LIKE ? ESCAPE '\\' OR location LIKE ? ESCAPE '\\' OR 'EQ-' || id LIKE ? ESCAPE '\\')");
    args.push(like, like, like, like);
  }
  return { status, q, sql: where.length ? `WHERE ${where.join(' AND ')}` : '', args };
}

const PAGE = 40;
router.get('/enquiries', (req, res) => {
  const f = enquiryFilter(req.query);
  const total = get(`SELECT COUNT(*) n FROM enquiries ${f.sql}`, ...f.args).n;
  const pages = Math.max(1, Math.ceil(total / PAGE));
  const page = Math.min(pages, Math.max(1, Math.floor(Number(req.query.page)) || 1));
  res.render('admin/enquiries', {
    title: 'Enquiries', nav: 'enquiries', status: f.status, q: f.q, total, page, pages,
    rows: all(`SELECT * FROM enquiries ${f.sql} ORDER BY id DESC LIMIT ? OFFSET ?`, ...f.args, PAGE, (page - 1) * PAGE),
  });
});

router.get('/enquiries.csv', (req, res) => {
  const f = enquiryFilter(req.query);
  // A leading quote stops Excel from running text such as "=cmd" as a formula.
  const cell = (value) => { const s = String(value ?? ''); return `"${(/^[=+\-@\t\r]/.test(s) ? `'${s}` : s).replace(/"/g, '""')}"`; };
  const head = ['ID', 'Date', 'Name', 'Mobile', 'Service', 'Location', 'Size', 'Start time', 'Message', 'Source', 'Calculator', 'Estimate', 'Status', 'Visit date', 'Follow-up', 'Value'];
  const rows = all(`SELECT * FROM enquiries ${f.sql} ORDER BY id DESC`, ...f.args).map((e) => [`EQ-${e.id}`, u.date(e.created_at), e.name, e.mobile, e.service, e.location, e.size,
    e.start_time, e.message, u.SOURCES[e.source], e.calc, e.estimate, u.ENQUIRY_STATUS[e.status], e.visit_date, e.follow_up, e.value]);
  res.attachment(`vaani-enquiries-${u.today()}.csv`).type('text/csv').send(`\ufeff${[head, ...rows].map((r) => r.map(cell).join(',')).join('\r\n')}`);
});

const blankEnquiry = { name: '', mobile: '', service: '', location: '', size: '', message: '', source: 'call' };
const serviceTitles = () => all('SELECT title FROM services ORDER BY sort, id').map((s) => s.title);
router.get('/enquiries/new', (req, res) => res.render('admin/enquiry-new', { title: 'Nayi enquiry', nav: 'enquiries', form: blankEnquiry, services: serviceTitles() }));
router.post('/enquiries/new', (req, res) => {
  const b = req.body;
  const form = {
    name: u.text(b.name, 80), mobile: u.text(b.mobile, 20), service: u.text(b.service, 80), location: u.text(b.location, 120),
    size: u.text(b.size, 60), message: u.text(b.message, 1500), source: oneOf(b.source, u.SOURCES, 'call'),
  };
  const mobile = u.mobile(form.mobile);
  if (!form.name || !mobile) {
    return res.status(422).render('admin/enquiry-new', { title: 'Nayi enquiry', nav: 'enquiries', form, services: serviceTitles(), error: 'Naam aur 10 digit ka mobile number zaroori hai.' });
  }
  const { id } = enquiries.create({ ...form, mobile });
  return res.redirect(303, `/admin/enquiries/${id}?ok=added`);
});

router.param('eid', (req, res, next, id) => {
  req.enquiry = get('SELECT * FROM enquiries WHERE id = ?', Number(id) || 0);
  next(req.enquiry ? undefined : Object.assign(new Error('Not found'), { status: 404 }));
});
router.get('/enquiries/:eid', (req, res) => res.render('admin/enquiry', {
  title: `EQ-${req.enquiry.id}`, nav: 'enquiries', e: req.enquiry, notes: all('SELECT * FROM enquiry_notes WHERE enquiry_id = ? ORDER BY id DESC', req.enquiry.id),
}));
router.post('/enquiries/:eid', (req, res) => {
  const { id } = req.enquiry;
  const b = req.body;
  const note = u.text(b.note, 1000);
  db.transaction(() => {
    run('UPDATE enquiries SET status = ?, visit_date = ?, follow_up = ?, value = ? WHERE id = ?',
      oneOf(b.status, u.ENQUIRY_STATUS, req.enquiry.status), day(b.visit_date), day(b.follow_up), amount(b.value) || null, id);
    if (note) run('INSERT INTO enquiry_notes (enquiry_id, body, created_at) VALUES (?, ?, ?)', id, note, new Date().toISOString());
  })();
  res.redirect(303, `/admin/enquiries/${id}?ok=saved`);
});
router.post('/enquiries/:eid/delete', (req, res) => {
  run('DELETE FROM enquiries WHERE id = ?', req.enquiry.id);
  res.redirect(303, '/admin/enquiries?ok=deleted');
});

// ---------- Projects ----------
const packageNames = () => all('SELECT name FROM packages ORDER BY sort, id').map((p) => p.name);
router.get('/projects', (req, res) => res.render('admin/projects', {
  title: 'Projects', nav: 'projects', projects: all('SELECT * FROM projects ORDER BY sort, id DESC').map((p) => ({ ...p, photos: JSON.parse(p.photos) })),
}));
const blankProject = {
  name: '', type: 'residential', location: '', floors: '', built_up: '', package: '', duration: '', status: 'ongoing', completed_on: '', description: '', timeline: '', photos: [], show_home: 0, sort: 0,
};
const projectForm = (res, project, extra = {}) => res.render('admin/project', { title: project.id ? project.name : 'Naya project', nav: 'projects', p: project, packages: packageNames(), ...extra });
router.get('/projects/new', (req, res) => projectForm(res, blankProject));

router.param('pid', (req, res, next, id) => {
  const row = get('SELECT * FROM projects WHERE id = ?', Number(id) || 0);
  req.project = row && { ...row, photos: JSON.parse(row.photos) };
  next(row ? undefined : Object.assign(new Error('Not found'), { status: 404 }));
});
router.get('/projects/:pid', (req, res) => projectForm(res, req.project));

function readProject(b) {
  return {
    name: u.text(b.name, 100), type: oneOf(b.type, u.TYPES, 'residential'), location: u.text(b.location, 120), floors: u.text(b.floors, 30), built_up: u.text(b.built_up, 60),
    package: u.text(b.package, 60), duration: u.text(b.duration, 60), status: oneOf(b.status, u.PROJECT_STATUS, 'ongoing'), completed_on: u.text(b.completed_on, 40),
    description: u.text(b.description, 3000), timeline: u.text(b.timeline, 2000), photos: photoList(b.photos), show_home: b.show_home === '1' ? 1 : 0,
    sort: Math.max(0, Math.min(9999, Math.round(Number(b.sort)) || 0)),
  };
}
const PROJECT_FIELDS = Object.keys(blankProject);
router.post('/projects/new', (req, res) => {
  const p = readProject(req.body);
  if (!p.name) return res.status(422) && projectForm(res, p, { error: 'Project ka naam likhein.' });
  const { lastInsertRowid } = db.prepare(`INSERT INTO projects (slug, ${PROJECT_FIELDS.join(',')}) VALUES (@slug, ${PROJECT_FIELDS.map((f) => `@${f}`).join(',')})`)
    .run({ ...p, photos: JSON.stringify(p.photos), slug: uniqueSlug('projects', p.name) });
  return res.redirect(303, `/admin/projects/${lastInsertRowid}?ok=added`);
});
router.post('/projects/:pid', (req, res) => {
  const p = readProject(req.body);
  const { id } = req.project;
  if (!p.name) return res.status(422) && projectForm(res, { ...p, id, slug: req.project.slug }, { error: 'Project ka naam likhein.' });
  const slug = p.name === req.project.name ? req.project.slug : uniqueSlug('projects', p.name, id);
  db.prepare(`UPDATE projects SET slug = @slug, ${PROJECT_FIELDS.map((f) => `${f} = @${f}`).join(', ')} WHERE id = @id`).run({ ...p, photos: JSON.stringify(p.photos), slug, id });
  return res.redirect(303, `/admin/projects/${id}?ok=saved`);
});
router.post('/projects/:pid/delete', (req, res) => {
  run('DELETE FROM projects WHERE id = ?', req.project.id);
  res.redirect(303, '/admin/projects?ok=deleted');
});

// ---------- Gallery ----------
const media = () => all('SELECT * FROM media ORDER BY id DESC');
router.get('/media.json', (req, res) => res.json(media()));
router.get('/gallery', (req, res) => res.render('admin/gallery', { title: 'Gallery', nav: 'gallery', media: media().map((m) => ({ ...m, used: images.usedIn(m.url) })) }));
router.post('/media/:id/delete', async (req, res) => {
  const item = get('SELECT * FROM media WHERE id = ?', Number(req.params.id) || 0);
  // A photo that is in use stays, otherwise the public page would show a broken image.
  if (item && !images.usedIn(item.url).length) await images.remove(item);
  res.redirect(303, '/admin/gallery?ok=deleted');
});

// ---------- Rates ----------
router.get('/rates', (req, res) => res.render('admin/rates', { title: 'Cost rates', nav: 'rates', packages: all('SELECT * FROM packages ORDER BY sort, id'), calc: getSetting('calculator') }));
router.post('/rates', (req, res) => {
  const rows = toList(req.body.packages).filter((p) => p && typeof p === 'object')
    .map((p) => ({ id: Number(p.id) || 0, name: u.text(p.name, 40), rate: amount(p.rate), features: u.text(p.features, 1500) }));
  const popular = String(req.body.popular);
  const back = req.body.from === 'dashboard' ? '/admin' : '/admin/rates';
  if (rows.some((p) => (p.name && !p.rate) || (p.id && !p.name))) {
    return res.status(422).render('admin/rates', {
      title: 'Cost rates', nav: 'rates', packages: all('SELECT * FROM packages ORDER BY sort, id'), calc: getSetting('calculator'), error: 'Har package ka naam aur rate zaroori hai. Kuch save nahi hua.',
    });
  }
  db.transaction(() => {
    if (req.body.from === 'dashboard') {
      rows.forEach((p) => run('UPDATE packages SET rate = ? WHERE id = ?', p.rate, p.id));
      return;
    }
    rows.forEach((p, i) => {
      const isPopular = popular === String(i) ? 1 : 0;
      if (p.id) run('UPDATE packages SET name = ?, rate = ?, features = ?, popular = ?, sort = ? WHERE id = ?', p.name, p.rate, p.features, isPopular, i, p.id);
      else if (p.name) run('INSERT INTO packages (name, rate, features, popular, sort) VALUES (?, ?, ?, ?, ?)', p.name, p.rate, p.features, isPopular, i);
    });
    setSetting('calculator', { basementRate: amount(req.body.basementRate), liftCost: amount(req.body.liftCost), rateNote: u.text(req.body.rateNote, 300) });
  })();
  return res.redirect(303, `${back}?ok=saved`);
});
router.post('/packages/:id/delete', (req, res) => {
  // The calculator needs at least one package.
  if (get('SELECT COUNT(*) n FROM packages').n > 1) run('DELETE FROM packages WHERE id = ?', Number(req.params.id) || 0);
  res.redirect(303, '/admin/rates?ok=deleted');
});

// ---------- Services ----------
router.get('/services', (req, res) => res.render('admin/services', { title: 'Services', nav: 'services', services: all('SELECT * FROM services ORDER BY sort, id') }));
const blankService = { title: '', short: '', description: '', includes: '', icon: 'house', image: '', banner: '', photos: [], show_packages: 0, active: 1, sort: 0 };
const SERVICE_FIELDS = Object.keys(blankService);
const serviceForm = (res, s, extra = {}) => res.render('admin/service', { title: s.id ? s.title : 'Nayi service', nav: 'services', s, ...extra });
router.get('/services/new', (req, res) => serviceForm(res, blankService));
router.param('sid', (req, res, next, id) => {
  const row = get('SELECT * FROM services WHERE id = ?', Number(id) || 0);
  req.service = row && { ...row, photos: JSON.parse(row.photos) };
  next(row ? undefined : Object.assign(new Error('Not found'), { status: 404 }));
});
router.get('/services/:sid', (req, res) => serviceForm(res, req.service));
function readService(b) {
  return {
    title: u.text(b.title, 80), short: u.text(b.short, 200), description: u.text(b.description, 3000), includes: u.text(b.includes, 2000),
    icon: u.SERVICE_ICONS.includes(b.icon) ? b.icon : 'house', image: photo(b.image), banner: photo(b.banner), photos: photoList(b.photos, 8),
    show_packages: b.show_packages === '1' ? 1 : 0, active: b.active === '1' ? 1 : 0, sort: Math.max(0, Math.min(9999, Math.round(Number(b.sort)) || 0)),
  };
}
const serviceError = (s) => (!s.title ? 'Service ka naam likhein.' : !s.image ? 'Ek card photo chunein.' : '');
router.post('/services/new', (req, res) => {
  const s = readService(req.body);
  if (serviceError(s)) return res.status(422) && serviceForm(res, s, { error: serviceError(s) });
  const { lastInsertRowid } = db.prepare(`INSERT INTO services (slug, ${SERVICE_FIELDS.join(',')}) VALUES (@slug, ${SERVICE_FIELDS.map((f) => `@${f}`).join(',')})`)
    .run({ ...s, photos: JSON.stringify(s.photos), slug: uniqueSlug('services', s.title) });
  return res.redirect(303, `/admin/services/${lastInsertRowid}?ok=added`);
});
router.post('/services/:sid', (req, res) => {
  const s = readService(req.body);
  const { id } = req.service;
  if (serviceError(s)) return res.status(422) && serviceForm(res, { ...s, id, slug: req.service.slug }, { error: serviceError(s) });
  // The address of an existing service page never changes, so shared links keep working.
  db.prepare(`UPDATE services SET ${SERVICE_FIELDS.map((f) => `${f} = @${f}`).join(', ')} WHERE id = @id`).run({ ...s, photos: JSON.stringify(s.photos), id });
  return res.redirect(303, `/admin/services/${id}?ok=saved`);
});
router.post('/services/:sid/delete', (req, res) => {
  run('DELETE FROM services WHERE id = ?', req.service.id);
  res.redirect(303, '/admin/services?ok=deleted');
});

// ---------- Pages & banners ----------
/** Copies text from the form into the stored structure, so unknown keys can never be saved. */
function mergeContent(current, input, key = '') {
  if (typeof current === 'string') {
    if (key === 'image' || key === 'photo') return photo(input);
    if (key === 'icon') return u.SERVICE_ICONS.includes(input) ? input : '';
    return typeof input === 'string' ? u.text(input, 1500) : current;
  }
  if (Array.isArray(current)) return current.map((item, i) => mergeContent(item, input && input[i], key));
  return Object.fromEntries(Object.entries(current).map(([k, item]) => [k, mergeContent(item, input && input[k], k)]));
}
router.get('/pages', (req, res) => res.render('admin/pages', { title: 'Pages & banners', nav: 'pages', c: getSetting('content') }));
router.post('/pages', (req, res) => {
  const input = req.body.c;
  if (!input || typeof input !== 'object') return res.redirect(303, '/admin/pages');
  const current = getSetting('content');
  const next = mergeContent({ ...current, team: [], why: { ...current.why, photos: [] } }, input);
  next.why.photos = photoList(input.why && input.why.photos, 4);
  next.team = toList(input.team).filter((t) => t && typeof t === 'object' && u.text(t.name)).slice(0, 12)
    .map((t) => ({ name: u.text(t.name, 60), role: u.text(t.role, 100), icon: u.SERVICE_ICONS.includes(t.icon) ? t.icon : '', photo: photo(t.photo) }));
  if (!next.hero.image) next.hero.image = current.hero.image;
  if (!next.about.image) next.about.image = current.about.image;
  setSetting('content', next);
  return res.redirect(303, '/admin/pages?ok=saved');
});

// ---------- Settings ----------
const settingsPage = (res, extra = {}) => res.render('admin/settings', { title: 'Settings', nav: 'settings', site: getSetting('site'), alerts: notify.enabled(), ...extra });
router.get('/settings', (req, res) => settingsPage(res));
router.post('/settings', (req, res) => {
  const b = req.body;
  const current = getSetting('company');
  const next = Object.fromEntries(Object.keys(current).map((k) => [k, u.text(b[k], 300)]));
  const phone = u.mobile(next.phone);
  const whatsapp = u.mobile(next.whatsapp);
  if (!next.name || !phone || !whatsapp || !/^\S+@\S+\.\S+$/.test(next.email)) {
    res.status(422);
    return settingsPage(res, { company: { ...current, ...next }, error: 'Company naam, sahi phone, WhatsApp number aur email zaroori hai. Kuch save nahi hua.' });
  }
  setSetting('company', { ...next, phone: `${phone.slice(0, 5)}-${phone.slice(5)}`, whatsapp: `91${whatsapp}` });
  setSetting('site', { indexable: b.indexable === '1' });
  return res.redirect(303, '/admin/settings?ok=saved');
});
router.post('/password', (req, res) => {
  const user = get('SELECT * FROM users WHERE id = ?', req.session.userId);
  const next = String(req.body.password || '');
  if (!auth.checkPassword(String(req.body.current || ''), user.password)) return res.status(422) && settingsPage(res, { error: 'Purana password galat hai.' });
  if (next.length < 8 || next.length > 200) return res.status(422) && settingsPage(res, { error: 'Naya password kam se kam 8 akshar ka rakhein.' });
  if (next !== req.body.confirm) return res.status(422) && settingsPage(res, { error: 'Dono naye password same nahi hain.' });
  run('UPDATE users SET password = ? WHERE id = ?', auth.hashPassword(next), user.id);
  run('DELETE FROM sessions WHERE user_id = ? AND token <> ?', user.id, req.session.token);
  return res.redirect(303, '/admin/settings?ok=password');
});

router.use((err, req, res, next) => {
  if (err instanceof multer.MulterError) return res.status(400).json({ error: err.code === 'LIMIT_FILE_SIZE' ? 'Photo 15 MB se chhoti honi chahiye.' : 'Upload nahi hua.' });
  return next(err);
});
router.use((req, res) => res.redirect('/admin'));

module.exports = router;
