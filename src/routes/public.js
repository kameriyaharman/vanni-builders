const express = require('express');
const { rateLimit } = require('express-rate-limit');
const config = require('../config');
const { db, getSetting } = require('../db');
const u = require('../util');
const calculator = require('../calculator');
const enquiries = require('../enquiries');

const router = express.Router();
const withPhotos = (row) => row && { ...row, photos: JSON.parse(row.photos) };
const allPackages = () => db.prepare('SELECT * FROM packages ORDER BY sort, id').all();

router.use((req, res, next) => {
  if (req.method === 'GET' && req.hostname.startsWith('admin.')) return res.redirect('/admin');
  const base = config.siteUrl || `${req.protocol}://${req.get('host')}`;
  const company = getSetting('company');
  Object.assign(res.locals, {
    base,
    path: req.path,
    canonical: base + (req.path === '/' ? '/' : req.path.replace(/\/$/, '')),
    company,
    content: getSetting('content'),
    calcSettings: getSetting('calculator'),
    services: db.prepare('SELECT * FROM services WHERE active = 1 ORDER BY sort, id').all().map(withPhotos),
    indexable: getSetting('site').indexable,
    waHello: u.wa(company.whatsapp, `Namaste ${company.name}, mujhe construction ke baare me baat karni hai.`),
    description: company.metaDescription,
  });
  next();
});

function calcLocals(req) {
  const packages = allPackages();
  if (!packages.length) return { packages, calc: null, result: null };
  const calc = calculator.parse(req.query, packages);
  return { packages, calc, result: calculator.estimate(calc, getSetting('calculator')) };
}

router.get('/', (req, res) => {
  const projects = db.prepare('SELECT * FROM projects WHERE show_home = 1 ORDER BY sort, id DESC LIMIT 6').all().map(withPhotos);
  res.render('public/home', { title: `${res.locals.company.name} | Construction company, Hisar`, nav: 'home', projects });
});

router.get('/about', (req, res) => res.render('public/about', { title: 'About us', nav: 'about' }));

router.get('/services', (req, res) => res.render('public/services', { title: 'Services', nav: 'services' }));

router.get('/services/:slug', (req, res, next) => {
  const service = res.locals.services.find((s) => s.slug === req.params.slug);
  if (!service) return next();
  return res.render('public/service', {
    title: `${service.title} in Hisar`, bar: service.title, nav: 'services', description: service.short, service, packages: service.show_packages ? allPackages() : [],
  });
});

const FILTERS = { all: 'All', residential: 'Residential', commercial: 'Commercial', renovation: 'Renovation', architectural: 'Architectural', ongoing: 'Ongoing', completed: 'Completed' };
router.get('/projects', (req, res) => {
  const all = db.prepare('SELECT * FROM projects ORDER BY sort, id DESC').all().map(withPhotos);
  const filter = Object.hasOwn(FILTERS, String(req.query.filter)) ? req.query.filter : 'all';
  // Architectural is offered only once such a project exists.
  const filters = Object.entries(FILTERS).filter(([key]) => key !== 'architectural' || all.some((p) => p.type === key));
  const projects = all.filter((p) => filter === 'all' || p.type === filter || p.status === filter);
  res.render('public/projects', { title: 'Our Projects', bar: 'Projects', nav: 'projects', projects, filter, filters });
});

router.get('/projects/:slug', (req, res, next) => {
  const project = withPhotos(db.prepare('SELECT * FROM projects WHERE slug = ?').get(req.params.slug));
  if (!project) return next();
  const others = db.prepare('SELECT * FROM projects WHERE id <> ? ORDER BY type = ? DESC, sort, id DESC LIMIT 3').all(project.id, project.type).map(withPhotos);
  return res.render('public/project', { title: project.name, nav: 'projects', description: `${project.name} — ${u.projectMeta(project)}`, project, others });
});

router.get('/cost-calculator', (req, res) => {
  res.render('public/calculator', { title: 'Construction cost calculator', bar: 'Cost calculator', nav: 'calculator', ...calcLocals(req) });
});

function contactLocals(req, res) {
  const locals = calcLocals(req);
  const fromCalc = Boolean(locals.calc && req.query.package && req.query.area);
  const service = res.locals.services.find((s) => s.slug === req.query.service);
  return {
    title: 'Contact — Free site visit', bar: 'Contact', nav: 'contact', ...locals, fromCalc, errors: {},
    form: { service: service ? service.title : '', size: fromCalc ? `${locals.calc.plot} sq ft` : '' },
  };
}

