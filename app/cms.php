<?php

declare(strict_types=1);

const EDITABLE_GROUPS = ['uslugi', 'dla-kogo', 'lokalnie', 'realizacje', 'aktualnosci', 'strony'];
const FIXED_PAGES = ['start', 'o-nas', 'kontakt', 'uslugi', 'dla-kogo', 'lokalnie', 'realizacje', 'aktualnosci', 'wycena', 'dla-instytucji', 'polityka-prywatnosci', 'cookies'];

function cmsPath(string $kind, string $slug): string
{
    if ($kind === 'strony') {
        return $slug === 'start' ? '/' : '/' . $slug;
    }
    return '/' . $kind . '/' . $slug;
}

function fixedPages(): array
{
    $pages = [
        'dla-instytucji' => [
            'Dla instytucji publicznych',
            'Prześlij zapytanie ofertowe, dokumentację postępowania lub prośbę o oszacowanie wartości zamówienia dla obiektu w Łomży i okolicach.',
        ],
        'wycena' => ['Zamów wycenę', 'Podaj zakres prac i informacje o obiekcie. Przygotujemy indywidualną ofertę.'],
        'polityka-prywatnosci' => ['Polityka prywatności', 'Informacja o przetwarzaniu danych w serwisie NOVENTIS PSA.'],
        'cookies' => ['Informacje o plikach cookie', 'Ustawienia plików niezbędnych i opcjonalnych w serwisie.'],
    ];
    $result = defaults()['strony'];
    foreach (GROUPS + $pages as $slug => [$title, $intro]) {
        $result[$slug] = array_replace(compact('title', 'intro'), $result[$slug] ?? []);
    }
    return $result;
}

function workflowStates(): array
{
    static $states;
    if ($states !== null) {
        return $states;
    }
    $states = [];
    if (config('DB_DSN') !== '') {
        foreach (query('SELECT kind, slug, state FROM content_workflow') as $row) {
            $states[$row['kind']][$row['slug']] = $row['state'];
        }
    }
    return $states;
}

function workflowEntries(string $kind): array
{
    $entries = catalogue(false)[$kind];
    $rows = query('SELECT slug, state, draft FROM content_workflow WHERE kind = ?', [$kind])->fetchAll();
    foreach ($rows as $row) {
        $slug = $row['slug'];
        $draft = $row['draft'] !== null ? json_decode($row['draft'], true, flags: JSON_THROW_ON_ERROR) : null;
        $entries[$slug] = array_replace($entries[$slug] ?? ['title' => $slug], ['_state' => $row['state'], '_draft' => $draft]);
    }
    return $entries;
}

function validCmsKey(string $kind, string $slug): bool
{
    return in_array($kind, EDITABLE_GROUPS, true) && strlen($slug) <= 120
        && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
        && ($kind !== 'strony' || in_array($slug, FIXED_PAGES, true));
}

function internalSeoPath(string $path): bool
{
    return strlen($path) <= 180 && preg_match('~^/(?:[a-z0-9][a-z0-9._-]*(?:/[a-z0-9][a-z0-9._-]*)*)?$~D', $path);
}

function cmsTransaction(callable $change): void
{
    if (!(int) query("SELECT GET_LOCK(CONCAT('noventis-cms:', DATABASE()), 5)")->fetchColumn()) {
        throw new RuntimeException('CMS lock timed out');
    }
    try {
        db()->beginTransaction();
        try {
            $change();
            db()->commit();
        } catch (Throwable $error) {
            db()->rollBack();
            throw $error;
        }
    } finally {
        query("SELECT RELEASE_LOCK(CONCAT('noventis-cms:', DATABASE()))");
    }
}

function redirects(): array
{
    return config('DB_DSN') !== ''
        ? query('SELECT source, destination FROM seo_redirects ORDER BY source')->fetchAll(PDO::FETCH_KEY_PAIR)
        : [];
}

function redirectTarget(string $path): ?string
{
    if (config('DB_DSN') === '' || !internalSeoPath($path)) {
        return null;
    }
    return query('SELECT destination FROM seo_redirects WHERE source = ?', [$path])->fetchColumn() ?: null;
}

function saveRedirect(int $admin): void
{
    $source = post('source');
    $destination = post('destination');
    if (!internalSeoPath($source) || $source === '/' || preg_match('~^/(?:admin|assets|media|zapytanie)(?:/|$)~', $source)
        || in_array($source, ['/robots.txt', '/sitemap.xml', '/index.php', '/router.php'], true)) {
        throw new DomainException('Podaj poprawną ścieżkę źródłową, np. /stara-oferta.');
    }
    cmsTransaction(static function () use ($admin, $source, $destination): void {
        if (post('action') === 'delete') {
            query('DELETE FROM seo_redirects WHERE source = ?', [$source]);
            audit($admin, 'Usunięcie przekierowania ' . $source);
            return;
        }
        $routes = publicRoutes();
        if (!internalSeoPath($destination) || $source === $destination || isset($routes[$source])
            || !isset($routes[$destination]) || redirectTarget($destination)) {
            throw new DomainException('Źródło musi być wolnym adresem. Cel musi prowadzić bezpośrednio do opublikowanej strony.');
        }
        query('INSERT INTO seo_redirects (source, destination) VALUES (?, ?) ON DUPLICATE KEY UPDATE destination = VALUES(destination)', [$source, $destination]);
        query('UPDATE seo_redirects SET destination = ? WHERE destination = ?', [$destination, $source]);
        audit($admin, 'Przekierowanie 301 ' . $source);
    });
}

