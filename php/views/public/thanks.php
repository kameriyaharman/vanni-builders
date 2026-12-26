<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec tint"><div class="wrap narrow"><div class="panel center thanks">
  <span class="done"><?= icon('check') ?></span>
  <h1 class="h2">Dhanyavaad, <?= e($enquiry['name']) ?></h1>
  <p class="lead">Aapki enquiry mil gayi. Number hai <b>EQ-<?= e($enquiry['id']) ?></b>. <?= e($company['founder']) ?> aapko <?= e($enquiry['mobile']) ?> par call karenge.</p>
  <p>Jaldi jawab ke liye yahi details WhatsApp par bhi bhej dein.</p>
  <div class="actions"><a class="btn wa" href="<?= e($waLink) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp par bhejein</a><a class="btn line" href="/">Home page</a></div>
</div></div></section>
<?php require __DIR__ . '/../partials/foot.php'; ?>
