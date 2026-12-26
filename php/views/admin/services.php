<?php require __DIR__ . '/_top.php'; ?>
<div class="row"><p class="mute"><?= e(count($services)) ?> services</p><a class="btn" href="/admin/services/new"><?= icon('plus') ?>Nayi service</a></div>
<div class="tiles"><?php foreach ($services as $s) { ?><a class="box tile" href="/admin/services/<?= e($s['id']) ?>"><img src="<?= e($s['image']) ?>" alt="" loading="lazy"><div><b><?= e($s['title']) ?></b><p><?= e($s['short']) ?></p><?php if (!$s['active']) { ?><span class="badge s-lost">Chhupi hui</span><?php } ?></div></a><?php } ?></div>
<?php require __DIR__ . '/_end.php'; ?>
