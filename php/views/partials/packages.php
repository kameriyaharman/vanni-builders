<section class="sec tint"><div class="wrap">
  <p class="eyebrow">Construction packages</p>
  <h2 class="h2">Per sq ft rate — sab kuch likhit</h2>
  <div class="grid3 packs">
    <?php foreach ($packages as $p) { ?>
    <article class="card pack <?= e($p['popular'] ? 'popular' : '') ?>">
      <div class="row"><h3><?= e($p['name']) ?></h3><?php if ($p['popular']) { ?><span class="badge pop">Popular</span><?php } ?></div>
      <p class="rate"><b><?= e(inr($p['rate'])) ?></b> / sq ft</p>
      <ul><?php foreach (lines($p['features']) as $f) { ?><li><?= icon('check') ?><?= e($f) ?></li><?php } ?></ul>
      <a class="btn gold" href="/cost-calculator?package=<?= e($p['id']) ?>">Get quote</a>
    </article>
    <?php } ?>
  </div>
  <p class="note"><?= e($calcSettings['rateNote']) ?></p>
</div></section>
