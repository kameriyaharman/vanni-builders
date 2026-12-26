<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec"><div class="wrap">
  <div class="page-head"><p class="eyebrow"><?= e($content['services']['eyebrow']) ?></p><h1 class="h2"><?= e($content['services']['title']) ?></h1></div>
  <div class="svc-list"><?php foreach ($services as $s) { ?>
    <a class="card" href="/services/<?= e($s['slug']) ?>"><img src="<?= e($s['image']) ?>" alt="" width="900" height="675"><div><h2><?= e($s['title']) ?></h2><p><?= e($s['short']) ?></p><span class="more">Learn more <?= icon('arrow-right') ?></span></div></a><?php } ?></div>
</div></section>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
