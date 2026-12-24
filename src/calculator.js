const { inr, floorsLabel } = require('./util');

const clamp = (value, min, max, fallback) => {
  const n = Math.round(Number(value));
  return Number.isFinite(n) && value !== '' && value != null ? Math.min(max, Math.max(min, n)) : fallback;
};

/** Reads calculator fields from a query or a form. Rates always come from the database. */
function parse(input, packages) {
  const chosen = packages.find((p) => String(p.id) === String(input.package))
    || packages.find((p) => p.popular) || packages[0];
  return {
    plot: clamp(input.plot, 100, 100000, 1800),
    floors: clamp(input.floors, 1, 5, 2),
    area: clamp(input.area, 100, 100000, 1500),
    city: (typeof input.city === 'string' ? input.city : 'Hisar').trim().slice(0, 60),
    basement: input.basement === '1',
    lift: input.lift === '1',
    package: chosen,
  };
}

function estimate(calc, settings) {
  const builtUp = calc.floors * calc.area;
  let total = builtUp * calc.package.rate;
  const unpriced = [];
  if (calc.basement) {
    if (settings.basementRate > 0) total += calc.area * settings.basementRate;
    else unpriced.push('Basement');
  }
  if (calc.lift) {
    if (settings.liftCost > 0) total += settings.liftCost;
    else unpriced.push('Lift');
  }
  return { builtUp, total, low: total * 0.95, high: total * 1.05, unpriced };
}

function summary(calc, result) {
  const extras = [calc.basement && 'Basement', calc.lift && 'Lift'].filter(Boolean).join(' + ');
  return [
    `${floorsLabel(calc.floors)}, ${result.builtUp.toLocaleString('en-IN')} sq ft`,
    `${calc.package.name} @ ${inr(calc.package.rate)}/sq ft`,
    `Plot ${calc.plot.toLocaleString('en-IN')} sq ft`,
    calc.city,
    extras && `Extras: ${extras}${result.unpriced.length ? ` (${result.unpriced.join(', ')} estimate me shaamil nahi)` : ''}`,
  ].filter(Boolean).join(' · ');
}

module.exports = { parse, estimate, summary };
