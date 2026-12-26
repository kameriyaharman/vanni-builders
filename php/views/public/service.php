<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="banner"><img src="<?= e(($service['banner'] ?? null) ?: $service['image']) ?>" alt="" width="1800" height="900" fetchpriority="high">
  <div class="wrap"><div class="banner-card"><p><a href="/">Home</a> / <a href="/services">Services</a></p><h1><?= e($service['title']) ?></h1></div></div></section>
<section class="sec"><div class="wrap svc-detail">
  <div><p class="lead"><?= e($service['description']) ?></p>
    <h2 class="h4">Kya shaamil hai</h2>
    <ul class="ticks"><?php foreach (lines($service['includes']) as $x) { ?><li><?= icon('check') ?><?= e($x) ?></li><?php } ?></ul>
    <div class="actions"><a class="btn gold" href="/contact?service=<?= e($service['slug']) ?>">Free site visit book karein</a></div></div>
  <?php if (count($service['photos'])) { ?><div class="photos"><?php foreach ($service['photos'] as $p) { ?><img src="<?= e($p) ?>" alt="" width="900" height="675" loading="lazy"><?php } ?></div><?php } ?>
</div></section>
<?php if (count($packages)) { ?><?php require __DIR__ . '/../partials/packages.php'; ?><?php } ?>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