router.get('/contact', (req, res) => res.render('public/contact', contactLocals(req, res)));

const formLimit = rateLimit({
  windowMs: 15 * 60 * 1000, limit: 10, standardHeaders: true, legacyHeaders: false,
  handler: (req, res) => res.status(429).render('public/message', {
    title: 'Thodi der baad try karein', nav: 'contact', heading: 'Bahut saari requests aa gayi hain', message: 'Kripya 15 minute baad dobara try karein, ya seedha call / WhatsApp karein.',
  }),
});

router.post('/contact', formLimit, (req, res) => {
  const body = req.body || {};
  const form = {
    name: u.text(body.name, 80), mobile: u.text(body.mobile, 20), service: u.text(body.service, 80), location: u.text(body.location, 120),
    size: u.text(body.size, 40), start_time: u.text(body.start_time, 40), message: u.text(body.message, 1500),
  };
  // Hidden field that only bots fill in.
  if (body.website) return res.redirect(303, '/contact/thanks');

  const errors = {};
  if (form.name.length < 2) errors.name = 'Apna naam likhein.';
  if (!u.mobile(form.mobile)) errors.mobile = '10 digit ka sahi mobile number likhein.';

  const fromCalc = body.from_calc === '1';
  if (Object.keys(errors).length) {
    const packages = allPackages();
    const calc = packages.length ? calculator.parse(body, packages) : null;
    return res.status(422).render('public/contact', {
      title: 'Contact — Free site visit', bar: 'Contact', nav: 'contact', packages, calc, fromCalc: fromCalc && Boolean(calc),
      result: calc && calculator.estimate(calc, getSetting('calculator')), errors, form,
    });
  }

  if (!res.locals.services.some((s) => s.title === form.service)) form.service = '';
  if (!u.START_TIMES.includes(form.start_time)) form.start_time = '';
  const data = { ...form, mobile: u.mobile(form.mobile), source: 'form' };
  const packages = allPackages();
  if (fromCalc && packages.length) {
    const calc = calculator.parse(body, packages);
    const result = calculator.estimate(calc, getSetting('calculator'));
    Object.assign(data, { source: 'calculator', estimate: result.total, calc: calculator.summary(calc, result) });
  }
  const enquiry = enquiries.createFromWebsite(data);

  const lines = [
    `Namaste, maine website par site visit book ki hai (EQ-${enquiry.id}).`, `Naam: ${data.name}`, `Mobile: ${data.mobile}`,
    data.service && `Service: ${data.service}`, data.location && `Location: ${data.location}`, data.size && `Plot: ${data.size}`,
    data.calc && `Calculator: ${data.calc} = ${u.inr(data.estimate)}`, data.start_time && `Start: ${data.start_time}`, data.message && `Message: ${data.message}`,
  ].filter(Boolean);
  return res.render('public/thanks', { title: 'Dhanyavaad', bar: 'Contact', nav: 'contact', enquiry, waLink: u.wa(res.locals.company.whatsapp, lines.join('\n')) });
});

router.get('/contact/thanks', (req, res) => res.redirect('/contact'));

router.get('/robots.txt', (req, res) => {
  res.type('text').send(res.locals.indexable
    ? `User-agent: *\nDisallow: /admin\n\nSitemap: ${res.locals.base}/sitemap.xml\n`
    : 'User-agent: *\nDisallow: /\n');
});

router.get('/sitemap.xml', (req, res) => {
  const paths = ['/', '/about', '/services', ...res.locals.services.map((s) => `/services/${s.slug}`), '/projects',
    ...db.prepare('SELECT slug FROM projects ORDER BY sort, id DESC').all().map((p) => `/projects/${p.slug}`), '/cost-calculator', '/contact'];
  const xmlBase = res.locals.base.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  res.type('application/xml').send(`<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${
    paths.map((p) => `<url><loc>${xmlBase}${p}</loc></url>`).join('')}</urlset>`);
});

router.use((req, res) => res.status(404).render('public/message', {
  title: 'Page nahi mila', nav: '', heading: 'Ye page nahi mila', message: 'Link purana ho sakta hai. Home page par jaayein ya humse seedha baat karein.',
}));

module.exports = router;
