const { db, getSetting } = require('./db');
const { sendAlert } = require('./notify');

const COLUMNS = ['name', 'mobile', 'service', 'location', 'size', 'start_time', 'message', 'source', 'estimate', 'calc'];

function create(data) {
  const row = Object.fromEntries(COLUMNS.map((c) => [c, data[c] ?? (c === 'estimate' ? null : '')]));
  const { lastInsertRowid } = db.prepare(`INSERT INTO enquiries (${COLUMNS.join(',')}, created_at)
    VALUES (${COLUMNS.map((c) => `@${c}`).join(',')}, @created_at)`).run({ ...row, created_at: new Date().toISOString() });
  return { ...row, id: Number(lastInsertRowid) };
}

function createFromWebsite(data) {
  const enquiry = create(data);
  sendAlert(enquiry, getSetting('company').whatsapp);
  return enquiry;
}

module.exports = { create, createFromWebsite };
