<?php require __DIR__ . '/../partials/head.php'; ?>
<section class="sec"><div class="wrap about">
  <div><p class="eyebrow">About us</p><h1 class="h2"><?= e($content['about']['title']) ?></h1><p class="lead"><?= e($content['about']['text']) ?></p>
    <div class="values"><?php foreach ($content['about']['values'] as $x) { ?><div class="card"><h2><?= e($x['title']) ?></h2><p><?= e($x['text']) ?></p></div><?php } ?></div></div>
  <div class="about-photo"><img src="<?= e($content['about']['image']) ?>" alt="" width="900" height="675">
    <div class="founder"><strong><?= e($company['founder']) ?></strong><span>Founder, <?= e($company['name']) ?></span><a href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a></div></div>
</div></section>
<section class="sec tint"><div class="wrap">
  <h2 class="eyebrow">Our team</h2>
  <div class="grid4 team"><?php foreach ($content['team'] as $t) { ?><div class="card">
    <?php if ($t['photo']) { ?><img src="<?= e($t['photo']) ?>" alt="" width="108" height="108" loading="lazy"><?php } else { ?><span class="avatar"><?php if ($t['icon']) { ?><?= icon($t['icon']) ?><?php } else { ?><?= e(mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', $t['name']), 0, 2))))) ?><?php } ?></span><?php } ?>
    <h3><?= e($t['name']) ?></h3><p><?= e($t['role']) ?></p></div><?php } ?></div>
</div></section>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
