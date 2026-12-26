</main>
<footer class="footer">
  <div class="wrap footer-grid">
    <div>
      <img class="footer-logo" src="/img/logo.webp" width="362" height="290" alt="<?= e($company['name']) ?>" loading="lazy">
      <p><?= e($company['tagline']) ?></p>
    </div>
    <div><h2>Services</h2><?php foreach ($services as $s) { ?><a href="/services/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a><?php } ?></div>
    <div><h2>Quick links</h2><a href="/about">About</a><a href="/services">Services</a><a href="/projects">Projects</a><a href="/cost-calculator">Cost calculator</a><a href="/contact">Contact</a></div>
    <div><h2>Contact</h2><strong><?= e($company['founder']) ?></strong>
      <a href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a>
      <a href="mailto:<?= e($company['email']) ?>"><?= icon('mail') ?> <?= e($company['email']) ?></a>
      <a href="https://www.instagram.com/vaanibuilders0013/" target="_blank" rel="noopener" aria-label="Instagram @vaanibuilders0013"><?= icon('instagram') ?> @vaanibuilders0013</a>
      <span><?= icon('map-pin') ?> <?= e($company['address']) ?></span></div>
  </div>
  <div class="footer-end"><div class="wrap"><span>© <?= ist()->format('Y') ?> <?= e($company['name']) ?>, Hisar</span><span>Developed by <strong>Custom E Solution</strong></span><span><?= e($content['hero']['title']) ?></span></div></div>
</footer>
<div class="float">
  <a class="float-call" href="<?= e(tel($company['phone'])) ?>" aria-label="Call karein"><?= icon('phone') ?></a>
  <a class="float-wa" href="<?= e($waHello) ?>" target="_blank" rel="noopener" aria-label="WhatsApp karein"><?= icon('whatsapp') ?></a>
</div>
<nav class="tabs" aria-label="Quick menu">
  <?php foreach ([['home', '/', 'house', 'Home'], ['services', '/services', 'hammer', 'Services'], ['projects', '/projects', 'construction', 'Projects'], ['contact', '/contact', 'phone', 'Contact']] as [$k, $href, $ic, $label]) { ?>
  <a href="<?= e($href) ?>" <?php if ($nav === $k) { ?>class="on"<?php } ?>><?= icon($ic) ?><?= e($label) ?></a>
  <?php } ?>
</nav>
</body>
</html>
