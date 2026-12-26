<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec tint"><div class="wrap contact <?= $calc && !$fromCalc ? '' : 'single' ?>">
  <?php if ($calc && !$fromCalc) { ?><?php $heading = 'h2'; require __DIR__ . '/../partials/calculator.php'; ?><?php } ?>
  <div class="panel" id="visit">
    <div class="person mob"><strong><?= e($company['founder']) ?></strong><span>Founder · <?= e($company['name']) ?></span><div class="chips"><a href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> Call</a><a href="<?= e($waHello) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a><a href="mailto:<?= e($company['email']) ?>" aria-label="Email"><?= icon('mail') ?></a></div></div>
    <p class="eyebrow">Contact us</p><h1 class="h3">Free site visit book karein</h1>
    <?php if ($fromCalc) { ?><div class="result small"><p><?= e(floorsLabel($calc['floors'])) ?> · <?= e(num($result['builtUp'])) ?> sq ft · <?= e($calc['package']['name']) ?> <?= e(inr($calc['package']['rate'])) ?>/sq ft</p><strong><?= e(inr($result['total'])) ?></strong><p>Ye estimate aapki enquiry ke saath jayega. <a href="/cost-calculator?<?= e(http_build_query(array_filter(calcQuery($calc)))) ?>">Badlein</a></p></div><?php } ?>
    <?php if ($errors) { ?><p class="alert" role="alert">Form me kuch theek karna hai. Neeche dekhein.</p><?php } ?>
    <form method="post" action="/contact" data-once>
      <?php if ($fromCalc) { ?><input type="hidden" name="from_calc" value="1"><?php foreach (calcQuery($calc) as $k => $val) { ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($val) ?>"><?php } ?><?php } ?>
      <div class="fields two">
        <label>Name<input name="name" value="<?= e(($form['name'] ?? null) ?: '') ?>" required minlength="2" maxlength="80" autocomplete="name" <?php if (!empty($errors['name'])) { ?>aria-invalid="true" aria-describedby="e-name"<?php } ?>><?php if (!empty($errors['name'])) { ?><span class="err" id="e-name"><?= e($errors['name']) ?></span><?php } ?></label>
        <label>Mobile<input name="mobile" type="tel" inputmode="tel" value="<?= e(($form['mobile'] ?? null) ?: '') ?>" required maxlength="20" autocomplete="tel" placeholder="10 digit number" <?php if (!empty($errors['mobile'])) { ?>aria-invalid="true" aria-describedby="e-mobile"<?php } ?>><?php if (!empty($errors['mobile'])) { ?><span class="err" id="e-mobile"><?= e($errors['mobile']) ?></span><?php } ?></label>
        <label>Service<select name="service"><?php foreach ($services as $s) { ?><option <?= e($s['title'] === $form['service'] ? 'selected' : '') ?>><?= e($s['title']) ?></option><?php } ?></select></label>
        <label>Plot location<input name="location" value="<?= e(($form['location'] ?? null) ?: '') ?>" maxlength="120" placeholder="Sector / colony, Hisar"></label>
        <label>Plot size<input name="size" value="<?= e(($form['size'] ?? null) ?: '') ?>" maxlength="40" placeholder="1,800 sq ft"></label>
        <label>Start time<select name="start_time"><?php foreach (START_TIMES as $s) { ?><option <?= $s === (($form['start_time'] ?? '') ?: 'Next 3 months') ? 'selected' : '' ?>><?= e($s) ?></option><?php } ?></select></label>
        <label class="wide">Message<textarea name="message" rows="3" maxlength="1500" placeholder="G+1 kothi banwani hai, naksha bhi chahiye."><?= e(($form['message'] ?? null) ?: '') ?></textarea></label>
        <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
      </div>
      <button class="btn gold full">Book free site visit</button>
    </form>
    <div class="ways">
      <a href="<?= e(tel($company['phone'])) ?>"><b><?= icon('phone') ?> Call</b><?= e($company['phone']) ?></a>
      <a href="mailto:<?= e($company['email']) ?>"><b><?= icon('mail') ?> Email</b><?= e($company['email']) ?></a>
      <a href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($company['mapQuery'])) ?>" target="_blank" rel="noopener"><b><?= icon('map-pin') ?> Office</b><?= e($company['officeShort']) ?></a>
    </div>
    <iframe class="map" title="Office ka map" loading="lazy" referrerpolicy="no-referrer" src="https://www.google.com/maps?q=<?= e(rawurlencode($company['mapQuery'])) ?>&output=embed"></iframe>
  </div>
</div></section>
<?php require __DIR__ . '/../partials/foot.php'; ?>
