<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($meta['title']) ?></title>
    <meta name="description" content="<?= h($meta['description']) ?>">
    <meta name="robots" content="<?= $meta['index'] ? 'index,follow' : ($preventCrawling ? 'noindex,nofollow' : 'noindex,follow') ?>">
    <?php if (!$preview && $mode !== 'missing'): ?><link rel="canonical" href="<?= h($meta['canonical']) ?>"><?php endif ?>
    <meta property="og:type" content="<?= $group === 'aktualnosci' && $mode === 'detail' ? 'article' : 'website' ?>">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:site_name" content="<?= h(COMPANY_BRAND) ?>">
    <meta property="og:title" content="<?= h($meta['og_title']) ?>">
    <meta property="og:description" content="<?= h($meta['og_description']) ?>">
    <meta property="og:url" content="<?= h($meta['canonical']) ?>">
    <meta property="og:image" content="<?= h($meta['image']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= h($meta['og_title']) ?>">
    <meta name="twitter:description" content="<?= h($meta['og_description']) ?>">
    <meta name="twitter:image" content="<?= h($meta['image']) ?>">
    <?php if (!$preview && searchVerification() !== ''): ?><meta name="google-site-verification" content="<?= h(searchVerification()) ?>"><?php endif ?>
    <meta name="theme-color" content="#121c23">
    <link rel="icon" type="image/svg+xml" href="/assets/logo.svg">
    <link rel="preload" href="/assets/manrope.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/site.css">
    <?php if (!$preview && $mode !== 'missing'): ?><script type="application/ld+json"><?= json_encode($schema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif ?>
    <script src="/assets/site.js" defer></script>
</head>
<body<?= (!$preview && $mode !== 'missing' && analyticsId() !== '') ? ' data-ga="' . h(analyticsId()) . '"' : '' ?>>
<?php headerView($path, $items) ?>
<?php if ($preview): ?><div class="preview-strip">Podgląd w panelu <a href="/admin/tresci?rodzaj=<?= h($slug === null ? 'strony' : $group) ?>&amp;wpis=<?= h($slug ?? ($path === '/' ? 'start' : $group)) ?>">Wróć do edytora</a></div><?php endif ?>
<main id="tresc" tabindex="-1">
<?php if ($mode === 'home'): ?>
    <?php require ROOT . '/views/home.php'; ?>
<?php else: ?>
<section class="page-hero<?= $mode === 'detail' ? ' page-hero-detail' : '' ?>"><div class="wrap">
    <nav class="breadcrumb" aria-label="Ścieżka nawigacji">
        <?php foreach ($breadcrumb as $link => $label): ?><a href="<?= h($link) ?>"><?= h($label) ?></a><span aria-hidden="true">/</span><?php endforeach ?>
        <span aria-current="page"><?= h($title) ?></span>
    </nav>
    <h1><?= h($title) ?></h1><p><?= h($item['intro']) ?></p>
</div></section>
<?php if ($mode === 'listing'): ?>
    <?php require ROOT . '/views/listing.php' ?>
<?php elseif ($mode === 'detail'): ?>
    <?php require ROOT . '/views/pages/' . $group . '.php' ?>
    <?php if ($related): ?>
        <section class="wrap page-section related-pages"><h2>Powiązane strony</h2><ul>
            <?php foreach ($related as $url => $label): ?><li><a href="<?= h($url) ?>"><?= h($label) ?> <?= icon('arrow', 16) ?></a></li><?php endforeach ?>
        </ul></section>
    <?php endif ?>
<?php elseif ($mode === 'dla-instytucji'): ?>
    <?php require ROOT . '/views/pages/dla-instytucji.php'; ?>
<?php elseif ($mode === 'o-nas' || $mode === 'kontakt'): ?>
    <section class="page-section wrap split">
        <div class="prose"><h2><?= $mode === 'o-nas' ? 'Jak pracujemy' : COMPANY_NAME ?></h2>
            <?php if ($mode === 'o-nas'): ?><?php renderContent($item['detail'] ?? ''); ?>
                <?php $company = settings(); foreach (['certificates' => 'Certyfikaty', 'references' => 'Referencje'] as $field => $label): ?>
                    <?php if (!empty($company[$field])): ?><h3><?= h($label) ?></h3><p><?= h($company[$field]) ?></p><?php endif ?>
                <?php endforeach ?>
                <a href="/dla-kogo">Sprawdź, dla kogo działamy</a>
            <?php else: ?><p>Adres siedziby: <?= h(settings()['address']) ?>.</p><div class="contact-list"><?php companyContacts() ?></div>
                <p>WWW: <a href="https://noventis24.pl">noventis24.pl</a><br>Obszar działania: <?= h(COMPANY_AREA) ?>.</p>
                <p><a href="/wycena#formularz">Zamów wycenę</a> · <a href="/dla-instytucji">Zapytania instytucji publicznych</a></p><?php renderContent($item['detail'] ?? ''); ?><p><a href="/wycena?rozmowa=1#formularz">Zamów rozmowę</a></p><?php endif ?>
        </div>
        <img class="detail-image" src="/assets/hero.webp" alt="Nowoczesny obiekt biurowy, zdjęcie poglądowe" width="1000" height="333" loading="lazy">
    </section>
<?php elseif ($mode === 'polityka-prywatnosci' || $mode === 'cookies'): ?>
    <?php require ROOT . '/views/legal.php' ?>
<?php elseif ($mode === 'wycena' && !empty($item['detail'])): ?>
    <div class="wrap page-section"><div class="prose"><?php renderContent($item['detail']); ?></div></div>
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
