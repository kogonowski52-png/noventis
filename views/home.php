<section class="hero" aria-labelledby="hero-title">
    <picture class="hero-image">
        <source media="(max-width: 650px)" srcset="/assets/hero-small.webp">
        <img src="/assets/hero.webp" alt="" width="2172" height="724" fetchpriority="high">
    </picture>
    <div class="hero-inner">
        <div class="hero-copy">
            <p class="eyebrow"><?= h(COMPANY_AREA) ?></p>
            <h1 id="hero-title"><?= nl2br(h($item['hero_title'] ?? ''), false) ?> <strong><?= h($item['hero_accent'] ?? '') ?></strong></h1>
            <ul class="hero-scope" aria-label="Zakres usług">
                <?php foreach (['Sprzątanie', 'Brukarstwo', 'Ogrodzenia', 'Instalacje', 'Zieleń i odśnieżanie'] as $label): ?><li><?= h($label) ?></li><?php endforeach ?>
            </ul>
            <div class="hero-actions">
                <a class="button button-lime" href="/wycena">Zamów wycenę <?= icon('arrow', 18) ?></a>
                <a class="button button-white" href="#formularz">Wyślij zapytanie ofertowe</a>
            </div>
        </div>
        <ul class="hero-panel" aria-label="Jak współpracujemy">
            <li><?= icon('shield', 36) ?><span>Stała obsługa<br>nieruchomości</span></li>
            <li><?= icon('clock', 36) ?><span>Sprawna reakcja<br>na zgłoszenia</span></li>
            <li><?= icon('handshake', 36) ?><span>Współpraca<br>B2B i w przetargach</span></li>
        </ul>
    </div>
</section>
<section class="home-services" id="uslugi" aria-labelledby="services-title">
    <div class="wrap service-grid">
        <div class="section-copy">
            <p class="section-kicker">Nasze usługi</p>
            <h2 id="services-title">Kompleksowe wsparcie<br> dla Twojej nieruchomości</h2>
            <p><?= h($item['intro']) ?></p>
            <a class="line-link" href="/uslugi"><span>Wszystkie usługi</span><?= icon('arrow', 15) ?></a>
            <a class="line-link" href="/assets/noventis24-katalog-uslug.pdf" download><span>Katalog usług PDF</span><?= icon('arrow', 15) ?></a>
        </div>
        <?php
        foreach ($items['uslugi'] as $slug => $service):
            if ($slug === 'ogrodzenia-i-bramy' && isset($items['uslugi']['ogrodzenia'], $items['uslugi']['bramy-i-furtki'])) continue;
        ?>
            <a class="service-card" href="/uslugi/<?= h($slug) ?>">
                <picture>
                    <?php if (isset(SERVICE_PHOTOS[$service['image'] ?? ''])): ?><source srcset="/assets/<?= h($service['image']) ?>.avif" type="image/avif"><?php endif ?>
                    <img src="<?= h(imageUrl($service['image'] ?? null)) ?>" alt="" width="504" height="333" loading="lazy" decoding="async">
                </picture>
                <span class="card-content"><?= icon($service['icon'] ?? 'wrench', 25) ?><strong><?= h($service['title']) ?></strong></span>
                <span class="card-arrow"><?= icon('arrow', 15) ?></span>
            </a>
        <?php endforeach ?>
    </div>

</section>
<section class="benefits" aria-label="Korzyści ze współpracy"><div class="wrap benefits-grid">
    <div><?= icon('award', 35) ?><span>Obsługa dopasowana<br>do potrzeb biznesu</span></div>
    <div><?= icon('layers', 35) ?><span>Szeroki zakres usług<br>w jednej firmie</span></div>
    <div><?= icon('leaf', 35) ?><span>Elastyczna współpraca<br>i indywidualne warunki</span></div>
    <div><?= icon('shield', 35) ?><span>Realizacja zleceń<br>również w trybie przetargowym</span></div>
</div></section>
<section class="home-audience" aria-labelledby="audience-title"><div class="wrap audience-grid">
    <div class="section-copy"><h2 id="audience-title">Dla kogo działamy?</h2><p>Wspieramy zarządców, instytucje i przedsiębiorstwa w codziennym funkcjonowaniu ich obiektów.</p></div>
    <?php foreach ([
        'instytucje-publiczne' => ['Instytucje', 'publiczne'],
        'przedsiebiorstwa-i-zaklady' => ['Przedsiębiorstwa', 'i zakłady'],
        'klienci-indywidualni' => ['Klienci', 'indywidualni'],
        'wspolnoty-mieszkaniowe' => ['Wspólnoty', 'mieszkaniowe'],
    ] as $slug => $parts): if (!isset($items['dla-kogo'][$slug])) continue; $entry = $items['dla-kogo'][$slug]; ?>
    <a class="audience-card" href="<?= h($slug === 'instytucje-publiczne' ? '/dla-instytucji' : '/dla-kogo/' . $slug) ?>">
        <img src="<?= h(imageUrl($entry['image'] ?? null)) ?>" alt="" width="504" height="333" loading="lazy" decoding="async">
        <span class="card-content"><?= icon($entry['icon'] ?? 'building', 28) ?><strong><?= implode(' ', $parts) === $entry['title'] ? h($parts[0]) . '<br>' . h($parts[1]) : h($entry['title']) ?></strong></span>
        <span class="card-arrow"><?= icon('arrow', 16) ?></span>
    </a>
    <?php endforeach ?>
</div></section>
<section class="wrap home-local">
    <h2>Obsługa nieruchomości w Łomży i okolicach</h2>
    <p>Pracujemy w promieniu około 100 km od Łomży, między innymi w Ostrołęce, Zambrowie, Kolnie i Grajewie.</p>
    <a class="line-link" href="/lokalnie"><span>Sprawdź obszar działania</span><?= icon('arrow', 15) ?></a>
</section>
<?php if (!empty($item['detail'])): ?><div class="wrap page-section"><div class="prose"><?php renderContent($item['detail']); ?></div></div><?php endif ?>
<?php require ROOT . '/views/pages/faq.php'; ?>
<?php if ($hasForm): inquiryForm('/'); endif ?>
<?php callout(); ?>
