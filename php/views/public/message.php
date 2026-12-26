<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec tint"><div class="wrap narrow"><div class="panel center">
  <h1 class="h2"><?= e($heading) ?></h1><p class="lead"><?= e($message) ?></p>
  <div class="actions"><a class="btn gold" href="/">Home page</a><a class="btn line" href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a></div>
</div></div></section>
<?php require __DIR__ . '/../partials/foot.php'; ?>
