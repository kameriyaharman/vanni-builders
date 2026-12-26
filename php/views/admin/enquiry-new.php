<?php require __DIR__ . '/_top.php'; ?>
<form class="box slim" method="post"><?php require __DIR__ . '/_csrf.php'; ?><p class="mute">Call ya WhatsApp par aayi enquiry yahan jodein.</p><div class="f2">
<label>Name<input name="name" value="<?= e($form['name']) ?>" required maxlength="80"></label><label>Mobile<input name="mobile" type="tel" value="<?= e($form['mobile']) ?>" required maxlength="20"></label>
<label>Source<select name="source"><?php foreach (SOURCES as $k => $l) { ?><option value="<?= e($k) ?>" <?= e($k === $form['source'] ? 'selected' : '') ?>><?= e($l) ?></option><?php } ?></select></label>
<label>Service<select name="service"><?php foreach ($services as $s) { ?><option <?= e($s === $form['service'] ? 'selected' : '') ?>><?= e($s) ?></option><?php } ?></select></label>
<label>Location<input name="location" value="<?= e($form['location']) ?>" maxlength="120"></label><label>Size<input name="size" value="<?= e($form['size']) ?>" maxlength="60"></label>
<label class="wide">Message<textarea name="message" rows="3"><?= e($form['message']) ?></textarea></label></div><button class="btn">Save</button></form>
<?php require __DIR__ . '/_end.php'; ?>
