(() => {
  const burger = document.querySelector('.burger');
  const nav = document.getElementById('nav');
  if (burger) {
    const toggle = (open) => { nav.classList.toggle('open', open); burger.setAttribute('aria-expanded', String(open)); };
    burger.addEventListener('click', () => toggle(!nav.classList.contains('open')));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && nav.classList.contains('open')) { toggle(false); burger.focus(); } });
  }

  const gallery = document.querySelector('[data-gallery]');
  if (gallery) {
    gallery.addEventListener('click', (e) => {
      const thumb = e.target.closest('.thumbs a');
      if (!thumb) return;
      e.preventDefault();
      gallery.querySelector('.gallery-main').src = thumb.getAttribute('href');
      gallery.querySelectorAll('.thumbs a').forEach((a) => a.classList.toggle('on', a === thumb));
    });
  }

  document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => { form.querySelector('button').disabled = true; });
    window.addEventListener('pageshow', () => { form.querySelector('button').disabled = false; });
  });

  const calc = document.querySelector('[data-calc]');
  if (calc) {
    const f = calc.elements;
    const inr = (n) => `₹${Math.round(n).toLocaleString('en-IN')}`;
    const num = (n) => n.toLocaleString('en-IN');
    const out = (name) => calc.querySelector(`[data-out="${name}"]`);
    const update = () => {
      const floors = Number(f.floors.value);
      const area = Math.round(Number(f.area.value)) || 0;
      const plot = Math.round(Number(f.plot.value)) || 0;
      const pack = f.package.selectedOptions[0];
      const rate = Number(pack.dataset.rate);
      const basementRate = Number(calc.dataset.basement);
      const liftCost = Number(calc.dataset.lift);
      const unpriced = [];
      let total = floors * area * rate;
      if (f.basement.checked) { if (basementRate > 0) total += area * basementRate; else unpriced.push('Basement'); }
      if (f.lift.checked) { if (liftCost > 0) total += liftCost; else unpriced.push('Lift'); }

      const built = document.createElement('b');
      built.textContent = `${num(floors * area)} sq ft`;
      out('formula').replaceChildren(`${floors} floor${floors > 1 ? 's' : ''} × ${num(area)} sq ft = `, built, ` × ${inr(rate)}`);
      out('total').textContent = inr(total);
      out('range').textContent = `${inr(total * 0.95)} – ${inr(total * 1.05)}`;
      out('extras').hidden = !unpriced.length;
      out('extras').textContent = `${unpriced.join(' aur ')} ka kharcha isme shaamil nahi, site visit par batayenge.`;
      calc.querySelector('[data-area-warn]').hidden = !(plot && area > plot);

      const extras = [f.basement.checked && 'Basement', f.lift.checked && 'Lift'].filter(Boolean).join(' + ');
      const text = ['Namaste, maine website par cost calculate ki hai:', `Plot: ${num(plot)} sq ft, ${f.city.value}`, `Floors: ${f.floors.selectedOptions[0].text}`,
        `Built-up: ${num(floors * area)} sq ft`, `Package: ${pack.text} (${inr(rate)}/sq ft)`, extras && `Extras: ${extras}`, `Approx kharcha: ${inr(total)}`, 'Mujhe detailed quote chahiye.'].filter(Boolean).join('\n');
      calc.querySelector('[data-calc-wa]').href = `https://wa.me/${calc.dataset.wa}?text=${encodeURIComponent(text)}`;
    };
    calc.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
  }
})();
