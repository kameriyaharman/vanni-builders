const fs = require('fs');
const path = require('path');
const Database = require('better-sqlite3');
const config = require('./config');

fs.mkdirSync(config.uploadDir, { recursive: true });
const db = new Database(path.join(config.dataDir, 'vaani.db'));
db.pragma('journal_mode = WAL');
db.pragma('foreign_keys = ON');
db.pragma('busy_timeout = 5000');

db.exec(`
CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY, username TEXT NOT NULL UNIQUE, password TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS sessions (
  token TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  csrf TEXT NOT NULL, expires INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS services (
  id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL, short TEXT NOT NULL DEFAULT '',
  description TEXT NOT NULL DEFAULT '', includes TEXT NOT NULL DEFAULT '', icon TEXT NOT NULL DEFAULT 'house',
  image TEXT NOT NULL DEFAULT '', banner TEXT NOT NULL DEFAULT '', photos TEXT NOT NULL DEFAULT '[]',
  show_packages INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, sort INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS packages (
  id INTEGER PRIMARY KEY, name TEXT NOT NULL, rate INTEGER NOT NULL, features TEXT NOT NULL DEFAULT '',
  popular INTEGER NOT NULL DEFAULT 0, sort INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS projects (
  id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL, type TEXT NOT NULL,
  location TEXT NOT NULL DEFAULT '', floors TEXT NOT NULL DEFAULT '', built_up TEXT NOT NULL DEFAULT '',
  package TEXT NOT NULL DEFAULT '', duration TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'ongoing',
  completed_on TEXT NOT NULL DEFAULT '', description TEXT NOT NULL DEFAULT '', timeline TEXT NOT NULL DEFAULT '',
  photos TEXT NOT NULL DEFAULT '[]', show_home INTEGER NOT NULL DEFAULT 0, sort INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS media (
  id INTEGER PRIMARY KEY, url TEXT NOT NULL UNIQUE, created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS enquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, mobile TEXT NOT NULL, service TEXT NOT NULL DEFAULT '',
  location TEXT NOT NULL DEFAULT '', size TEXT NOT NULL DEFAULT '', start_time TEXT NOT NULL DEFAULT '',
  message TEXT NOT NULL DEFAULT '', source TEXT NOT NULL DEFAULT 'form', estimate INTEGER, calc TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'new', visit_date TEXT NOT NULL DEFAULT '', follow_up TEXT NOT NULL DEFAULT '',
  value INTEGER, created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS enquiries_created ON enquiries(created_at);
CREATE TABLE IF NOT EXISTS enquiry_notes (
  id INTEGER PRIMARY KEY, enquiry_id INTEGER NOT NULL REFERENCES enquiries(id) ON DELETE CASCADE,
  body TEXT NOT NULL, created_at TEXT NOT NULL
);
`);

const getSetting = (key) => {
  const row = db.prepare('SELECT value FROM settings WHERE key = ?').get(key);
  return row ? JSON.parse(row.value) : undefined;
};
const setSetting = (key, value) =>
  db.prepare('INSERT INTO settings VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')
    .run(key, JSON.stringify(value));

module.exports = { db, getSetting, setSetting };
