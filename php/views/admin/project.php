<?php require __DIR__ . '/_top.php'; ?>
<form class="box slim" method="post"><?php require __DIR__ . '/_csrf.php'; ?><div class="f2">
<label>Name<input name="name" value="<?= e($p['name']) ?>" required maxlength="100"></label>
<label>Type<select name="type"><?php foreach (TYPES as $k => $l) { ?><option value="<?= e($k) ?>" <?= e($k === $p['type'] ? 'selected' : '') ?>><?= e($l) ?></option><?php } ?></select></label>
<label>Location<input name="location" value="<?= e($p['location']) ?>" maxlength="120"></label><label>Built-up<input name="built_up" value="<?= e($p['built_up']) ?>" placeholder="3,200 sq ft" maxlength="60"></label>
<label>Floors<input name="floors" value="<?= e($p['floors']) ?>" placeholder="G+1" maxlength="30"></label><label>Package<select name="package"><option value="">–</option><?php foreach (array_unique(array_filter([...$packages, $p['package']])) as $n) { ?><option <?= e($n === $p['package'] ? 'selected' : '') ?>><?= e($n) ?></option><?php } ?></select></label>
<label>Status<select name="status"><?php foreach (PROJECT_STATUS as $k => $l) { ?><option value="<?= e($k) ?>" <?= e($k === $p['status'] ? 'selected' : '') ?>><?= e($l) ?></option><?php } ?></select></label><label>Kab poora hua<input name="completed_on" value="<?= e($p['completed_on']) ?>" placeholder="Oct 2026" maxlength="40"></label>
<label>Duration<input name="duration" value="<?= e($p['duration']) ?>" placeholder="11 months" maxlength="60"></label><label>Show on home<select name="show_home"><option value="1" <?= e($p['show_home'] ? 'selected' : '') ?>>Yes</option><option value="0" <?= e($p['show_home'] ? '' : 'selected') ?>>No</option></select></label>
<label class="wide">Description<textarea name="description" rows="3"><?= e($p['description']) ?></textarea></label>
<label class="wide">Construction timeline<textarea name="timeline" rows="4" placeholder="Foundation | Month 1–2"><?= e($p['timeline']) ?></textarea><small>Har line me ek stage. Stage aur samay ke beech | lagayein.</small></label>
<label>Order<input type="number" min="0" name="sort" value="<?= e($p['sort']) ?>"><small>Chhota number pehle dikhega.</small></label></div>
<h2>Photos</h2><p class="mute">Pehli photo cover banegi.</p><?php $name = 'photos[]'; $photos = $p['photos']; $max = 24; require __DIR__ . '/_picker.php'; ?>
<div class="row start"><button class="btn">Save</button><?php if (!empty($p['id'])) { ?><a class="btn line" href="/projects/<?= e($p['slug']) ?>" target="_blank" rel="noopener">Website par dekhein</a><?php } ?></div></form>
<?php if (!empty($p['id'])) { ?><form method="post" action="/admin/projects/<?= e($p['id']) ?>/delete" data-confirm><?php require __DIR__ . '/_csrf.php'; ?><button class="btn sm danger"><?= icon('trash-2') ?>Project hatayein</button></form><?php } ?>
<?php require __DIR__ . '/_end.php'; ?>
