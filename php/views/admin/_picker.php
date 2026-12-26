<div class="picker" data-picker="<?= e($name) ?>" data-max="<?= e($max) ?>">
  <div class="picker-list"><?php foreach (array_filter($photos) as $url) { ?><figure><img src="<?= e($url) ?>" alt=""><input type="hidden" name="<?= e($name) ?>" value="<?= e($url) ?>"><button type="button" data-remove aria-label="Photo hatayein"><?= icon('x') ?></button><?php if ($max > 1) { ?><button type="button" data-first>Pehle lagayein</button><?php } ?></figure><?php } ?></div>
  <div class="picker-add"><label class="btn sm line"><?= icon('upload') ?>Upload<input type="file" accept="image/*" <?= e($max > 1 ? 'multiple' : '') ?>></label><button type="button" class="btn sm line" data-library><?= icon('image') ?>Gallery se chunein</button><span data-msg role="status"></span></div>
  <div class="library" hidden></div>
</div>
