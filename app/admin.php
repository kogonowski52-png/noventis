<?php

declare(strict_types=1);

const LEAD_STATES = ['new' => 'Nowe', 'contacted' => 'W kontakcie', 'offered' => 'Oferta wysłana', 'won' => 'Zaakceptowane', 'closed' => 'Zamknięte'];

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
    if ($adminId && (time() - (int) ($_SESSION['active_at'] ?? 0) > 1800
        || time() - (int) ($_SESSION['signed_in_at'] ?? 0) > 28800)) {
        unset($_SESSION['admin_id'], $_SESSION['active_at'], $_SESSION['signed_in_at'], $_SESSION['csrf']);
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
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $account = strlen($email) <= 254 ? query('SELECT * FROM admins WHERE email = ?', [$email])->fetch() : false;
            $fallback = '$2y$12$4IP8arDiZpN4x0.2W9rnI.sCeF4K5sUqdq259ImtOLyb6nvJPmO0.';
            if (strlen($password) > 72 || !password_verify($password, $account['password_hash'] ?? $fallback) || !$account) {
                adminMessage('Nieprawidłowy adres e-mail lub hasło.', '/admin', true);
            }
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['admin_id'] = (int) $account['id'];
            $_SESSION['active_at'] = $_SESSION['signed_in_at'] = time();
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
    if (preg_match('~^/admin/kampanie(?:/|$)~D', $path)) {
        require_once ROOT . '/app/campaign-admin.php';
        campaignAdmin($path, $method, $adminId);
        return;
    }
    if (preg_match('~^/admin/(odbiorcy|korespondencja)(?:/|$)~D', $path)) {
        require_once ROOT . '/app/correspondence-admin.php';
        correspondenceAdmin($path, $method, $adminId);
        return;
    }
    if ($method === 'POST') {
        handleAdminAction($path, $adminId);
    }
    if ($path === '/admin/podglad') {
        $kind = is_string($_GET['rodzaj'] ?? null) ? $_GET['rodzaj'] : '';
        $slug = is_string($_GET['wpis'] ?? null) ? $_GET['wpis'] : '';
        if (validCmsKey($kind, $slug)) {
            $entry = workflowEntries($kind)[$slug] ?? null;
            if ($entry !== null) {
                $original = $kind === 'strony' ? (fixedPages()[$slug] ?? []) : (defaults()[$kind][$slug] ?? []);
                $draft = isset($entry['_draft']) ? array_replace($original, $entry['_draft']) : $entry;
                $draft['title'] = $draft['title'] ?: $slug;
                $draft['intro'] ??= '';
                site(cmsPath($kind, $slug), $draft);
                return;
            }
        }
        http_response_code(404);
        exit('Nie znaleziono treści do podglądu.');
    }
    [$view, $heading] = match ($path) {
        '/admin' => ['dashboard', 'Pulpit'],
        '/admin/zapytania' => ['leads', 'Zapytania ofertowe'],
        '/admin/tresci' => ['content', 'Zarządzanie treścią'],
        '/admin/seo' => ['seo', 'Raport SEO i przekierowania'],
        '/admin/media' => ['media', 'Biblioteka zdjęć'],
        '/admin/ustawienia' => ['settings', 'Dane firmy i SMTP'],
        '/admin/rejestr' => ['audit', 'Rejestr zdarzeń'],
        '/admin/aktualizacja' => ['upgrade', 'Aktualizacja bazy danych'],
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
        $cookie = session_get_cookie_params();
        unset($cookie['lifetime']);
        setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
        session_destroy();
        redirect('/admin');
    }
    $fallback = $path;
    try {
        if (preg_match('~^/admin/zapytania/([1-9][0-9]{0,17})$~D', $path, $match)) {
            editLead((int) $match[1], $adminId);
            adminMessage('Zapisano zmianę.', $path);
        }
        if ($path === '/admin/aktualizacja') {
            if (post('backup') !== 'yes') {
                throw new DomainException('Potwierdź wykonanie kopii przed migracją.');
            }
            require_once ROOT . '/app/install.php';
            $applied = [];
            runMigrations(static function (string $version) use (&$applied): void { $applied[] = $version; });
            audit($adminId, 'Migracja bazy: ' . count($applied) . ' nowych wersji');
            adminMessage($applied ? 'Zastosowano migracje: ' . implode(', ', $applied) : 'Baza jest aktualna.', $path);
        }
        if ($path === '/admin/ustawienia') {
            if (post('action') === 'save-site') {
                saveSiteSettings($adminId);
                adminMessage('Zapisano menu i formularze.', $path);
            }
            if (post('action') === 'test-smtp') {
                require_once ROOT . '/app/mail.php';
                $mail = smtpMailer();
                try {
                    $connected = $mail->smtpConnect();
                } catch (Exception $error) {
                    $connected = false;
                } finally {
                    $mail->smtpClose();
                }
                audit($adminId, $connected ? 'Udany test połączenia SMTP' : 'Nieudany test połączenia SMTP');
                if (!$connected) {
                    throw new DomainException('Połączenie SMTP nie powiodło się. Sprawdź host, port, tryb TLS i dane logowania.');
                }
                adminMessage('Połączenie SMTP i negocjacja TLS zakończone powodzeniem.', $path);
            }
            saveCompany($adminId);
            adminMessage('Zapisano ustawienia.', $path);
        }
        if ($path === '/admin/tresci') {
            $kind = post('kind');
            $slug = post('slug');
            if (in_array($kind, EDITABLE_GROUPS, true)) {
                $fallback = '/admin/tresci?rodzaj=' . $kind;
            }
            if (validCmsKey($kind, $slug)) {
                $fallback .= '&wpis=' . rawurlencode($slug);
            }
            $result = saveContent($kind, $slug, $adminId);
            adminMessage($result, $fallback);
        }
        if ($path === '/admin/seo') {
            saveRedirect($adminId);
            adminMessage('Zapisano przekierowania.', $path);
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
        'krs' => 'KRS', 'nip' => 'NIP', 'regon' => 'REGON', 'certificates' => 'Certyfikaty do publikacji',
        'references' => 'Referencje do publikacji', 'ga4_id' => 'Identyfikator GA4',
        'google_site_verification' => 'Token weryfikacyjny Search Console', 'smtp_host' => 'Serwer SMTP',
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
    if (($data['ga4_id'] !== '' && !preg_match('/^G-[A-Z0-9]+$/D', $data['ga4_id']))
        || ($data['google_site_verification'] !== '' && !preg_match('/^[a-zA-Z0-9_-]+$/D', $data['google_site_verification']))) {
        throw new DomainException('Sprawdź identyfikator GA4 lub token Search Console.');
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

function saveSiteSettings(int $adminId): void
{
    $links = lines(post('navigation'));
    if (count($links) > 12) {
        throw new DomainException('Menu może zawierać do 12 pozycji.');
    }
    $routes = publicRoutes();
    $menu = [];
    foreach ($links as $line) {
        [$url, $label] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
        if (!isset($routes[$url]) || isset($menu[$url]) || $label === '' || mb_strlen($label) > 55) {
            throw new DomainException('Każda pozycja menu musi mieć unikalny adres opublikowanej strony i etykietę do 55 znaków.');
        }
        $menu[$url] = $label;
    }
    $data = ['navigation' => $menu ? json($menu) : '', 'form_title' => post('form_title'), 'form_intro' => post('form_intro')];
    if (mb_strlen($data['form_title']) > 100 || mb_strlen($data['form_intro']) > 500) {
        throw new DomainException('Sprawdź długość tytułu i wprowadzenia formularza.');
    }
    db()->beginTransaction();
    try {
        foreach ($data as $key => $value) {
            query('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$key, $value]);
        }
        audit($adminId, 'Zmiana ustawień menu i formularzy');
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function cmsMediaSelect(string $name, string $label, string $selected, array $photos): void
{
    ?>
    <label class="field"><span id="<?= h($name) ?>-label"><?= h($label) ?></span>
        <select name="<?= h($name) ?>" aria-labelledby="<?= h($name) ?>-label">
            <option value="">Domyślne lub bez zdjęcia</option>
            <?php foreach ($photos as $photo): ?>
                <option value="<?= h($photo['id']) ?>"<?= $selected === $photo['id'] ? ' selected' : '' ?>><?= h($photo['description'] ?: $photo['original_name']) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php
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
                $paths = "'$.image', '$.og_image', '$.before_image', '$.after_image', '$.gallery[*]'";
                if (query("SELECT 1 FROM content WHERE JSON_SEARCH(payload, 'one', ?, NULL, $paths) IS NOT NULL
                    UNION ALL SELECT 1 FROM content_workflow WHERE JSON_SEARCH(draft, 'one', ?, NULL, $paths) IS NOT NULL LIMIT 1",
                    [$id, $id])->fetchColumn()) {
                    throw new DomainException('Zdjęcie jest używane w treści lub w wersji roboczej.');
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
    fputcsv($out, ['Numer', 'Data', 'Status', 'Typ', 'Usługi', 'Współpraca', ...array_column(inquiryFields(), 0), 'Opis', 'Cel zapytania instytucji', ...array_column(procurementFields(), 0)], ';', '"', '');
    foreach (query('SELECT * FROM leads ORDER BY id DESC') as $lead) {
        $data = json_decode($lead['data'], true, flags: JSON_THROW_ON_ERROR);
        $values = array_map(static fn(string $name): string => $data[$name] ?? '', array_keys(inquiryFields()));
        $procurement = array_map(static fn(string $name): string => $data[$name] ?? '', array_keys(procurementFields()));
        fputcsv($out, array_map('spreadsheetCell', [(string) $lead['id'], $lead['created_at'], LEAD_STATES[$lead['status']],
            inquiryTypeLabel($data), implode(', ', $data['service_names'] ?? []),
            $data['cooperation'] ?? '', ...$values, $data['description'] ?? '',
            PROCUREMENT_TYPES[$data['procurement_type'] ?? ''] ?? '', ...$procurement]), ';', '"', '');
    }
    fclose($out);
}
