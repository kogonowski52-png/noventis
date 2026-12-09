<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($metaTitle) ?></title>
    <meta name="description" content="<?= h($description) ?>">
    <?php if ($mode === 'missing'): ?><meta name="robots" content="noindex"><?php else: ?><link rel="canonical" href="<?= h(appUrl($path)) ?>"><?php endif ?>
    <meta property="og:type" content="<?= $group === 'aktualnosci' && $mode === 'detail' ? 'article' : 'website' ?>">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:site_name" content="NOVENTIS PSA">
    <meta property="og:title" content="<?= h($metaTitle) ?>">
    <meta property="og:description" content="<?= h($description) ?>">
    <meta property="og:url" content="<?= h(appUrl($path)) ?>">
    <meta property="og:image" content="<?= h(appUrl(imageUrl($item['image'] ?? null))) ?>">
    <?php if (config('GOOGLE_SITE_VERIFICATION') !== ''): ?><meta name="google-site-verification" content="<?= h(config('GOOGLE_SITE_VERIFICATION')) ?>"><?php endif ?>
    <meta name="theme-color" content="#121c23">
    <link rel="icon" type="image/svg+xml" href="/assets/logo.svg">
    <link rel="preload" href="/assets/manrope.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/site.css">
    <script type="application/ld+json"><?= json_encode($schema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <script src="/assets/site.js" defer></script>
</head>
<body<?= preg_match('/^G-[A-Z0-9]+$/D', config('GA4_ID')) ? ' data-ga="' . h(config('GA4_ID')) . '"' : '' ?>>
<?php headerView($path, $items) ?>
<main id="tresc" tabindex="-1">
<?php if ($mode === 'home'): require ROOT . '/views/home.php'; else: ?>
<section class="page-hero"><div class="wrap">
    <nav class="breadcrumb" aria-label="Ścieżka nawigacji">
        <?php foreach ($breadcrumb as $link => $label): ?><a href="<?= h($link) ?>"><?= h($label) ?></a><span aria-hidden="true">/</span><?php endforeach ?>
        <span aria-current="page"><?= h($title) ?></span>
    </nav>
    <h1><?= h($title) ?></h1><p><?= h($item['intro']) ?></p>
</div></section>
<?php if ($mode === 'listing'): ?>
    <?php require ROOT . '/views/listing.php' ?>
<?php elseif ($mode === 'detail'): ?>
    <?php require ROOT . '/views/detail.php' ?>
<?php elseif ($mode === 'o-nas' || $mode === 'kontakt'): ?>
    <section class="page-section wrap split">
        <div class="prose"><h2><?= $mode === 'o-nas' ? 'Jak pracujemy' : 'NOVENTIS PSA' ?></h2>
            <?php if ($mode === 'o-nas'): ?><p><?= h($item['detail'] ?? '') ?></p><a href="/dla-kogo">Sprawdź, dla kogo działamy</a>
            <?php else: ?><p><?= h(settings()['address'] ?? 'Łomża, Polska') ?></p><div class="contact-list"><?php companyContacts() ?></div><p><a href="/wycena?rozmowa=1#formularz">Zamów rozmowę</a></p><?php endif ?>
        </div>
        <img class="detail-image" src="/assets/hero.webp" alt="Nowoczesny obiekt biurowy, zdjęcie poglądowe" width="1000" height="333" loading="lazy">
    </section>
<?php elseif ($mode === 'polityka-prywatnosci' || $mode === 'cookies'): ?>
    <?php require ROOT . '/views/legal.php' ?>
<?php elseif ($mode === 'missing'): ?>
    <section class="page-section wrap"><a class="button button-dark" href="/">Wróć na stronę główną <?= icon('arrow', 16) ?></a></section>
<?php endif ?>
<?php if ($hasForm): inquiryForm($path, $group === 'uslugi' ? $slug : null); endif ?>
<?php if (in_array($mode, ['listing', 'o-nas'], true)): callout(); endif ?>
<?php endif ?>
</main>
<?php footerView() ?>
</body>
</html>
