<?php require __DIR__ . '/_top.php'; ?>
<form class="box slim" method="post"><?php require __DIR__ . '/_csrf.php'; ?><div class="f2">
<label>Name<input name="title" value="<?= e($s['title']) ?>" required maxlength="80"></label><label>Icon<select name="icon"><?php foreach (SERVICE_ICONS as $k) { ?><option <?= e($k === $s['icon'] ? 'selected' : '') ?>><?= e($k) ?></option><?php } ?></select></label>
<label class="wide">Chhota description<input name="short" value="<?= e($s['short']) ?>" maxlength="200"></label><label class="wide">Poora description<textarea name="description" rows="4"><?= e($s['description']) ?></textarea></label>
<label class="wide">Kya shaamil hai (har line me ek)<textarea name="includes" rows="8"><?= e($s['includes']) ?></textarea></label>
<label>Packages dikhayein<select name="show_packages"><option value="1" <?= e($s['show_packages'] ? 'selected' : '') ?>>Yes</option><option value="0" <?= e($s['show_packages'] ? '' : 'selected') ?>>No</option></select></label>
<label>Website par<select name="active"><option value="1" <?= e($s['active'] ? 'selected' : '') ?>>Dikhayein</option><option value="0" <?= e($s['active'] ? '' : 'selected') ?>>Chhupayein</option></select></label><label>Order<input type="number" min="0" name="sort" value="<?= e($s['sort']) ?>"></label></div>
<h2>Card photo</h2><?php $name = 'image'; $photos = [$s['image']]; $max = 1; require __DIR__ . '/_picker.php'; ?><h2>Banner</h2><?php $name = 'banner'; $photos = [$s['banner']]; $max = 1; require __DIR__ . '/_picker.php'; ?><h2>Page ki photos</h2><?php $name = 'photos[]'; $photos = $s['photos']; $max = 8; require __DIR__ . '/_picker.php'; ?>
<div class="row start"><button class="btn">Save</button><?php if (isset($s['id']) && $s['active']) { ?><a class="btn line" href="/services/<?= e($s['slug']) ?>" target="_blank" rel="noopener">Website par dekhein</a><?php } ?></div></form>
<?php if (!empty($s['id'])) { ?><form method="post" action="/admin/services/<?= e($s['id']) ?>/delete" data-confirm><?php require __DIR__ . '/_csrf.php'; ?><button class="btn sm danger"><?= icon('trash-2') ?>Service hatayein</button></form><?php } ?>
<?php require __DIR__ . '/_end.php'; ?>