function defaultRelations(string $kind, string $slug, array $item): array
{
    if ($kind === 'lokalnie') {
        $service = $item['location_service'] ?? match ($slug) {
            'sprzatanie-lomza', 'sprzatanie-bialystok', 'sprzatanie-ostroleka', 'sprzatanie-wspolnot-mieszkaniowych',
            'sprzatanie-spoldzielni-mieszkaniowych' => 'utrzymanie-czystosci',
            'ogrodzenia-lomza', 'automatyka-bramowa-lomza' => 'ogrodzenia-i-bramy',
            'monitoring-lomza' => 'monitoring-i-bezpieczenstwo',
            'obsluga-nieruchomosci-lomza' => 'prace-techniczne-i-remontowe',
            default => '',
        };
        return $service !== '' ? ['/uslugi/' . $service] : [];
    }
    if ($kind === 'realizacje' && !empty($item['category'])) {
        return ['/uslugi/' . $item['category']];
    }
    if ($kind === 'dla-kogo') {
        $services = match ($slug) {
            'klienci-indywidualni' => ['ogrodzenia-i-bramy', 'utrzymanie-terenow-zielonych'],
            'przedsiebiorstwa-i-zaklady', 'obiekty-handlowe' => ['utrzymanie-czystosci', 'prace-techniczne-i-remontowe', 'ogrodzenia-i-bramy'],
            default => ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe'],
        };
        return array_map(static fn(string $service): string => '/uslugi/' . $service, $services);
    }
    return [];
}

function relatedPages(string $kind, string $slug, array $item, array $catalogue): array
{
    $current = cmsPath($kind, $slug);
    $links = $item['related'] ?? defaultRelations($kind, $slug, $item);
    if ($kind === 'uslugi') {
        foreach ($catalogue['lokalnie'] as $location => $entry) {
            if (in_array($current, $entry['related'] ?? defaultRelations('lokalnie', $location, $entry), true)) {
                $links[] = '/lokalnie/' . $location;
            }
        }
    }
    $result = [];
    foreach (array_unique($links) as $link) {
        [, $section, $name] = explode('/', $link, 3);
        if ($link !== $current && isset($catalogue[$section][$name])) {
            $result[$link] = $catalogue[$section][$name]['title'];
        }
    }
    return $result;
}

function postedContent(string $kind, string $slug, bool $publish): array
{
    $entry = ['noindex' => post('visibility') === 'noindex'];
    $limits = ['title' => 150, 'intro' => 500, 'detail' => 20000, 'seo_title' => 150, 'seo_description' => 320,
        'og_title' => 150, 'og_description' => 320, 'canonical' => 500, 'alt' => 255, 'hero_title' => 120, 'hero_accent' => 120];
    foreach ($limits as $key => $limit) {
        $value = post($key);
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit) {
            throw new DomainException('Jedno z pól treści przekracza dozwoloną długość lub ma błędne kodowanie.');
        }
        if ($value !== '' || in_array($key, ['title', 'intro', 'detail'], true)) {
            $entry[$key] = $value;
        }
    }
    if ($publish && (!$entry['title'] || !$entry['intro'] || ($kind !== 'strony' && !$entry['detail']))) {
        throw new DomainException('Przed publikacją uzupełnij tytuł, wprowadzenie i treść.');
    }
    if (isset($entry['canonical']) && !validCanonical($entry['canonical'])) {
        throw new DomainException('Canonical musi być ścieżką witryny lub pełnym adresem HTTP albo HTTPS bez fragmentu.');
    }
    $entry['scope'] = lines(post('scope'));
    $entry['faq'] = [];
    foreach (lines(post('faq')) as $line) {
        [$question, $answer] = array_pad(explode('|', $line, 2), 2, '');
        if (!trim($question) || !trim($answer)) {
            throw new DomainException('W FAQ oddziel pytanie od odpowiedzi znakiem |.');
        }
        $entry['faq'][trim($question)] = trim($answer);
    }
    if ($kind === 'realizacje') {
        $category = post('category');
        if (($publish || $category !== '') && !isset(catalogue(false)['uslugi'][$category])) {
            throw new DomainException('Wybierz kategorię realizacji.');
        }
        $entry['category'] = $category;
        $city = post('project_city');
        $date = post('project_date');
        if (mb_strlen($city) > 100 || !mb_check_encoding($city, 'UTF-8')
            || ($date !== '' && (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])))) {
            throw new DomainException('Sprawdź miejscowość i datę realizacji.');
        }
        $entry['project_city'] = $city;
        $entry['project_date'] = $date;
    }
    if ($kind === 'lokalnie' && post('location_service') !== '') {
        $service = post('location_service');
        if (!isset(catalogue(false)['uslugi'][$service])) {
            throw new DomainException('Wybierz usługę powiązaną z lokalizacją.');
        }
        $entry['location_service'] = $service;
    }
    $photoFields = $kind === 'realizacje' ? ['image', 'og_image', 'before_image', 'after_image'] : ['image', 'og_image'];
    $images = [];
    foreach ($photoFields as $name) {
        $id = post($name);
        if ($id !== '') {
            $entry[$name] = $id;
            $images[] = $id;
        }
    }
    if ($kind === 'realizacje') {
        $gallery = $_POST['gallery'] ?? [];
        if (!is_array($gallery) || count($gallery) > 12 || array_filter($gallery, 'is_string') !== $gallery) {
            throw new DomainException('Wybierz najwyżej 12 zdjęć do galerii.');
        }
        $entry['gallery'] = array_values(array_unique($gallery));
        $images = [...$images, ...$entry['gallery']];
    }
    $images = array_unique($images);
    sort($images);
    foreach ($images as $id) {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id)
            || !query('SELECT 1 FROM files WHERE id = ? AND lead_id IS NULL FOR UPDATE', [$id])->fetchColumn()) {
            throw new DomainException('Wybierz istniejące zdjęcie z biblioteki.');
        }
    }
    if (post('related_mode') === 'manual') {
        $links = lines(post('related'));
        if (count($links) > 20) {
            throw new DomainException('Wybierz maksymalnie 20 powiązań.');
        }
        foreach ($links as $link) {
            if (!preg_match('~^/(?:uslugi|lokalnie|dla-kogo|aktualnosci|realizacje)/[a-z0-9]+(?:-[a-z0-9]+)*$~D', $link)
                || $link === cmsPath($kind, $slug)) {
                throw new DomainException('Powiązanie musi wskazywać inną usługę, lokalizację, branżę, poradnik lub realizację.');
            }
        }
        $entry['related'] = array_values(array_unique($links));
    }
    return $entry;
}

