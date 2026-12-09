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

function site(string $path): void
{
    $items = catalogue();
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: /admin\nDisallow: /zapytanie\nSitemap: " . appUrl('/sitemap.xml') . "\n";
        return;
    }
    if ($path === '/sitemap.xml') {
        $paths = ['/', '/o-nas', '/kontakt', '/wycena', '/polityka-prywatnosci', '/cookies'];
        foreach (array_keys(GROUPS) as $group) {
            $paths[] = '/' . $group;
            foreach (array_keys($items[$group]) as $slug) {
                $paths[] = '/' . $group . '/' . $slug;
            }
        }
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($paths as $url) {
            echo '<url><loc>' . h(appUrl($url)) . '</loc></url>';
        }
        echo '</urlset>';
        return;
    }
    [$group, $slug] = array_pad(explode('/', ltrim($path, '/'), 2), 2, null);
    $mode = 'missing';
    $item = [];
    $breadcrumb = ['/' => 'Strona główna'];
    if ($path === '/') {
        $mode = 'home';
        $item = $items['strony']['start'];
    } elseif (isset(GROUPS[$group])) {
        if ($slug === null) {
            $mode = 'listing';
            [$title, $intro] = GROUPS[$group];
            $item = array_replace(compact('title', 'intro'), $items['strony'][$group] ?? []);
        } elseif (isset($items[$group][$slug])) {
            $mode = 'detail';
            $item = $items[$group][$slug];
            $breadcrumb['/' . $group] = GROUPS[$group][0];
        }
    } elseif ($slug === null && isset($items['strony'][$group]) && in_array($group, ['kontakt', 'o-nas'], true)) {
        $mode = $group;
        $item = $items['strony'][$group];
    } elseif (in_array($path, ['/wycena', '/polityka-prywatnosci', '/cookies'], true)) {
        $mode = $group;
        [$title, $intro] = match ($mode) {
            'wycena' => isset($_GET['rozmowa']) ? ['Zamów rozmowę', 'Zostaw dane kontaktowe i opisz, czego dotyczy rozmowa.'] : ['Zamów wycenę', 'Podaj zakres prac i informacje o obiekcie. Przygotujemy indywidualną ofertę.'],
            'polityka-prywatnosci' => ['Polityka prywatności', 'Informacja o przetwarzaniu danych w serwisie NOVENTIS PSA.'],
            'cookies' => ['Informacje o plikach cookie', 'Ustawienia plików niezbędnych i opcjonalnych w serwisie.'],
        };
        $item = array_replace(compact('title', 'intro'), $items['strony'][$group] ?? []);
    }
    if ($mode === 'missing') {
        http_response_code(404);
        $item = ['title' => 'Nie znaleziono strony', 'intro' => 'Sprawdź adres lub wróć na stronę główną.'];
    }
    $hasForm = in_array($mode, ['kontakt', 'wycena'], true)
        || ($mode === 'detail' && in_array($group, ['uslugi', 'dla-kogo', 'lokalnie'], true));
    if ($hasForm) {
        sessionStart();
        csrf();
    }
    $title = $item['title'];
    $description = $item['seo_description'] ?? $item['intro'];
    $metaTitle = $item['seo_title'] ?? ($title . ' | NOVENTIS PSA');
    $schema = structuredData($path, $group, $mode, $item, $breadcrumb);
    require ROOT . '/views/site.php';
}

function structuredData(string $path, string $group, string $mode, array $item, array $breadcrumb): array
{
    $company = settings();
    $address = ['@type' => 'PostalAddress', 'addressLocality' => 'Łomża', 'addressCountry' => 'PL'];
    if (!empty($company['address'])) {
        $address['streetAddress'] = $company['address'];
    }
    $organization = ['@type' => 'Organization', '@id' => appUrl('/#organizacja'), 'name' => 'NOVENTIS PSA',
        'legalName' => 'NOVENTIS Prosta Spółka Akcyjna', 'url' => appUrl('/'), 'logo' => appUrl('/assets/logo.svg')];
    $business = ['@type' => 'LocalBusiness', '@id' => appUrl('/#firma'), 'name' => 'NOVENTIS PSA',
        'url' => appUrl('/'), 'parentOrganization' => ['@id' => $organization['@id']], 'address' => $address,
        'areaServed' => ['Polska', 'Podlaskie', 'Mazowieckie', 'Warmińsko-mazurskie']];
    foreach (['phone' => 'telephone', 'email' => 'email'] as $setting => $property) {
        if (!empty($company[$setting])) {
            $business[$property] = $company[$setting];
        }
    }
    $graph = [$organization, $business];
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
    if (!empty($item['faq'])) {
        $questions = [];
        foreach ($item['faq'] as $question => $answer) {
            $questions[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
        }
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $questions];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}
