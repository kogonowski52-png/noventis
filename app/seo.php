<?php

declare(strict_types=1);

function analyticsId(): string
{
    $value = config('GA4_ID') ?: (settings()['ga4_id'] ?? '');
    return preg_match('/^G-[A-Z0-9]+$/D', $value) ? $value : '';
}

function searchVerification(): string
{
    return config('GOOGLE_SITE_VERIFICATION') ?: (settings()['google_site_verification'] ?? '');
}

function validCanonical(string $value): bool
{
    if (internalSeoPath($value)) {
        return true;
    }
    $parts = parse_url($value);
    return strlen($value) <= 500 && filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array($parts['scheme'] ?? '', ['https', 'http'], true)
        && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['fragment']);
}

function metadata(string $path, array $item): array
{
    $canonical = $item['canonical'] ?? '';
    return [
        'title' => ($item['seo_title'] ?? '') ?: $item['title'] . ' | NOVENTIS PSA',
        'description' => ($item['seo_description'] ?? '') ?: $item['intro'],
        'canonical' => canonicalUrl($path, $canonical),
        'index' => !($item['noindex'] ?? false),
        'og_title' => ($item['og_title'] ?? '') ?: (($item['seo_title'] ?? '') ?: $item['title'] . ' | NOVENTIS PSA'),
        'og_description' => ($item['og_description'] ?? '') ?: (($item['seo_description'] ?? '') ?: $item['intro']),
        'image' => appUrl(imageUrl(($item['og_image'] ?? '') ?: ($item['image'] ?? null))),
    ];
}

function canonicalUrl(string $path, string $override): string
{
    if ($override === '' || !validCanonical($override)) {
        return appUrl($path);
    }
    if (str_starts_with($override, '/')) {
        return appUrl($override);
    }
    $parts = parse_url($override);
    $host = strtolower($parts['host'] ?? '');
    $target = rtrim($parts['path'] ?? '', '/') ?: '/';
    if (appUrl('/') === 'https://noventis24.pl/'
        && in_array($host, ['noventis24.pl', 'www.noventis24.pl'], true)
        && !isset($parts['query'])
        && (!isset($parts['port']) || $parts['port'] === ($parts['scheme'] === 'https' ? 443 : 80))
        && internalSeoPath($target)) {
        return appUrl($target);
    }
    return $override;
}

function publicRoutes(): array
{
    $routes = [];
    foreach (catalogue() as $kind => $entries) {
        foreach ($entries as $slug => $entry) {
            $routes[cmsPath($kind, $slug)] = $entry;
        }
    }
    return $routes;
}

function sitemapEntries(array $routes, array $redirects): array
{
    $entries = [];
    foreach ($routes as $path => $item) {
        $meta = metadata($path, $item);
        if ($meta['index'] && $meta['canonical'] === appUrl($path) && !isset($redirects[$path])) {
            $entries[$path] = ['url' => $meta['canonical'], 'updated' => $item['_updated'] ?? ''];
        }
    }
    return $entries;
}

