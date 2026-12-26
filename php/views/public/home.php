<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="hero">
  <img class="hero-img" src="<?= e($content['hero']['image']) ?>" alt="" width="1600" height="1200" fetchpriority="high">
  <div class="wrap"><div class="hero-card">
    <p class="eyebrow desk"><?= e($content['hero']['eyebrow']) ?></p>
    <h1><?= e($content['hero']['title']) ?></h1>
    <p class="desk lead"><?= e($content['hero']['text']) ?></p>
    <p class="mob"><?= e($content['hero']['mobileText']) ?></p>
    <div class="actions desk"><a class="btn gold" href="/cost-calculator">Get free estimate</a><a class="btn navy" href="/projects">View projects</a><a class="btn wa" href="<?= e($waHello) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a></div>
  </div></div>
</section>
<div class="wrap hero-m mob"><a class="btn gold" href="/cost-calculator">Free estimate</a><a class="btn wa" href="<?= e($waHello) ?>" target="_blank" rel="noopener" aria-label="WhatsApp karein"><?= icon('whatsapp') ?></a></div>
<div class="wrap"><dl class="stats"><?php foreach ($content['stats'] as $s) { ?><div><dd><?= e($s['value']) ?></dd><dt><?= e($s['label']) ?></dt></div><?php } ?></dl></div>

<section class="sec sec-services"><div class="wrap">
  <div class="center"><p class="eyebrow"><?= e($content['services']['eyebrow']) ?></p><h2 class="h2"><?= e($content['services']['title']) ?></h2></div>
  <div class="grid4 svc-grid"><?php foreach ($services as $s) { ?>
    <a class="card svc" href="/services/<?= e($s['slug']) ?>">
      <img src="<?= e($s['image']) ?>" alt="" width="900" height="675" loading="lazy"><span class="svc-ic"><?= icon($s['icon']) ?></span>
      <div class="card-body"><h3><?= e($s['title']) ?></h3><p><?= e($s['short']) ?></p><span class="more">Learn more <?= icon('arrow-right') ?></span></div>
    </a><?php } ?></div>
</div></section>

<section class="sec tint"><div class="wrap why">
  <div class="photos"><?php foreach ($content['why']['photos'] as $p) { ?><img src="<?= e($p) ?>" alt="" width="900" height="675" loading="lazy"><?php } ?></div>
  <div><p class="eyebrow"><?= e($content['why']['eyebrow']) ?></p><h2 class="h2"><?= e($content['why']['title']) ?></h2>
    <ul class="why-list"><?php foreach ($content['why']['items'] as $i) { ?><li><span><?= icon($i['icon']) ?></span><div><h3><?= e($i['title']) ?></h3><p><?= e($i['text']) ?></p></div></li><?php } ?></ul></div>
</div></section>

<section class="sec"><div class="wrap">
  <div class="center"><p class="eyebrow"><?= e($content['process']['eyebrow']) ?></p><h2 class="h2"><?= e($content['process']['title']) ?></h2></div>
  <ol class="steps"><?php foreach ($content['process']['steps'] as $i => $s) { ?><li><span><?= e($i + 1) ?></span><div><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></div></li><?php } ?></ol>
</div></section>

<?php if (count($projects)) { ?>
<section class="sec tint"><div class="wrap">
  <div class="row head"><div><p class="eyebrow"><?= e($content['projects']['eyebrow']) ?></p><h2 class="h2"><?= e($content['projects']['title']) ?></h2></div><a class="btn line" href="/projects">All projects <?= icon('arrow-right') ?></a></div>
  <div class="grid3"><?php foreach ($projects as $p) { ?><?php require __DIR__ . '/../partials/project-card.php'; ?><?php } ?></div>
</div></section>
<?php } ?>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
