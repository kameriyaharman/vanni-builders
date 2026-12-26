<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec"><div class="wrap">
  <div class="row head"><div class="page-head"><p class="eyebrow">Portfolio</p><h1 class="h2">Our Projects</h1></div>
    <nav class="chips" aria-label="Projects filter"><?php foreach ($filters as $k => $label) { ?><a href="/projects<?= $k === 'all' ? '' : "?filter=$k" ?>" <?php if ($k === $filter) { ?>class="on" aria-current="true"<?php } ?>><?= e($label) ?></a><?php } ?></nav></div>
  <?php if (count($projects)) { ?><div class="grid3"><?php foreach ($projects as $p) { ?><?php require __DIR__ . '/../partials/project-card.php'; ?><?php } ?></div>
  <?php } else { ?><p class="empty">Is category me abhi koi project nahi hai. <a href="/projects">Saare projects dekhein</a></p><?php } ?>
</div></section>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
