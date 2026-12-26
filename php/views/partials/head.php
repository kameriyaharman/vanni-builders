<!doctype html>
<html lang="hi-Latn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(str_contains($title, $company['name']) ? $title : "$title | {$company['name']}") ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!$indexable) { ?><meta name="robots" content="noindex"><?php } ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($base) ?>/img/og.jpg">
<meta name="theme-color" content="#1b2a4b">
<link rel="icon" href="/img/icon.png">
<link rel="apple-touch-icon" href="/img/icon.png">
<link rel="preload" href="/fonts/jakarta.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/css/site.css?v=<?= e($v) ?>">
<script src="/js/site.js?v=<?= e($v) ?>" defer></script>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'GeneralContractor', 'name' => $company['name'], 'url' => $base, 'telephone' => "+91 {$company['phone']}", 'email' => $company['email'],
    'image' => "$base/img/og.jpg", 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $company['address'], 'addressLocality' => 'Hisar', 'addressRegion' => 'Haryana', 'addressCountry' => 'IN'],
], JSON_OPTS | JSON_HEX_TAG) ?></script>
</head>
<body class="<?= e($nav === 'home' ? 'is-home' : 'is-inner') ?>">
<a class="skip" href="#main">Seedha content par jaayein</a>
<div class="topbar"><div class="wrap">
  <span><?= icon('map-pin') ?> <?= e($company['address']) ?></span>
  <span class="topbar-r"><a href="mailto:<?= e($company['email']) ?>"><?= icon('mail') ?> <?= e($company['email']) ?></a><a href="<?= e(tel($company['phone'])) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a></span>
</div></div>
<header class="header"><div class="wrap">
  <a class="logo" href="/"><img src="/img/logo.webp" width="362" height="290" alt="<?= e($company['name']) ?> — home"></a>
  <?php if ($nav !== 'home') { ?>
  <div class="mbar"><a href="<?= $nav === 'services' && $path !== '/services' ? '/services' : ($nav === 'projects' && $path !== '/projects' ? '/projects' : '/') ?>" aria-label="Peeche jaayein"><?= icon('arrow-left') ?></a><span><?= e(($bar ?? null) ?: $title) ?></span></div>
  <?php } ?>
  <button class="burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="nav"><?= icon('menu') ?></button>
  <nav class="nav" id="nav" aria-label="Main menu">
    <?php foreach ([['home', '/', 'Home'], ['about', '/about', 'About'], ['services', '/services', 'Services'], ['projects', '/projects', 'Projects'], ['calculator', '/cost-calculator', 'Cost calculator'], ['contact', '/contact', 'Contact']] as [$k, $href, $label]) { ?>
    <a href="<?= e($href) ?>" <?php if ($nav === $k) { ?>class="on" aria-current="page"<?php } ?>><?= e($label) ?></a>
    <?php } ?>
  </nav>
  <a class="btn gold header-cta" href="/contact"><?= icon('phone') ?> Free site visit</a>
</div></header>
<main id="main">
