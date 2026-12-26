const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const http = require('http');
const os = require('os');
const path = require('path');
const { spawn, execFileSync } = require('child_process');
const sharp = require('sharp');

const dataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'vaani-'));
// `SITE=php node --test` runs the same checks against the PHP version.
const php = process.env.SITE === 'php';
let app; let server; let base; let mock; let cookie; let csrf;
const alerts = [];

const req = (url, options = {}) => fetch(base + url, { redirect: 'manual', ...options, headers: { cookie: cookie || '', ...options.headers } });
const page = async (url) => (await req(url)).text();
const post = (url, data) => req(url, { method: 'POST', body: new URLSearchParams(data) });
const admin = (url, data = {}) => post(`/admin${url}`, { _csrf: csrf, ...data });

before(async () => {
  mock = http.createServer((q, s) => {
    let body = '';
    q.on('data', (d) => { body += d; }).on('end', () => { alerts.push({ url: q.url, auth: q.headers.authorization, body: JSON.parse(body) }); s.end('{}'); });
  });
  await new Promise((r) => { mock.listen(0, r); });
  Object.assign(process.env, {
    DATA_DIR: dataDir, ADMIN_USERNAME: 'admin', ADMIN_PASSWORD: 'first-password', SITE_URL: '',
    WHATSAPP_TOKEN: 'tok', WHATSAPP_PHONE_ID: '55', WHATSAPP_TEMPLATE: 'lead', WHATSAPP_API_VERSION: 'v1', WHATSAPP_API_BASE: `http://localhost:${mock.address().port}`,
  });
  if (php) {
    const link = execFileSync('php', ['php/cli/setup-link.php'], { cwd: path.join(__dirname, '..'), encoding: 'utf8' }).trim();
    const port = 30000 + (process.pid % 20000);
    server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'php/public', 'php/public/index.php'], {
      cwd: path.join(__dirname, '..'), stdio: ['ignore', 'ignore', 'inherit'], env: { ...process.env, TRUST_REAL_IP: '1', PHP_CLI_SERVER_WORKERS: '4' },
    });
    base = `http://127.0.0.1:${port}`;
    for (let i = 0; i < 50; i += 1) {
      try { await fetch(`${base}/healthz`); break; } catch { await new Promise((r) => { setTimeout(r, 100); }); }
    }
    const { searchParams } = new URL(link);
    const setup = (data) => post('/admin/setup', { code: searchParams.get('code'), username: 'admin', ...data });
    assert.equal((await post('/admin/setup', { code: 'wrong', username: 'x', password: 'first-password', confirm: 'first-password' })).status, 404);
    assert.equal((await setup({ password: 'short', confirm: 'short' })).status, 422);
    assert.equal((await setup({ password: 'first-password', confirm: 'first-password' })).status, 303);
    assert.equal((await setup({ password: 'other-password', confirm: 'other-password' })).status, 404);
    return;
  }
  app = require('../server');
  await new Promise((r) => { server = app.listen(0, r); });
  base = `http://localhost:${server.address().port}`;
});
after(() => { if (php) server.kill(); else { server.close(); server.closeAllConnections(); } mock.close(); mock.closeAllConnections(); fs.rmSync(dataDir, { recursive: true, force: true }); });

test('public pages open', async () => {
  for (const url of ['/', '/about', '/services', '/services/residential', '/services/architectural', '/projects', '/projects/modern-villa', '/cost-calculator', '/contact', '/sitemap.xml', '/healthz']) {
    assert.equal((await req(url)).status, 200, url);
  }
  assert.equal((await req('/projects/none')).status, 404);
  assert.match(await page('/robots.txt'), /Disallow: \/\n/);
});

test('project filter', async () => {
  const html = await page('/projects?filter=ongoing');
  assert.match(html, /Office Block/);
  assert.doesNotMatch(html, /Modern Villa/);
});

test('calculator matches the design example', async () => {
  const html = await page('/cost-calculator?plot=1800&floors=2&area=1500&package=2');
  assert.match(html, /₹58,50,000/);
  assert.match(html, /₹55,57,500 – ₹61,42,500/);
});

test('enquiry form checks input and sends an alert', async () => {
  const bad = await post('/contact', { name: 'R', mobile: '12345' });
  assert.equal(bad.status, 422);
  const ok = await post('/contact', { name: 'Rahul <b>', mobile: '+91 98123 45678', service: 'Residential Construction', from_calc: '1', floors: '2', area: '1500', package: '2', estimate: '1' });
  assert.equal(ok.status, 200);
  const html = await ok.text();
  assert.match(html, /EQ-101/);
  assert.match(html, /Rahul &lt;b&gt;/);
  await new Promise((r) => { setTimeout(r, 200); });
  assert.equal(alerts.length, 1);
  assert.equal(alerts[0].url, '/v1/55/messages');
  assert.equal(alerts[0].body.to, '919051700003');
  assert.match(alerts[0].body.template.components[0].parameters[0].text, /EQ-101 \| Rahul <b> \| \+91 9812345678.*₹58,50,000/);
});

test('bot submissions are dropped', async () => {
  assert.equal((await post('/contact', { name: 'Bot', mobile: '9812345678', website: 'x' })).status, 303);
});

test('admin needs a login and a CSRF token', async () => {
  assert.equal((await req('/admin')).headers.get('location'), '/admin/login');
  assert.equal((await post('/admin/login', { username: 'admin', password: 'wrong' })).status, 401);
  const res = await post('/admin/login', { username: 'admin', password: 'first-password' });
  assert.equal(res.status, 303);
  [cookie] = res.headers.get('set-cookie').split(';');
  assert.equal((await post('/admin/rates', { basementRate: '1' })).status, 403);
  csrf = (await page('/admin')).match(/name="csrf" content="(\w+)"/)[1];
});

