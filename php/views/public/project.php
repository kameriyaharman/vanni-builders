<?php require __DIR__ . '/../partials/head.php'; ?>
<?php $rows = array_filter([
    'Location' => $project['location'], 'Type' => implode(' · ', array_filter([TYPES[$project['type']], $project['floors']])), 'Built-up' => $project['built_up'],
    'Package' => $project['package'], 'Duration' => $project['duration'], 'Status' => implode(' — ', array_filter([PROJECT_STATUS[$project['status']], $project['completed_on']])),
], 'strlen'); ?>
<section class="sec tint"><div class="wrap proj">
  <div class="gallery" data-gallery>
    <img class="gallery-main" src="<?= e(($project['photos'][0] ?? null) ?: '/img/seed/blueprint.webp') ?>" alt="<?= e($project['name']) ?>" width="900" height="675">
    <?php if (count($project['photos']) > 1) { ?><div class="thumbs"><?php foreach ($project['photos'] as $i => $p) { ?><a href="<?= e($p) ?>" class="<?= e($i === 0 ? 'on' : '') ?>" aria-label="Photo <?= e($i + 1) ?>"><img src="<?= e($p) ?>" alt="" width="900" height="675" loading="lazy"></a><?php } ?></div><?php } ?>
  </div>
  <div><p class="eyebrow">Project detail</p><h1 class="h2"><?= e($project['name']) ?></h1>
    <dl class="card facts"><?php foreach ($rows as $k => $val) { ?><div><dt><?= e($k) ?></dt><dd><?= e($val) ?></dd></div><?php } ?></dl>
    <?php if ($project['description']) { ?><p class="lead pre"><?= e($project['description']) ?></p><?php } ?>
    <?php if (lines($project['timeline'])) { ?><h2 class="h4">Construction timeline</h2>
    <ol class="timeline"><?php foreach (lines($project['timeline']) as $l) { [$stage, $when] = array_pad(explode('|', $l, 2), 2, ''); ?><li><b><?= e(trim($stage)) ?></b><?php if ($when !== '') { ?> · <?= e(trim($when)) ?><?php } ?></li><?php } ?></ol><?php } ?>
    <div class="actions"><a class="btn gold" href="/contact">Aisa ghar banwana hai</a><a class="btn line" href="/projects">All projects</a></div></div>
</div></section>
<?php if (count($others)) { ?><section class="sec"><div class="wrap"><h2 class="h2">Aur projects</h2><div class="grid3 gap-top"><?php foreach ($others as $p) { ?><?php require __DIR__ . '/../partials/project-card.php'; ?><?php } ?></div></div></section><?php } ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
