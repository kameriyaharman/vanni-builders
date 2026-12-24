const path = require('path');

const dataDir = path.resolve(process.env.DATA_DIR || path.join(__dirname, '..', 'data'));

module.exports = {
  port: Number(process.env.PORT) || 3000,
  dataDir,
  uploadDir: path.join(dataDir, 'uploads'),
  siteUrl: (process.env.SITE_URL || '').replace(/\/+$/, ''),
  adminUsername: process.env.ADMIN_USERNAME || 'admin',
  adminPassword: process.env.ADMIN_PASSWORD || '',
  whatsapp: {
    token: process.env.WHATSAPP_TOKEN || '',
    phoneId: process.env.WHATSAPP_PHONE_ID || '',
    template: process.env.WHATSAPP_TEMPLATE || '',
    lang: process.env.WHATSAPP_TEMPLATE_LANG || 'en',
    version: process.env.WHATSAPP_API_VERSION || '',
    baseUrl: process.env.WHATSAPP_API_BASE || 'https://graph.facebook.com',
  },
};
