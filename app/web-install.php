<?php

declare(strict_types=1);

const WEB_INSTALL_KEY = ROOT . '/storage/install.key';
const WEB_INSTALL_PENDING = ROOT . '/storage/install.pending';

function webInstall(string $method): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('Content-Security-Policy: default-src \'none\'; style-src \'self\'; form-action \'self\'; frame-ancestors \'none\'; base-uri \'none\'');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');

    if (!is_file(WEB_INSTALL_KEY) || is_file(WEB_INSTALL_CONFIG) || is_file(ROOT . '/.env')
        || config('DB_DSN') !== '' || config('APP_KEY') !== '') {
        http_response_code(404);
        echo 'Instalator jest niedostępny.';
        return;
    }
    if (!in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true)
        || realpath($_SERVER['DOCUMENT_ROOT'] ?? '') !== realpath(ROOT . '/public')) {
        http_response_code(403);
        echo 'Instalator wymaga HTTPS i katalogu public/ jako katalogu WWW.';
        return;
    }

    sessionStart();
    $error = $result = '';
    if ($method === 'POST') {
        $key = trim((string) file_get_contents(WEB_INSTALL_KEY));
        if (!validCsrf() || strlen($key) < 32 || strlen($key) > 128 || !hash_equals($key, post('setup_key'))) {
            http_response_code(403);
            $error = 'Sprawdź klucz instalacyjny i odśwież formularz.';
        } else {
            try {
                $result = configureWebInstall(post('action'), $key);
            } catch (DomainException $problem) {
                http_response_code(422);
                $error = $problem->getMessage();
            } catch (Throwable $problem) {
                http_response_code(500);
                error_log('Noventis installer: ' . $problem::class . ' in ' . basename($problem->getFile()) . ':' . $problem->getLine());
                $error = 'Instalacja zatrzymana. Sprawdź dane połączenia, uprawnienia MySQL i prawa zapisu w storage.';
            }
        }
    }
    require ROOT . '/views/install.php';
}

function configureWebInstall(string $action, string $key): string
{
    installPrerequisites();
    if (!in_array($action, ['check', 'install'], true)) {
        throw new DomainException('Wybierz test zgodności lub instalację.');
    }

    $url = rtrim(post('app_url'), '/');
    if (!preg_match('~^https://[a-z0-9.-]+$~Di', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        throw new DomainException('Podaj pełny adres domeny HTTPS bez ścieżki.');
    }
    $host = post('db_host');
    $port = filter_var(post('db_port'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $name = post('db_name');
    $user = post('db_user');
    $password = is_string($_POST['db_password'] ?? null) ? $_POST['db_password'] : '';
    if (!preg_match('/^[a-z0-9.-]{1,253}$/Di', $host) || $port === false || !preg_match('/^[a-z0-9_-]{1,64}$/Di', $name)
        || !preg_match('/^[a-z0-9_.-]{1,80}$/Di', $user) || strlen($password) > 256 || str_contains($password, "\0")) {
        throw new DomainException('Sprawdź host, port, nazwę bazy, użytkownika i hasło.');
    }

    $settings = [
        'APP_URL' => $url, 'APP_ENV' => 'production', 'APP_INDEXING' => 'disabled',
        'APP_KEY' => bin2hex(random_bytes(32)), 'DB_DSN' => "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        'DB_USER' => $user, 'DB_PASSWORD' => $password, 'SMTP_TO' => COMPANY_EMAIL,
    ];
    foreach ($settings as $setting => $value) {
        putenv("$setting=$value");
    }
    installCheck(false);

    foreach (['upload_max_filesize' => 8 * 1024 ** 2, 'post_max_size' => 35 * 1024 ** 2, 'max_file_uploads' => 4] as $directive => $minimum) {
        if (ini_parse_quantity((string) ini_get($directive)) < $minimum) {
            throw new DomainException("Podnieś limit $directive w panelu hostingu, żeby działało przesyłanie załączników.");
        }
    }
    if (strcasecmp((string) query('SELECT @@default_storage_engine')->fetchColumn(), 'InnoDB') !== 0) {
        throw new DomainException('Ustaw InnoDB jako domyślny silnik bazy danych.');
    }
    if ($action === 'check') {
        return 'Test zakończony. PHP, GD z WebP, Composer, zapis w storage, baza InnoDB i limity przesyłania spełniają wymagania.';
    }

    [$email, $hash] = adminCredentials(post('admin_email'), is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '');
    $oldMask = umask(0077);
    $lock = fopen(ROOT . '/storage/install.lock', 'c');
    try {
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new DomainException('Inna instalacja jest w toku.');
        }
        clearstatcache();
        if (is_file(WEB_INSTALL_CONFIG) || is_file(ROOT . '/.env') || !is_file(WEB_INSTALL_KEY)) {
            throw new DomainException('Strona jest już skonfigurowana.');
        }
        $appTables = query(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name IN ('admins', 'settings', 'content', 'leads')"
        )->fetchAll(PDO::FETCH_COLUMN);
        $attempt = hash_hmac('sha256', $settings['DB_DSN'] . "\n" . $user, $key);
        $resuming = is_file(WEB_INSTALL_PENDING) && hash_equals($attempt, (string) file_get_contents(WEB_INSTALL_PENDING));
        if ($appTables && (!$resuming || (in_array('admins', $appTables, true) && query('SELECT 1 FROM admins LIMIT 1')->fetchColumn()))) {
            throw new DomainException('Baza zawiera dane NOVENTIS. Użyj nowej bazy albo zaloguj się do istniejącej instalacji i uruchom migracje w panelu.');
        }
        if (file_put_contents(WEB_INSTALL_PENDING, $attempt, LOCK_EX) !== strlen($attempt)) {
            throw new RuntimeException('Cannot record installation');
        }

        $temporary = tempnam(ROOT . '/storage', 'install-');
        if ($temporary === false) {
            throw new RuntimeException('Cannot stage configuration');
        }
        try {
            $body = json($settings);
            if (file_put_contents($temporary, $body) !== strlen($body)) {
                throw new RuntimeException('Cannot write configuration');
            }
            runMigrations(static function (): void {});
            db()->beginTransaction();
            try {
                query('INSERT INTO admins (email, password_hash) VALUES (?, ?)', [$email, $hash]);
                if (!rename($temporary, WEB_INSTALL_CONFIG)) {
                    throw new RuntimeException('Cannot activate configuration');
                }
                try {
                    db()->commit();
                } catch (Throwable $problem) {
                    unlink(WEB_INSTALL_CONFIG);
                    throw $problem;
                }
            } finally {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
        @unlink(WEB_INSTALL_KEY);
        @unlink(WEB_INSTALL_PENDING);
        return 'Instalacja zakończona. Otwórz panel i zaloguj się na utworzone konto.';
    } finally {
        if (is_resource($lock)) {
            fclose($lock);
        }
        umask($oldMask);
    }
}