function sitemap(): void
{
    $entries = indexingEnabled() ? sitemapEntries(publicRoutes(), redirects()) : [];
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: no-cache');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($entries as $entry) {
        echo '<url><loc>' . htmlspecialchars($entry['url'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '</loc>';
        if ($entry['updated'] !== '') {
            echo '<lastmod>' . h($entry['updated']) . '</lastmod>';
        }
        echo '</url>';
    }
    echo '</urlset>';
}

const CONTENT_LINK = '~\[([^\[\]\r\n]+)\]\(([^\s()]+)\)~u';

function contentLinkAllowed(string $href): bool
{
    if (str_starts_with($href, '#')) {
        return preg_match('/^#[a-zA-Z0-9_-]+$/D', $href) === 1;
    }
    $path = preg_split('/[?#]/', $href, 2)[0];
    return !str_contains($href, '\\') && (internalSeoPath($path) || (validCanonical($path) && !str_starts_with($path, '/')));
}

function inlineContent(string $text): string
{
    preg_match_all(CONTENT_LINK, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $output = '';
    $offset = 0;
    foreach ($matches as [[$raw, $at], [$label], [$url]]) {
        $output .= h(substr($text, $offset, $at - $offset));
        $output .= contentLinkAllowed($url) ? '<a href="' . h($url) . '">' . h($label) . '</a>' : h($raw);
        $offset = $at + strlen($raw);
    }
    return $output . h(substr($text, $offset));
}

function renderContent(string $text): void
{
    foreach (preg_split('/\R\s*\R/u', $text) ?: [] as $paragraph) {
        if (preg_match('/^### ([^\r\n]+)$/uD', $paragraph, $heading)) {
            echo '<h3>' . inlineContent($heading[1]) . '</h3>';
        } elseif (preg_match('/^## ([^\r\n]+)$/uD', $paragraph, $heading)) {
            echo '<h2>' . inlineContent($heading[1]) . '</h2>';
        } elseif (preg_match('/^- /', $paragraph) && !preg_match('/\R(?!- )/u', $paragraph)) {
            echo '<ul>';
            foreach (lines($paragraph) as $line) {
                echo '<li>' . inlineContent(substr($line, 2)) . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . nl2br(inlineContent($paragraph), false) . '</p>';
        }
    }
}

function seoReport(): array
{
    $routes = publicRoutes();
    $rules = redirects();
    $sitemap = indexingEnabled() ? sitemapEntries($routes, $rules) : [];
    $problems = [];
    $titles = $descriptions = [];
    $external = 0;
    $completeness = [];
    $internal = static function (string $url): ?string {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        $origin = rtrim(appUrl('/'), '/');
        return str_starts_with($url, $origin . '/') ? substr($url, strlen($origin)) : null;
    };
    foreach ($routes as $path => $item) {
        $meta = metadata($path, $item);
        [$kind, $slug] = array_pad(explode('/', ltrim($path, '/'), 2), 2, null);
        $checks = [
            'Tytuł' => trim($meta['title']) !== '',
            'Opis' => trim($meta['description']) !== '',
            'Canonical' => filter_var($meta['canonical'], FILTER_VALIDATE_URL) !== false,
            'Open Graph' => trim($meta['og_title']) !== '' && trim($meta['og_description']) !== '' && $meta['image'] !== '',
            'Treść' => $slug === null ? trim($item['intro']) !== '' : trim($item['detail'] ?? '') !== '',
        ];
        $completeness[] = [
            'path' => $path,
            'editor' => '/admin/tresci?' . http_build_query(['rodzaj' => $slug === null ? 'strony' : $kind, 'wpis' => $slug ?? ($kind ?: 'start')]),
            'custom' => [!empty($item['seo_title']), !empty($item['seo_description'])],
            'missing' => array_keys(array_filter($checks, static fn(bool $exists): bool => !$exists)),
            'index' => $meta['index'],
            'inSitemap' => isset($sitemap[$path]),
        ];
        if ($meta['index']) {
            foreach (['title' => 'tytuł', 'description' => 'opis'] as $field => $label) {
                $value = $meta[$field];
                if ($value === '') {
                    $problems[] = [$path, 'Brak metadanych', $label];
                } elseif (mb_strlen($value) > ($field === 'title' ? 65 : 165)) {
                    $problems[] = [$path, 'Długi ' . $label . ' SEO', mb_strlen($value) . ' znaków'];
                }
            }
            $titles[$meta['title']][] = $path;
            $descriptions[$meta['description']][] = $path;
        }
        if ($meta['canonical'] !== appUrl($path)) {
            $target = $internal($meta['canonical']);
            if ($target === null) {
                $problems[] = [$path, 'Canonical poza adresem witryny', $meta['canonical']];
            } elseif (!isset($routes[$target]) || isset($rules[$target])) {
                $problems[] = [$path, 'Canonical nie wskazuje na stronę 200', $target];
            } elseif (!metadata($target, $routes[$target])['index'] || metadata($target, $routes[$target])['canonical'] !== appUrl($target)) {
                $problems[] = [$path, 'Canonical wskazuje na noindex lub kolejny canonical', $target];
            }
        }
        preg_match_all(CONTENT_LINK, $item['detail'] ?? '', $matches);
        $service = ($item['location_service'] ?? '') ?: ($item['category'] ?? '');
        foreach (array_unique(array_merge($matches[2], $item['related'] ?? [], $service !== '' ? ['/uslugi/' . $service] : [])) as $link) {
            if (!contentLinkAllowed($link)) {
                $problems[] = [$path, 'Nieprawidłowy link', $link];
                continue;
            }
            $target = $internal($link);
            if ($target === null && !str_starts_with($link, '#')) {
                $external++;
                continue;
            }
            $targetPath = $target === null ? $path : preg_split('/[?#]/', $target, 2)[0];
            if (isset($rules[$targetPath])) {
                $problems[] = [$path, 'Link prowadzi przez 301', $link];
            } elseif (!isset($routes[$targetPath]) && !in_array($targetPath, ['/robots.txt', '/sitemap.xml'], true)) {
                $problems[] = [$path, 'Niedziałający link wewnętrzny', $link];
            } elseif (($fragment = parse_url($link, PHP_URL_FRAGMENT)) && !validPageFragment($targetPath, $fragment)) {
                $problems[] = [$path, 'Brak kotwicy na stronie', $link];
            }
        }
    }
    foreach (['Powielony tytuł SEO' => $titles, 'Powielony opis SEO' => $descriptions] as $label => $duplicates) {
        foreach ($duplicates as $value => $paths) {
            if (count($paths) > 1) {
                $problems[] = [implode(', ', $paths), $label, $value];
            }
        }
    }
    foreach ($rules as $source => $destination) {
        if (isset($rules[$destination]) || !isset($routes[$destination])) {
            $problems[] = [$source, isset($rules[$destination]) ? 'Łańcuch przekierowań' : 'Cel 301 jest nieosiągalny', $destination];
        }
    }
    return ['pages' => count($routes), 'sitemap' => count($sitemap), 'redirects' => count($rules),
        'external' => $external, 'problems' => $problems, 'completeness' => $completeness];
}

function validPageFragment(string $path, string $fragment): bool
{
    return $fragment === 'tresc'
        || ($path === '/' && in_array($fragment, ['uslugi', 'hero-title', 'services-title', 'audience-title'], true))
        || ($path === '/polityka-prywatnosci' && $fragment === 'formularz-dane')
        || (in_array($fragment, ['formularz', 'form-title'], true)
            && (in_array($path, ['/kontakt', '/wycena'], true) || preg_match('~^/(?:uslugi|lokalnie|dla-kogo)/~', $path)));
}
