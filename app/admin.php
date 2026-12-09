<?php

declare(strict_types=1);

const LEAD_STATES = ['new' => 'Nowe', 'contacted' => 'W kontakcie', 'offered' => 'Oferta wysłana', 'won' => 'Zaakceptowane', 'closed' => 'Zamknięte'];
const EDITABLE_GROUPS = ['uslugi', 'dla-kogo', 'lokalnie', 'realizacje', 'aktualnosci', 'strony'];
const FIXED_PAGES = ['start', 'o-nas', 'kontakt', 'uslugi', 'dla-kogo', 'lokalnie', 'realizacje', 'aktualnosci', 'wycena', 'polityka-prywatnosci', 'cookies'];

function audit(int $admin, string $event): void
{
    query('INSERT INTO audit_log (admin_id, event) VALUES (?, ?)', [$admin, $event]);
}

function adminMessage(string $message, string $url, bool $error = false): never
{
    $_SESSION['admin_message'] = compact('message', 'error');
    redirect($url);
}

function admin(string $path, string $method): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store');
    sessionStart();
    $adminId = (int) ($_SESSION['admin_id'] ?? 0);
    if ($adminId && (time() - (int) ($_SESSION['active_at'] ?? 0) > 1800)) {
        unset($_SESSION['admin_id'], $_SESSION['active_at'], $_SESSION['csrf']);
        session_regenerate_id(true);
        $adminId = 0;
    }
    if ($adminId) {
        $_SESSION['active_at'] = time();
    }
    if ($method === 'POST' && !validCsrf()) {
        http_response_code(403);
        exit('Nieprawidłowy token bezpieczeństwa.');
    }
    if ($path === '/admin/login' || ($path === '/admin' && !$adminId)) {
        if ($method === 'POST') {
            if (rateLimited('admin-login', 600, 8)) {
                header('Retry-After: 600');
                http_response_code(429);
                exit('Zbyt wiele prób logowania. Spróbuj ponownie później.');
            }
            $email = strtolower(post('email'));
            $password = post('password');
            $account = strlen($email) <= 254 ? query('SELECT * FROM admins WHERE email = ?', [$email])->fetch() : false;
            $fallback = '$2y$12$4IP8arDiZpN4x0.2W9rnI.sCeF4K5sUqdq259ImtOLyb6nvJPmO0.';
            if (strlen($password) > 72 || !password_verify($password, $account['password_hash'] ?? $fallback) || !$account) {
                adminMessage('Nieprawidłowy adres e-mail lub hasło.', '/admin', true);
            }
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['admin_id'] = (int) $account['id'];
            $_SESSION['active_at'] = time();
            audit((int) $account['id'], 'Logowanie');
            redirect('/admin');
        }
        if ($adminId) {
            redirect('/admin');
        }
        $view = 'login';
        $heading = 'Logowanie administratora';
        require ROOT . '/views/admin.php';
        return;
    }
    if (!$adminId) {
        redirect('/admin');
    }
    if ($method === 'POST') {
        handleAdminAction($path, $adminId);
    }
    [$view, $heading] = match ($path) {
        '/admin' => ['dashboard', 'Pulpit'],
        '/admin/zapytania' => ['leads', 'Zapytania ofertowe'],
        '/admin/tresci' => ['content', 'Zarządzanie treścią'],
        '/admin/media' => ['media', 'Biblioteka zdjęć'],
        '/admin/ustawienia' => ['settings', 'Dane firmy i SMTP'],
        '/admin/rejestr' => ['audit', 'Rejestr zdarzeń'],
        default => ['missing', 'Nie znaleziono strony'],
    };
    if (preg_match('~^/admin/zapytania/([1-9][0-9]{0,17})$~D', $path, $match)) {
        $lead = query('SELECT * FROM leads WHERE id = ?', [$match[1]])->fetch();
        if ($lead) {
            $view = 'lead';
            $heading = 'Zapytanie nr ' . $lead['id'];
        }
    }
    if ($path === '/admin/eksport.csv') {
        audit($adminId, 'Eksport zapytań do CSV');
        exportLeads();
        return;
    }
    if (preg_match('~^/admin/zalaczniki/([a-f0-9]{32})$~D', $path, $match)) {
        sendFile($match[1], true);
        return;
    }
    if ($view === 'missing') {
        http_response_code(404);
    }
    require ROOT . '/views/admin.php';
}

