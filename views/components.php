<?php
function icon(string $name, int $size = 24): string
{
    $paths = [
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'shield' => '<path d="M12 2c3 2 6 3 9 3v6c0 5-4 9-9 11-5-2-9-6-9-11V5c3 0 6-1 9-3Z"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 3"/>',
        'handshake' => '<path d="m2 12 4-6 4 2m4 0 4-2 4 6-4 3-5-4-3 2-2-2 4-4 5 1m-15 4 7 7 2-1 2 1 5-4m-13-1 3-2m-1 4 3-2m0 4 3-2"/>',
        'sparkle' => '<path d="M10 3c0 6-2 8-7 9 5 1 7 3 7 9 1-6 3-8 8-9-5-1-7-3-8-9Zm9-2 1 3 3 1-3 1-1 3-1-3-3-1 3-1Zm0 15 1 2 2 1-2 1-1 2-1-2-2-1 2-1Z"/>',
        'fence' => '<path d="M2 9h20M2 16h20M4 22V6l2-3 2 3v16m2 0V6l2-3 2 3v16m2 0V6l2-3 2 3v16M2 22h20"/>',
        'camera' => '<path d="m2 8 15-5 4 8-15 6zM17 13v5h5m-18-6-2 5 4 2 3-3"/>',
        'leaf' => '<path d="M3 21C9 11 13 10 18 7M7 17c-4-2-3-8 1-11 4-3 9-2 13-4-1 9-3 15-8 17-3 1-5 0-6-2Z"/>',
        'wrench' => '<path d="M21 3a6 6 0 0 1-8 8l-8 9a2 2 0 0 1-3-3l9-8a6 6 0 0 1 8-8l-4 4 3 3z"/>',
        'award' => '<path d="m8 15-2 7 4-2 2 2 2-6m0 0 2 6 2-2 3 1-3-7M12 2l2 1 3 0 1 3 2 2-1 3v3l-3 1-2 2-3-1-3 1-2-2-3-1V10L2 8l2-2 1-3h3z"/><circle cx="11" cy="9" r="4"/>',
        'layers' => '<path d="m12 2 10 5-10 5L2 7zM2 12l10 5 10-5M2 17l10 5 10-5"/>',
        'building' => '<path d="M2 22h20M4 22V8h4m0 14V3h9v19m0-14h3v14m-9-15v1m3-1v1m-3 3v1m3-1v1m-3 3v1m3-1v1m-2 6v-3"/>',
        'users' => '<circle cx="12" cy="7" r="3"/><path d="M6 22v-3a6 6 0 0 1 12 0v3H6ZM2 17v-2a4 4 0 0 1 5-4m15 6v-2a4 4 0 0 0-5-4"/><circle cx="5" cy="7" r="2"/><circle cx="19" cy="7" r="2"/>',
        'factory' => '<path d="M2 21V10l7-4v5l7-4v4l3-1 1-8h2v19ZM5 16v2m5-2v2m5-2v2"/>',
        'landmark' => '<path d="m2 8 10-6 10 6H2Zm2 11h16M2 22h20M6 9v9m4-9v9m4-9v9m4-9v9"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="1"/><path d="M7 2v6m10-6v6M3 10h18m-14 4h1m4 0h1m4 0h1m-11 3h1m4 0h1"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'phone' => '<path d="m4 3 4-1 3 6-3 2a13 13 0 0 0 6 6l2-3 6 3-1 4c-9 4-21-8-17-17Z"/>',
        'mail' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="m2 7 10 7L22 7"/>',
    ];
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name] ?? $paths['arrow']) . '</svg>';
}

function brand(): void
{
    ?><a href="/" class="brand"><img src="/assets/logo.svg" width="66" height="30" alt=""><span><?= h(COMPANY_BRAND) ?></span></a><?php
}

function menuDropdown(string $kind, string $label, array $items): void
{
    ?><div class="nav-group">
        <button type="button" class="nav-trigger" aria-expanded="false" aria-controls="nav-<?= h($kind) ?>"><?= h($label) ?> <?= icon('chevron', 13) ?></button>
        <div class="dropdown" id="nav-<?= h($kind) ?>" hidden>
            <a href="/<?= h($kind) ?>">Zobacz wszystkie</a>
            <?php foreach ($items as $slug => $item): ?><a href="/<?= h($kind) ?>/<?= h($slug) ?>"><?= h($item['title']) ?></a><?php endforeach ?>
        </div>
    </div><?php
}

