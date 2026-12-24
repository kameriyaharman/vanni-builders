const crypto = require('crypto');
const { db } = require('./db');

const COOKIE = 'vb_admin';
const SESSION_MS = 14 * 24 * 60 * 60 * 1000;
const sha = (value) => crypto.createHash('sha256').update(value).digest('hex');

function hashPassword(password) {
  const salt = crypto.randomBytes(16);
  return `${salt.toString('hex')}:${crypto.scryptSync(password, salt, 64).toString('hex')}`;
}

function checkPassword(password, stored) {
  const [salt, hash] = stored.split(':').map((part) => Buffer.from(part, 'hex'));
  return crypto.timingSafeEqual(crypto.scryptSync(password, salt, 64), hash);
}

const dummyHash = hashPassword(crypto.randomBytes(16).toString('hex'));

function login(req, res, username, password) {
  const user = db.prepare('SELECT * FROM users WHERE username = ?').get(username);
  // The hash is always computed, so response time does not reveal valid usernames.
  const ok = checkPassword(password, user ? user.password : dummyHash);
  if (!user || !ok) return false;
  const token = crypto.randomBytes(32).toString('hex');
  db.prepare('DELETE FROM sessions WHERE expires < ?').run(Date.now());
  db.prepare('INSERT INTO sessions VALUES (?, ?, ?, ?)')
    .run(sha(token), user.id, crypto.randomBytes(24).toString('hex'), Date.now() + SESSION_MS);
  res.cookie(COOKIE, token, { httpOnly: true, sameSite: 'lax', secure: req.secure, maxAge: SESSION_MS, path: '/' });
  return true;
}

function readToken(req) {
  const match = (req.headers.cookie || '').match(new RegExp(`(?:^|;\\s*)${COOKIE}=([a-f0-9]{64})`));
  return match && match[1];
}

function currentSession(req) {
  const token = readToken(req);
  if (!token) return null;
  return db.prepare(`SELECT s.token, s.csrf, u.id AS userId, u.username FROM sessions s JOIN users u ON u.id = s.user_id
    WHERE s.token = ? AND s.expires > ?`).get(sha(token), Date.now()) || null;
}

function logout(req, res) {
  const token = readToken(req);
  if (token) db.prepare('DELETE FROM sessions WHERE token = ?').run(sha(token));
  res.clearCookie(COOKIE, { path: '/' });
}

function requireAdmin(req, res, next) {
  req.session = currentSession(req);
  if (req.session) return next();
  if (req.get('x-csrf-token')) return res.status(401).json({ error: 'Login khatam ho gaya. Page refresh karke dobara login karein.' });
  return res.redirect('/admin/login');
}

function requireCsrf(req, res, next) {
  if (req.method === 'GET' || req.method === 'HEAD') return next();
  const sent = String(req.get('x-csrf-token') || (req.body && req.body._csrf) || '');
  const expected = req.session.csrf;
  if (sent.length === expected.length && crypto.timingSafeEqual(Buffer.from(sent), Buffer.from(expected))) return next();
  return res.status(403).send('Form purana ho gaya. Back jaakar page refresh karein.');
}

module.exports = { hashPassword, checkPassword, login, logout, currentSession, requireAdmin, requireCsrf };