function handleAdminAction(string $path, int $adminId): never
{
    if ($path === '/admin/wyloguj') {
        audit($adminId, 'Wylogowanie');
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        redirect('/admin');
    }
    $fallback = $path;
    try {
        if (preg_match('~^/admin/zapytania/([1-9][0-9]{0,17})$~D', $path, $match)) {
            editLead((int) $match[1], $adminId);
            adminMessage('Zapisano zmianę.', $path);
        }
        if ($path === '/admin/ustawienia') {
            saveCompany($adminId);
            adminMessage('Zapisano ustawienia.', $path);
        }
        if ($path === '/admin/tresci') {
            $kind = post('kind');
            $slug = post('slug');
            if (in_array($kind, EDITABLE_GROUPS, true)) {
                $fallback = '/admin/tresci?rodzaj=' . $kind;
            }
            saveContent($kind, $slug, $adminId);
            adminMessage('Zapisano treść.', $fallback . '&wpis=' . rawurlencode($slug));
        }
        if ($path === '/admin/media') {
            editMedia($adminId);
            adminMessage('Zapisano zmianę w bibliotece.', $path);
        }
    } catch (DomainException $error) {
        adminMessage($error->getMessage(), $fallback, true);
    }
    http_response_code(405);
    exit('Metoda niedozwolona.');
}

