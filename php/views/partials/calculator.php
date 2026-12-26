<form class="panel calc" id="calculator" action="/contact" method="get" data-calc data-basement="<?= e($calcSettings['basementRate']) ?>" data-lift="<?= e($calcSettings['liftCost']) ?>" data-wa="<?= e(digits($company['whatsapp'])) ?>">
  <p class="eyebrow">Cost calculator</p>
  <<?= e($heading) ?> class="h3">Apne ghar ka kharcha jaanein</<?= e($heading) ?>>
  <div class="fields three">
    <label>Plot size (sq ft)<input type="number" name="plot" inputmode="numeric" min="100" max="100000" value="<?= e($calc['plot']) ?>" required></label>
    <label>Floors<select name="floors"><?php for ($n = 1; $n <= 5; $n++) { ?><option value="<?= e($n) ?>" <?= e($n === $calc['floors'] ? 'selected' : '') ?>><?= e(floorsLabel($n)) ?></option><?php } ?></select></label>
    <label>Built-up per floor (sq ft)<input type="number" name="area" inputmode="numeric" min="100" max="100000" value="<?= e($calc['area']) ?>" required></label>
    <label>Package<select name="package"><?php foreach ($packages as $p) { ?><option value="<?= e($p['id']) ?>" data-rate="<?= e($p['rate']) ?>" <?= e($p['id'] === $calc['package']['id'] ? 'selected' : '') ?>><?= e($p['name']) ?></option><?php } ?></select></label>
    <label>City<input name="city" value="<?= e($calc['city']) ?>" maxlength="60" autocomplete="address-level2"></label>
    <fieldset><legend>Extras</legend><div class="checks"><label><input type="checkbox" name="basement" value="1" <?= e($calc['basement'] ? 'checked' : '') ?>> Basement</label><label><input type="checkbox" name="lift" value="1" <?= e($calc['lift'] ? 'checked' : '') ?>> Lift</label></div></fieldset>
  </div>
  <p class="hint warn" data-area-warn <?= e($calc['area'] > $calc['plot'] ? '' : 'hidden') ?>>Built-up area plot size se zyada hai, ek baar check kar lein.</p>
  <div class="result" aria-live="polite">
    <p data-out="formula"><?= e($calc['floors']) ?> floor<?= e($calc['floors'] > 1 ? 's' : '') ?> × <?= e(num($calc['area'])) ?> sq ft = <b><?= e(num($result['builtUp'])) ?> sq ft</b> × <?= e(inr($calc['package']['rate'])) ?></p>
    <strong data-out="total"><?= e(inr($result['total'])) ?></strong>
    <p>Approx range <span data-out="range"><?= e(inr($result['low'])) ?> – <?= e(inr($result['high'])) ?></span> · final rate site visit ke baad</p>
    <p data-out="extras" <?= e(count($result['unpriced']) ? '' : 'hidden') ?>><?= e(implode(' aur ', $result['unpriced'])) ?> ka kharcha isme shaamil nahi, site visit par batayenge.</p>
  </div>
  <div class="actions"><button class="btn gold">Get detailed quote</button><a class="btn wa" data-calc-wa href="<?= e($waHello) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Send on WhatsApp</a></div>
</form>
