<section class="cta"><div class="wrap">
  <div><h2><?= e($content['cta']['title']) ?></h2><p><?= e($content['cta']['text']) ?></p></div>
  <div class="actions"><a class="btn gold" href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a><a class="btn wa" href="<?= e($waHello) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a></div>
</div></section>