function headerView(string $path, array $items): void
{
    ?><a class="skip" href="#tresc">Przejdź do treści</a>
    <header class="site-header<?= $path === '/' ? ' over-hero' : '' ?>">
        <div class="head-inner">
            <?php brand() ?>
            <span class="tagline">Obsługa nieruchomości<br>i usługi techniczne</span>
            <button type="button" class="menu-toggle" aria-controls="main-nav" aria-expanded="false"><span>Menu</span><?= icon('menu') ?></button>
            <nav id="main-nav" class="site-nav" aria-label="Menu główne">
                <?php
                $navigation = json_decode((settings()['navigation'] ?? '') ?: 'null', true) ?? navigationDefaults();
                $available = publicRoutes();
                foreach ($navigation as $url => $label):
                    if (!isset($available[$url])) continue;
                    if ($url === '/uslugi') {
                        menuDropdown('uslugi', $label, $items['uslugi']);
                        continue;
                    }
                ?>
                    <a href="<?= h($url) ?>"<?= $path === $url ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
                <?php endforeach ?>
                <a class="mobile-quote" href="/wycena"<?= $path === '/wycena' ? ' aria-current="page"' : '' ?>>Zamów wycenę <?= icon('arrow', 16) ?></a>
            </nav>
            <a href="/wycena" class="button button-outline head-quote">Zamów wycenę <?= icon('arrow', 16) ?></a>
        </div>
    </header><?php
}

function companyContacts(): void
{
    $company = settings();
    if (!empty($company['phone'])) {
        $phone = preg_replace('/[^+0-9]/', '', $company['phone']);
        echo '<a data-contact="phone" href="tel:' . h($phone) . '">' . icon('phone', 17) . h($company['phone']) . '</a>';
    }
    if (!empty($company['email'])) {
        echo '<a data-contact="email" href="mailto:' . h($company['email']) . '">' . icon('mail', 17) . h($company['email']) . '</a>';
    }
}

function callout(): void
{
    ?><section class="callout" aria-label="Zapytaj o ofertę">
        <div class="callout-inner">
            <h2>Potrzebujesz wyceny<br>lub <span>stałej obsługi?</span></h2>
            <p>Skontaktuj się z nami. Przygotujemy<br class="wide-break"> indywidualną ofertę dopasowaną do Twoich potrzeb.</p>
            <a class="button button-lime" href="/wycena"><?= icon('calendar', 21) ?> Wyślij zapytanie ofertowe <?= icon('arrow', 18) ?></a>
        </div>
    </section><?php
}

function footerView(): void
{
    $company = settings();
    ?><footer class="footer"><div class="wrap footer-grid">
        <div><?php brand() ?><p><?= h(COMPANY_LEGAL_NAME) ?><br><?= h($company['address']) ?></p>
            <?php foreach (['krs' => 'KRS', 'nip' => 'NIP', 'regon' => 'REGON'] as $name => $label): if (!empty($company[$name])): ?><div><?= h($label) ?> <?= h($company[$name]) ?></div><?php endif; endforeach ?>
        </div>
        <div><h2>Oferta</h2><a href="/uslugi">Wszystkie usługi</a><a href="/dla-instytucji">Dla instytucji publicznych</a><a href="/dla-kogo">Dla kogo działamy</a><a href="/lokalnie">Obszar działania</a><a href="/realizacje">Realizacje</a></div>
        <div><h2>Informacje</h2><a href="/o-nas">O firmie</a><a href="/aktualnosci">Aktualności i poradniki</a><a href="/polityka-prywatnosci">Polityka prywatności</a><a href="/cookies">Pliki cookie</a></div>
        <div><h2>Kontakt</h2><?php companyContacts() ?><a href="/kontakt">Formularz kontaktowy</a><a href="/wycena?rozmowa=1#formularz">Zamów rozmowę</a></div>
    </div><div class="wrap footer-base"><small>© <?= date('Y') ?> NOVENTIS PSA</small><button type="button" class="text-button" data-cookie-open>Ustawienia cookie</button></div></footer>
    <a class="quick-contact" href="<?= !empty($company['phone']) ? 'tel:' . h(preg_replace('/[^+0-9]/', '', $company['phone'])) : '/kontakt' ?>" aria-label="Szybki kontakt"<?= !empty($company['phone']) ? ' data-contact="phone"' : '' ?>><?= icon('phone', 21) ?></a>
    <dialog id="cookie-settings" aria-labelledby="cookie-title">
        <h2 id="cookie-title">Ustawienia plików cookie</h2>
        <p>Pliki niezbędne obsługują formularze i logowanie. Za Twoją zgodą wykorzystamy opcjonalne pliki analityczne do pomiaru korzystania ze strony.</p>
        <a href="/cookies">Informacje o plikach cookie</a>
        <div class="dialog-actions"><button type="button" class="button button-dark" data-cookie="no">Tylko niezbędne</button><button type="button" class="button button-lime" data-cookie="yes">Zgadzam się na analitykę</button></div>
    </dialog><?php
}
