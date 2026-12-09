<section class="hero" aria-labelledby="hero-title">
    <picture class="hero-image">
        <source media="(max-width: 650px)" srcset="/assets/hero-small.webp">
        <img src="/assets/hero.webp" alt="" width="2172" height="724" fetchpriority="high">
    </picture>
    <div class="hero-inner">
        <div class="hero-copy">
            <p class="eyebrow">Kompleksowa obsługa nieruchomości</p>
            <h1 id="hero-title"><?= nl2br(h($item['hero_title'] ?? "Zarządzaj\nnieruchomością."), false) ?><strong><?= h($item['hero_accent'] ?? 'My zajmiemy się resztą.') ?></strong></h1>
            <ul class="hero-scope" aria-label="Zakres usług">
                <?php foreach (['Sprzątanie', 'Utrzymanie terenów', 'Ogrodzenia', 'Monitoring', 'Prace techniczne'] as $label): ?><li><?= h($label) ?></li><?php endforeach ?>
            </ul>
            <div class="hero-actions">
                <a class="button button-lime" href="/wycena">Zamów wycenę <?= icon('arrow', 18) ?></a>
                <a class="button button-white" href="#uslugi">Poznaj nasze usługi</a>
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
            <p>Łączymy usługi porządkowe, techniczne i infrastrukturalne, abyś mógł skupić się na tym, co najważniejsze.</p>
            <a class="line-link" href="/uslugi"><span>Wszystkie usługi</span><?= icon('arrow', 15) ?></a>
        </div>
        <?php
        $lines = [['Utrzymanie', 'czystości'], ['Ogrodzenia', 'i bramy'], ['Monitoring', 'i bezpieczeństwo'], ['Utrzymanie', 'terenów zielonych'], ['Prace techniczne', 'i remontowe']];
        $index = 0;
        foreach (array_slice($items['uslugi'], 0, 5, true) as $slug => $item):
            $parts = $lines[$index++] ?? [$item['title'], ''];
            $customTitle = implode(' ', $parts) !== $item['title'];
        ?>
            <a class="service-card" href="/uslugi/<?= h($slug) ?>">
                <img src="<?= h(imageUrl($item['image'] ?? null)) ?>" alt="" width="504" height="333" decoding="async">
                <span class="card-content"><?= icon($item['icon'] ?? 'wrench', 25) ?><strong><?= $customTitle ? h($item['title']) : h($parts[0]) . '<br>' . h($parts[1]) ?></strong></span>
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
    <?php foreach (['spoldzielnie-mieszkaniowe' => ['Spółdzielnie', 'mieszkaniowe'], 'wspolnoty-mieszkaniowe' => ['Wspólnoty', 'mieszkaniowe'], 'przedsiebiorstwa-i-zaklady' => ['Przedsiębiorstwa', 'i zakłady'], 'instytucje-publiczne' => ['Instytucje', 'publiczne']] as $slug => $parts): if (!isset($items['dla-kogo'][$slug])) continue; $item = $items['dla-kogo'][$slug]; ?>
    <a class="audience-card" href="/dla-kogo/<?= h($slug) ?>">
        <img src="<?= h(imageUrl($item['image'] ?? null)) ?>" alt="" width="504" height="333" loading="lazy" decoding="async">
        <span class="card-content"><?= icon($item['icon'] ?? 'building', 28) ?><strong><?= implode(' ', $parts) === $item['title'] ? h($parts[0]) . '<br>' . h($parts[1]) : h($item['title']) ?></strong></span>
        <span class="card-arrow"><?= icon('arrow', 16) ?></span>
    </a>
    <?php endforeach ?>
</div></section>
<?php callout(); ?>