function saveContent(string $kind, string $slug, int $admin): string
{
    $action = post('action');
    $messages = [
        'save' => 'Zapisano treść i opublikowano stronę.',
        'draft' => 'Zapisano wersję roboczą.',
        'hide' => 'Ukryto stronę publiczną (404).',
        'gone' => 'Wycofano stronę publiczną (410).',
        'discard' => 'Odrzucono wersję roboczą.',
    ];
    if (!validCmsKey($kind, $slug) || !isset($messages[$action])) {
        throw new DomainException('Sprawdź dział, adres wpisu i operację.');
    }
    cmsTransaction(static function () use ($kind, $slug, $admin, $action): void {
        $row = query('SELECT state, draft FROM content_workflow WHERE kind = ? AND slug = ?', [$kind, $slug])->fetch();
        $live = isset(catalogue(false)[$kind][$slug]);
        $exists = $live || $row;
        if ($exists && post('existing') !== 'yes') {
            throw new DomainException('Ten adres jest zajęty. Wybierz istniejący wpis z listy.');
        }
        if (!$exists && post('existing') === 'yes') {
            throw new DomainException('Wpis już nie istnieje. Otwórz ponownie listę treści.');
        }
        $state = $row['state'] ?? ($live ? 'published' : 'draft');
        $draft = $row['draft'] ?? null;
        switch ($action) {
            case 'save':
                if (redirectTarget(cmsPath($kind, $slug))) {
                    throw new DomainException('Usuń przekierowanie z tego adresu przed publikacją.');
                }
                $entry = postedContent($kind, $slug, true);
                query('INSERT INTO content (kind, slug, payload) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE payload = VALUES(payload), updated_at = CURRENT_TIMESTAMP',
                    [$kind, $slug, json($entry)]);
                $state = 'published';
                $draft = null;
                break;
            case 'draft':
                $draft = json(postedContent($kind, $slug, false));
                break;
            case 'discard':
                if (!$row || $draft === null) {
                    throw new DomainException('Wpis nie ma wersji roboczej.');
                }
                if (!$live && $state === 'draft') {
                    query('DELETE FROM content_workflow WHERE kind = ? AND slug = ?', [$kind, $slug]);
                    audit($admin, 'Odrzucenie szkicu ' . cmsPath($kind, $slug));
                    return;
                }
                $draft = null;
                break;
            case 'hide':
            case 'gone':
                if ($kind === 'strony' || !$exists) {
                    throw new DomainException('Status strony systemowej pozostaje publiczny. Możesz ustawić jej noindex.');
                }
                $state = $action === 'hide' ? 'hidden' : 'gone';
                break;
        }
        query('INSERT INTO content_workflow (kind, slug, state, draft) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE state = VALUES(state), draft = VALUES(draft)', [$kind, $slug, $state, $draft]);
        audit($admin, 'CMS ' . $action . ' ' . cmsPath($kind, $slug));
    });
    return $messages[$action];
}