function editLead(int $lead, int $adminId): void
{
    $status = post('status');
    $note = post('note');
    if (!isset(LEAD_STATES[$status]) || mb_strlen($note) > 4000) {
        throw new DomainException('Sprawdź status i długość notatki.');
    }
    db()->beginTransaction();
    try {
        $current = query('SELECT status FROM leads WHERE id = ? FOR UPDATE', [$lead])->fetchColumn();
        if ($current === false) {
            throw new DomainException('Wybrane zapytanie nie istnieje.');
        }
        if ($current !== $status) {
            query('UPDATE leads SET status = ? WHERE id = ?', [$status, $lead]);
            $change = 'Zmiana statusu: ' . LEAD_STATES[$current] . ' → ' . LEAD_STATES[$status];
            query('INSERT INTO lead_notes (lead_id, admin_id, note) VALUES (?, ?, ?)', [$lead, $adminId, $change]);
        }
        if ($note !== '') {
            query('INSERT INTO lead_notes (lead_id, admin_id, note) VALUES (?, ?, ?)', [$lead, $adminId, $note]);
        }
        audit($adminId, 'Aktualizacja zapytania nr ' . $lead);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function settingFields(): array
{
    return ['address' => 'Adres firmy', 'phone' => 'Telefon', 'email' => 'Publiczny adres e-mail',
        'krs' => 'KRS', 'nip' => 'NIP', 'regon' => 'REGON', 'smtp_host' => 'Serwer SMTP',
        'smtp_port' => 'Port SMTP', 'smtp_mode' => 'Szyfrowanie', 'smtp_user' => 'Użytkownik SMTP',
        'smtp_from' => 'Adres nadawcy', 'smtp_to' => 'Adres do powiadomień'];
}

function saveCompany(int $adminId): void
{
    $data = [];
    foreach (settingFields() as $key => $label) {
        $value = post($key);
        if (mb_strlen($value) > 254 || !mb_check_encoding($value, 'UTF-8')) {
            throw new DomainException('Sprawdź pole „' . $label . '”.');
        }
        $data[$key] = $value;
    }
    foreach (['email', 'smtp_from', 'smtp_to'] as $key) {
        if ($data[$key] !== '' && !filter_var($data[$key], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Wpisz poprawny adres e-mail.');
        }
    }
    if ($data['smtp_host'] !== '' && !preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/Di', $data['smtp_host'])) {
        throw new DomainException('Podaj nazwę hosta SMTP bez protokołu.');
    }
    if ($data['smtp_port'] !== '' && !filter_var($data['smtp_port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
        throw new DomainException('Podaj poprawny port SMTP.');
    }
    if (!in_array($data['smtp_mode'], ['', 'tls', 'smtps'], true)) {
        throw new DomainException('Wybierz STARTTLS lub SMTPS.');
    }
    if ($data['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,35}$/D', $data['phone'])) {
        throw new DomainException('Podaj poprawny numer telefonu.');
    }
    db()->beginTransaction();
    try {
        foreach ($data as $name => $value) {
            query('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
        }
        audit($adminId, 'Zmiana danych firmy lub ustawień SMTP');
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function mediaList(): array
{
    return query('SELECT id, original_name, description FROM files WHERE lead_id IS NULL ORDER BY created_at DESC, id')->fetchAll();
}

function editMedia(int $adminId): void
{
    $action = post('action');
    if ($action === 'upload') {
        $file = checkUpload($_FILES['photo'] ?? ['name' => '', 'error' => UPLOAD_ERR_NO_FILE], true);
        keepFile($file, null, mb_substr(post('alt'), 0, 255));
        audit($adminId, 'Dodanie zdjęcia ' . $file['id']);
        return;
    }
    $id = post('id');
    if (!preg_match('/^[a-f0-9]{32}$/D', $id)) {
        throw new DomainException('Wybierz zdjęcie.');
    }
    if ($action === 'update') {
        query('UPDATE files SET description = ? WHERE id = ? AND lead_id IS NULL', [mb_substr(post('alt'), 0, 255), $id]);
        audit($adminId, 'Zmiana opisu zdjęcia ' . $id);
    } elseif ($action === 'delete') {
        db()->beginTransaction();
        try {
            $available = query('SELECT 1 FROM files WHERE id = ? AND lead_id IS NULL FOR UPDATE', [$id])->fetchColumn();
            if ($available) {
                if (query("SELECT 1 FROM content WHERE JSON_UNQUOTE(JSON_EXTRACT(payload, '$.image')) = ? LIMIT 1", [$id])->fetchColumn()) {
                    throw new DomainException('Zdjęcie jest używane w opublikowanej treści.');
                }
                query('DELETE FROM files WHERE id = ?', [$id]);
                audit($adminId, 'Usunięcie zdjęcia ' . $id);
            }
            db()->commit();
        } catch (Throwable $error) {
            db()->rollBack();
            throw $error;
        }
        if ($available && is_file(privatePath($id))) {
            unlink(privatePath($id));
        }
    } else {
        throw new DomainException('Wybierz operację na zdjęciu.');
    }
}

function lines(string $value): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', $value) ?: []), static fn(string $line): bool => $line !== ''));
}

function saveContent(string $kind, string $slug, int $adminId): void
{
    if (!in_array($kind, EDITABLE_GROUPS, true) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || strlen($slug) > 120
        || ($kind === 'strony' && !in_array($slug, FIXED_PAGES, true))) {
        throw new DomainException('Sprawdź dział i adres wpisu.');
    }
    $original = defaults()[$kind][$slug] ?? null;
    if (post('action') === 'delete') {
        query('DELETE FROM content WHERE kind = ? AND slug = ?', [$kind, $slug]);
        audit($adminId, 'Usunięcie wpisu lub zmian ' . $kind . '/' . $slug);
        adminMessage($original ? 'Przywrócono treść domyślną.' : 'Usunięto wpis.', '/admin/tresci?rodzaj=' . $kind);
    }
    $entry = [];
    foreach (['title' => 150, 'intro' => 500, 'detail' => 14000, 'seo_title' => 150, 'seo_description' => 320, 'alt' => 255] as $key => $limit) {
        $value = post($key);
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit) {
            throw new DomainException('Jedno z pól treści przekracza dozwoloną długość.');
        }
        if ($value !== '' || in_array($key, ['title', 'intro', 'detail'], true)) {
            $entry[$key] = $value;
        }
    }
    if (!$entry['title'] || !$entry['intro'] || (in_array($kind, ['realizacje', 'aktualnosci', 'lokalnie'], true) && !$entry['detail'])) {
        throw new DomainException('Wpisz tytuł, wprowadzenie oraz treść, jeśli jest wymagana.');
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
        if (!isset(catalogue()['uslugi'][$category])) {
            throw new DomainException('Wybierz kategorię realizacji.');
        }
        $entry['category'] = $category;
    }
    $image = post('image');
    if ($kind === 'strony' && $slug === 'start') {
        foreach (['hero_title', 'hero_accent'] as $key) {
            $value = post($key);
            if ($value !== '') {
                $entry[$key] = mb_substr($value, 0, 120);
            }
        }
    }
    db()->beginTransaction();
    try {
        if ($image !== '') {
            if (!preg_match('/^[a-f0-9]{32}$/D', $image)
                || !query('SELECT 1 FROM files WHERE id = ? AND lead_id IS NULL FOR UPDATE', [$image])->fetchColumn()) {
                throw new DomainException('Wybierz zdjęcie z biblioteki.');
            }
            $entry['image'] = $image;
        }
        query('INSERT INTO content (kind, slug, payload) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE payload = VALUES(payload)', [$kind, $slug, json($entry)]);
        audit($adminId, 'Zapis treści ' . $kind . '/' . $slug);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function spreadsheetCell(string $value): string
{
    return preg_match('/^(?:\s*[=+@-]|[\t\r\n])/u', $value) ? "'" . $value : $value;
}

function exportLeads(): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="noventis-zapytania.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Numer', 'Data', 'Status', 'Typ', 'Usługi', 'Współpraca', ...array_column(inquiryFields(), 0), 'Opis'], ';', '"', '');
    foreach (query('SELECT * FROM leads ORDER BY id DESC') as $lead) {
        $data = json_decode($lead['data'], true, flags: JSON_THROW_ON_ERROR);
        $values = array_map(static fn(string $name): string => $data[$name] ?? '', array_keys(inquiryFields()));
        fputcsv($out, array_map('spreadsheetCell', [(string) $lead['id'], $lead['created_at'], LEAD_STATES[$lead['status']],
            ($data['type'] ?? 'quote') === 'callback' ? 'Rozmowa' : 'Wycena', implode(', ', $data['service_names'] ?? []),
            $data['cooperation'] ?? '', ...$values, $data['description'] ?? '']), ';', '"', '');
    }
    fclose($out);
}
