const crypto = require('crypto');
const fs = require('fs/promises');
const path = require('path');
const sharp = require('sharp');
const config = require('./config');
const { db } = require('./db');

/** Re-encodes an upload as WebP. This also strips metadata such as GPS location. */
async function store(buffer) {
  let output;
  try {
    output = await sharp(buffer, { limitInputPixels: 80e6 }).rotate()
      .resize({ width: 1920, height: 1920, fit: 'inside', withoutEnlargement: true }).webp({ quality: 80 }).toBuffer();
  } catch {
    throw Object.assign(new Error('Ye file photo nahi hai ya kharab hai. JPG, PNG ya WebP bhejein.'), { status: 400 });
  }
  const name = `${crypto.randomUUID()}.webp`;
  await fs.writeFile(path.join(config.uploadDir, name), output);
  const url = `/uploads/${name}`;
  const { lastInsertRowid } = db.prepare('INSERT INTO media (url, created_at) VALUES (?, ?)').run(url, new Date().toISOString());
  return { id: Number(lastInsertRowid), url };
}

function usedIn(url) {
  const quoted = JSON.stringify(url);
  const places = [];
  for (const p of db.prepare('SELECT name, photos FROM projects').all()) if (p.photos.includes(quoted)) places.push(p.name);
  for (const s of db.prepare('SELECT title, image, banner, photos FROM services').all()) {
    if (s.image === url || s.banner === url || s.photos.includes(quoted)) places.push(s.title);
  }
  const content = db.prepare("SELECT value FROM settings WHERE key = 'content'").get();
  if (content && content.value.includes(quoted)) places.push('Pages & banners');
  return places;
}

async function remove(item) {
  db.prepare('DELETE FROM media WHERE id = ?').run(item.id);
  if (item.url.startsWith('/uploads/')) await fs.rm(path.join(config.uploadDir, path.basename(item.url)), { force: true });
}

module.exports = { store, usedIn, remove };
