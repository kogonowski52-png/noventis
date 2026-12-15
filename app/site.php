<?php

declare(strict_types=1);

require ROOT . '/views/components.php';
require ROOT . '/views/form.php';

const GROUPS = [
    'uslugi' => ['Nasze usługi', 'Obsługa porządkowa, infrastrukturalna i techniczna dla nieruchomości. Wybierz zakres pojedynczego zlecenia lub stałej obsługi.'],
    'dla-kogo' => ['Dla kogo działamy?', 'Dopasowujemy zakres, harmonogram i zasady kontaktu do organizacji oraz sposobu użytkowania obiektu.'],
    'lokalnie' => ['Obszar działania', 'Działamy w Polsce, ze szczególnym uwzględnieniem województwa podlaskiego, mazowieckiego i warmińsko-mazurskiego.'],
    'realizacje' => ['Realizacje', 'Zrealizowane prace NOVENTIS PSA według zakresu usług.'],
    'aktualnosci' => ['Aktualności i poradniki', 'Informacje i praktyczne materiały dla osób, które zarządzają nieruchomościami.'],
];

function site(string $path, ?array $previewItem = null): void
{
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-cache');
        echo indexingEnabled()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /zapytanie\nSitemap: " . appUrl('/sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";
        return;
    }
    if ($path === '/sitemap.xml') {
        sitemap();
        return;
    }
    $preview = $previewItem !== null;
    $items = catalogue();
    [$group, $slug] = array_pad(explode('/', ltrim($path, '/'), 2), 2, null);
    $mode = $path === '/' ? 'home' : $group;
    $item = $previewItem ?? publicRoutes()[$path] ?? null;
    $breadcrumb = ['/' => 'Strona główna'];
    if ($item === null) {
        $mode = 'missing';
        $gone = (workflowStates()[$group][$slug] ?? '') === 'gone';
        http_response_code($gone ? 410 : 404);
        $item = $gone
            ? ['title' => 'Strona została wycofana', 'intro' => 'Ten adres nie jest już dostępny. Sprawdź aktualną ofertę NOVENTIS.']
            : ['title' => 'Nie znaleziono strony', 'intro' => 'Sprawdź adres lub wróć na stronę główną.'];
    } elseif (isset(GROUPS[$group])) {
        $mode = $slug === null ? 'listing' : 'detail';
        if ($slug !== null) {
            $breadcrumb['/' . $group] = $items['strony'][$group]['title'];
        }
    }
    if ($mode === 'wycena' && isset($_GET['rozmowa']) && !$preview) {
        $item['title'] = 'Zamów rozmowę';
        $item['intro'] = 'Zostaw dane kontaktowe i opisz, czego dotyczy rozmowa.';
    }
    $hasForm = !$preview && (in_array($mode, ['home', 'kontakt', 'wycena', 'dla-instytucji'], true)
        || ($mode === 'detail' && in_array($group, ['uslugi', 'dla-kogo', 'lokalnie'], true)));
    if ($hasForm) {
        csrf();
    }
    $title = $item['title'];
    $meta = metadata($path, $item);
    $preventCrawling = $preview || !indexingEnabled();
    if ($preventCrawling || $mode === 'missing' || !$meta['index']) {
        $meta['index'] = false;
        header('X-Robots-Tag: noindex' . ($preventCrawling ? ', nofollow' : ''));
    }
    $schema = structuredData($path, $group, $mode, $item, $breadcrumb);
    $related = $mode === 'detail' ? relatedPages($group, $slug, $item, $items) : [];
    require ROOT . '/views/site.php';
}

function structuredData(string $path, string $group, string $mode, array $item, array $breadcrumb): array
{
    $company = settings();
    $address = ['@type' => 'PostalAddress', 'addressLocality' => 'Łomża', 'addressCountry' => 'PL'];
    if (!empty($company['address'])) {
        $address['streetAddress'] = preg_replace('/,\s*Łomża$/u', '', $company['address']);
    }
    $organization = ['@type' => 'Organization', '@id' => appUrl('/#organizacja'), 'name' => COMPANY_BRAND,
        'legalName' => COMPANY_LEGAL_NAME, 'alternateName' => COMPANY_NAME, 'slogan' => COMPANY_TAGLINE, 'url' => appUrl('/'), 'logo' => appUrl('/assets/logo.svg')];
    $business = ['@type' => 'LocalBusiness', '@id' => appUrl('/#firma'), 'name' => COMPANY_BRAND,
        'url' => appUrl('/'), 'parentOrganization' => ['@id' => $organization['@id']], 'address' => $address,
        'areaServed' => ['@type' => 'Place', 'name' => COMPANY_AREA]];
    foreach (['phone' => 'telephone', 'email' => 'email'] as $setting => $property) {
        if (!empty($company[$setting])) {
            $business[$property] = $company[$setting];
        }
    }
    if ($mode === 'missing') {
        return ['@context' => 'https://schema.org', '@graph' => []];
    }
    $meta = metadata($path, $item);
    $page = ['@type' => 'WebPage', '@id' => $meta['canonical'] . '#strona', 'url' => $meta['canonical'],
        'name' => $meta['title'], 'description' => $meta['description'], 'inLanguage' => 'pl-PL'];
    $graph = [$organization, $business, $page];
    if ($mode !== 'home' && $mode !== 'missing') {
        $trail = [];
        foreach ($breadcrumb + [$path => $item['title']] as $url => $label) {
            $trail[] = ['@type' => 'ListItem', 'position' => count($trail) + 1, 'name' => $label, 'item' => appUrl($url)];
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $trail];
    }
    if ($mode === 'detail' && in_array($group, ['uslugi', 'lokalnie'], true)) {
        $graph[] = ['@type' => 'Service', 'name' => $item['title'], 'description' => $item['intro'], 'url' => appUrl($path),
            'provider' => ['@id' => $business['@id']]];
    }
    if ($mode === 'detail' && in_array($group, ['aktualnosci', 'realizacje'], true)) {
        $type = $group === 'aktualnosci' ? 'Article' : 'CreativeWork';
        $entry = ['@type' => $type, 'headline' => $item['title'], 'description' => $item['intro'],
            'mainEntityOfPage' => ['@id' => $page['@id']], 'publisher' => ['@id' => $organization['@id']],
            'inLanguage' => 'pl-PL'];
        if (!empty($item['image']) || !empty($item['og_image'])) {
            $entry['image'] = $meta['image'];
        }
        if (!empty($item['_updated'])) {
            $entry['dateModified'] = $item['_updated'];
        }
        $graph[] = $entry;
    }
    if (in_array($mode, ['home', 'detail'], true) && !empty($item['faq'])) {
        $questions = [];
        foreach ($item['faq'] as $question => $answer) {
            $questions[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
        }
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $questions];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}
