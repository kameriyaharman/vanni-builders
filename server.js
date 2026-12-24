const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const express = require('express');
const helmet = require('helmet');
const config = require('./src/config');
const { db } = require('./src/db');
const util = require('./src/util');

require('./src/seed')();

const app = express();
app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));
app.disable('x-powered-by');

const assetHash = crypto.createHash('sha256');
for (const dir of ['css', 'js']) {
  for (const file of fs.readdirSync(path.join(__dirname, 'public', dir)).sort()) assetHash.update(fs.readFileSync(path.join(__dirname, 'public', dir, file)));
}
Object.assign(app.locals, { u: util, icon: util.icon, v: assetHash.digest('hex').slice(0, 10) });

app.get('/healthz', (req, res) => {
  db.prepare('SELECT 1').get();
  res.type('text').send('ok');
});

app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      'img-src': ["'self'", 'data:', 'blob:'],
      'frame-src': ['https://www.google.com', 'https://maps.google.com'],
      // The site must also work on a plain-http server before SSL is set up.
      'upgrade-insecure-requests': null,
    },
  },
  crossOriginOpenerPolicy: false,
  originAgentCluster: false,
}));

app.use('/uploads', express.static(config.uploadDir, { maxAge: '365d', immutable: true, fallthrough: false }));
app.use('/css', express.static(path.join(__dirname, 'public/css'), { maxAge: '365d' }));
app.use('/js', express.static(path.join(__dirname, 'public/js'), { maxAge: '365d' }));
app.use(express.static(path.join(__dirname, 'public'), { maxAge: '7d', index: false }));
app.use(express.urlencoded({ extended: true, limit: '200kb', parameterLimit: 500 }));

app.use('/admin', require('./src/routes/admin'));
app.use(require('./src/routes/public'));

app.use((err, req, res, next) => {
  if (res.headersSent) return next(err);
  const status = err.status || err.statusCode || 500;
  if (status >= 500) console.error(err);
  res.status(status);
  if (req.get('x-csrf-token')) return res.json({ error: status >= 500 ? 'Server me dikkat aayi. Dobara try karein.' : err.message });
  return res.type('text').send(status === 404 ? 'Page nahi mila.' : status >= 500 ? 'Server me dikkat aayi. Thodi der me dobara try karein.' : 'Request sahi nahi hai.');
});

if (require.main === module) {
  const server = app.listen(config.port, '0.0.0.0', () => console.log(`Vaani Builders listening on ${config.port}`));
  for (const signal of ['SIGTERM', 'SIGINT']) {
    process.on(signal, () => {
      server.close(() => { db.close(); process.exit(0); });
      server.closeIdleConnections();
    });
  }
}

module.exports = app;