test('admin pages open', async () => {
  for (const url of ['', '/enquiries', '/enquiries?status=new&q=rahul', '/enquiries/new', '/enquiries/101', '/projects', '/projects/new', '/projects/1', '/gallery', '/rates', '/services', '/services/1', '/services/new', '/pages', '/settings']) {
    assert.equal((await req(`/admin${url}`)).status, 200, url);
  }
  assert.doesNotMatch(await page('/admin/enquiries'), />Bot</);
});

test('enquiry follow-up and CSV', async () => {
  await admin('/enquiries/new', { name: '=cmd()', mobile: '9812345679', source: 'call' });
  await admin('/enquiries/101', { status: 'won', visit_date: '2026-12-26', follow_up: 'bad', value: '58,50,000', note: 'Advance mila' });
  const html = await page('/admin/enquiries/101');
  assert.match(html, /Advance mila/);
  assert.match(html, /value="5850000"/);
  assert.match(await page('/admin'), /₹58.5 L value/);
  const csv = await page('/admin/enquiries.csv');
  assert.match(csv, /"'=cmd\(\)"/);
});

test('project with an uploaded photo shows on the website', async () => {
  const png = await sharp({ create: { width: 2400, height: 1600, channels: 3, background: '#b8923a' } }).png().toBuffer();
  const send = (blob, token) => {
    const body = new FormData();
    body.append('photo', new Blob([blob]), 'a.png');
    return req('/admin/media', { method: 'POST', headers: { 'x-csrf-token': token }, body });
  };
  assert.equal((await send(png, 'bad')).status, 403);
  assert.equal((await send(Buffer.from('<script>'), csrf)).status, 400);
  const { id, url } = await (await send(png, csrf)).json();
  const image = await req(url);
  assert.equal(image.headers.get('content-type'), 'image/webp');
  assert.equal((await sharp(Buffer.from(await image.arrayBuffer())).metadata()).width, 1920);

  const data = { name: 'Modern Villa', type: 'residential', status: 'ongoing', show_home: '1', 'photos[]': url };
  assert.equal((await admin('/projects/new', data)).status, 303);
  assert.match(await page('/projects/modern-villa-2'), new RegExp(url));
  assert.match(await page('/'), /modern-villa-2/);
  await admin(`/media/${id}/delete`);
  assert.equal((await req(url)).status, 200, 'photo in use is kept');
  await admin('/projects/7/delete');
  assert.equal((await req('/projects/modern-villa-2')).status, 404);
  await admin(`/media/${id}/delete`);
  assert.equal((await req(url)).status, 404);
});

test('rates change the calculator', async () => {
  await admin('/rates', { from: 'dashboard', 'packages[0][id]': '2', 'packages[0][name]': 'Standard', 'packages[0][rate]': '2000' });
  assert.match(await page('/cost-calculator?floors=2&area=1500&package=2'), /₹60,00,000/);
  const names = { 'packages[0][id]': '1', 'packages[0][name]': 'Basic', 'packages[0][rate]': '1650', popular: '0' };
  await admin('/rates', { ...names, basementRate: '1000', liftCost: '800000', rateNote: 'x' });
  assert.match(await page('/cost-calculator?floors=2&area=1500&package=2&basement=1&lift=1'), /₹83,00,000/);
});

test('page text, services and settings can be edited', async () => {
  await admin('/pages', { 'c[hero][title]': 'Naya <title>', 'c[evil]': 'x', 'c[team][0][name]': 'Ek', 'c[hero][image]': 'https://evil.test/a.png' });
  const home = await page('/');
  assert.match(home, /<h1>Naya &lt;title&gt;<\/h1>/);
  assert.match(home, /img\/seed\/hero\.webp/);
  assert.match(home, /50\+/);
  assert.match(await page('/about'), />Ek</);

  await admin('/services/2', { title: 'Commercial', active: '0', image: '/img/seed/kitchen.webp' });
  assert.equal((await req('/services/commercial')).status, 404);

  const settings = { name: 'Vaani Builders', founder: 'Aman', phone: '9812345678', whatsapp: '9812345678', email: 'a@b.in', address: 'x', officeShort: 'x', mapQuery: 'x', tagline: 'x', metaDescription: 'x' };
  assert.equal((await admin('/settings', { ...settings, phone: '1' })).status, 422);
  await admin('/settings', { ...settings, indexable: '1' });
  assert.match(await page('/'), /98123-45678/);
  assert.match(await page('/robots.txt'), /Sitemap/);
});

test('password change', async () => {
  assert.equal((await admin('/password', { current: 'wrong', password: 'second-password', confirm: 'second-password' })).status, 422);
  assert.equal((await admin('/password', { current: 'first-password', password: 'second-password', confirm: 'second-password' })).status, 303);
  await admin('/logout');
  assert.equal((await req('/admin')).status, 302);
  assert.equal((await post('/admin/login', { username: 'admin', password: 'second-password' })).status, 303);
});

test('each visitor has their own form limit', async () => {
  const send = (ip) => req('/contact', { method: 'POST', headers: { 'x-real-ip': ip }, body: new URLSearchParams({ name: '' }) });
  for (let i = 0; i < 10; i += 1) assert.equal((await send('203.0.113.5')).status, 422);
  assert.equal((await send('203.0.113.5')).status, 429);
  assert.equal((await send('203.0.113.6')).status, 422);
});
