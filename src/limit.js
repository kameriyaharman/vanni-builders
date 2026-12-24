const { rateLimit, ipKeyGenerator } = require('express-rate-limit');

/** Limits requests per visitor. The proxy in front (Railway or nginx) sets X-Real-IP to the visitor's address. */
module.exports = (options) => rateLimit({
  windowMs: 15 * 60 * 1000,
  limit: 10,
  standardHeaders: true,
  legacyHeaders: false,
  keyGenerator: (req) => ipKeyGenerator(req.get('x-real-ip') || req.ip),
  ...options,
});
