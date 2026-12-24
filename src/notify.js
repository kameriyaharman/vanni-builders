const config = require('./config');
const { SOURCES, inr } = require('./util');

const cfg = config.whatsapp;
const enabled = () => Boolean(cfg.token && cfg.phoneId && cfg.template && cfg.version);

/** Short, single-line summary. WhatsApp templates reject line breaks in variables. */
function describe(e) {
  return [
    `EQ-${e.id}`, e.name, `+91 ${e.mobile}`, e.service, e.location, e.size,
    e.estimate && `Estimate ${inr(e.estimate)}`, e.start_time, e.message, `(${SOURCES[e.source] || e.source})`,
  ].filter(Boolean).join(' | ').replace(/\s+/g, ' ').slice(0, 900);
}

async function sendAlert(enquiry, to) {
  if (!enabled()) return false;
  try {
    const response = await fetch(`${cfg.baseUrl}/${cfg.version}/${cfg.phoneId}/messages`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${cfg.token}`, 'Content-Type': 'application/json' },
      signal: AbortSignal.timeout(10000),
      body: JSON.stringify({
        messaging_product: 'whatsapp',
        to,
        type: 'template',
        template: {
          name: cfg.template,
          language: { code: cfg.lang },
          components: [{ type: 'body', parameters: [{ type: 'text', text: describe(enquiry) }] }],
        },
      }),
    });
    if (!response.ok) throw new Error(`HTTP ${response.status}: ${(await response.text()).slice(0, 300)}`);
    return true;
  } catch (error) {
    // The enquiry is already saved, so a failed alert must not fail the visitor's request.
    console.error(`WhatsApp alert for EQ-${enquiry.id} failed: ${error.message}`);
    return false;
  }
}

module.exports = { enabled, sendAlert };
