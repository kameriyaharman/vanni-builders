<?php require __DIR__ . '/_top.php'; ?>
<?php $qs = fn (array $o) => e(http_build_query(array_filter([...['status' => $status, 'q' => $q], ...$o]))); ?>
<section class="box"><div class="row wrap"><nav class="chips" aria-label="Status filter"><a href="?<?= $qs(['status' => '']) ?>" class="<?= e($status ? '' : 'on') ?>">All</a><?php foreach (ENQUIRY_STATUS as $k => $l) { ?><a href="?<?= $qs(['status' => $k]) ?>" class="<?= e($status === $k ? 'on' : '') ?>"><?= e($l) ?></a><?php } ?></nav>
<div class="row"><a class="btn sm line" href="/admin/enquiries.csv?<?= $qs([]) ?>"><?= icon('download') ?>Excel (CSV)</a><a class="btn sm" href="/admin/enquiries/new"><?= icon('plus') ?>Nayi enquiry</a></div></div>
<form class="search" method="get"><input type="hidden" name="status" value="<?= e($status) ?>"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Naam, mobile, location ya EQ number" aria-label="Search"><button class="btn line"><?= icon('search') ?>Search</button></form>
<?php if (count($rows)) { ?><?php require __DIR__ . '/_rows.php'; ?><?php } else { ?><p class="mute">Koi enquiry nahi mili.</p><?php } ?>
<div class="row"><span class="mute"><?= e($total) ?> enquiries</span><?php if ($pages > 1) { ?><span><?php if ($page > 1) { ?><a class="btn sm line" href="?<?= $qs(['page' => $page - 1]) ?>">Pichhla</a><?php } ?> <?= e($page) ?> / <?= e($pages) ?> <?php if ($page < $pages) { ?><a class="btn sm line" href="?<?= $qs(['page' => $page + 1]) ?>">Agla</a><?php } ?></span><?php } ?></div></section>
<?php require __DIR__ . '/_end.php'; ?>
