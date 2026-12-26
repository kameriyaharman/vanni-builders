<a class="card project-card" href="/projects/<?= e($p['slug']) ?>">
  <img src="<?= e(($p['photos'][0] ?? null) ?: '/img/seed/blueprint.webp') ?>" alt="" width="900" height="675" loading="lazy">
  <div class="card-body">
    <div class="row"><h3><?= e($p['name']) ?></h3><span class="badge <?= e($p['status']) ?>"><?= e(PROJECT_STATUS[$p['status']]) ?></span></div>
    <p><?= e(projectMeta($p)) ?></p>
  </div>
</a>
