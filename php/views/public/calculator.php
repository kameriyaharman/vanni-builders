<?php require __DIR__ . '/../partials/head.php'; ?>
<?php if ($calc) { ?>
<section class="sec tint"><div class="wrap narrow"><?php $heading = 'h1'; require __DIR__ . '/../partials/calculator.php'; ?></div></section>
<?php require __DIR__ . '/../partials/packages.php'; ?>
<?php } else { ?><section class="sec"><div class="wrap"><h1 class="h2">Cost calculator</h1><p class="lead">Rates update ho rahe hain. Estimate ke liye humse seedha baat karein.</p></div></section><?php } ?>
<?php require __DIR__ . '/../partials/cta.php'; ?>
<?php require __DIR__ . '/../partials/foot.php'; ?>
