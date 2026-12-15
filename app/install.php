<?php

declare(strict_types=1);

function runMigrations(?callable $report = null): void
{
    appKey();
    query('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    if ((int) query("SELECT GET_LOCK(CONCAT('noventis:', DATABASE()), 15)")->fetchColumn() !== 1) {
        throw new RuntimeException('Nie udało się uzyskać blokady migracji.');
    }
    try {
        foreach (glob(ROOT . '/migrations/*.sql') as $file) {
            $version = basename($file);
            if (query('SELECT 1 FROM schema_migrations WHERE version = ?', [$version])->fetchColumn()) {
                continue;
            }
            foreach (explode(';', file_get_contents($file)) as $statement) {
                if (trim($statement) !== '') {
                    db()->exec($statement);
                }
            }
            query('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
            if ($report === null) {
                echo "Zastosowano $version\n";
            } else {
                $report($version);
            }
        }
    } finally {
        query("SELECT RELEASE_LOCK(CONCAT('noventis:', DATABASE()))");
    }
}

function adminCredentials(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new DomainException('Podaj poprawny adres e-mail administratora.');
    }
    if (mb_strlen($password) < 14 || strlen($password) > 72) {
        throw new DomainException('Hasło musi mieć co najmniej 14 znaków i maksymalnie 72 bajty.');
    }
    return [$email, password_hash($password, PASSWORD_DEFAULT)];
}

function installPrerequisites(): void
{
    if (PHP_VERSION_ID < 80300) {
        throw new DomainException('Wymagany jest PHP 8.3 lub nowszy.');
    }
    foreach (['pdo_mysql', 'fileinfo', 'mbstring', 'openssl', 'gd'] as $extension) {
        if (!extension_loaded($extension)) {
            throw new DomainException('Brakuje rozszerzenia PHP: ' . $extension);
        }
    }
    if (!function_exists('imagewebp') || !(gd_info()['WebP Support'] ?? false)) {
        throw new DomainException('Rozszerzenie GD musi obsługiwać WebP.');
    }
    if (!is_file(ROOT . '/vendor/autoload.php')) {
        throw new DomainException('Brak zależności Composer. Użyj kompletnej paczki lub uruchom composer install --no-dev.');
    }
    if (!is_writable(ROOT . '/storage')) {
        throw new DomainException('Nadaj procesowi PHP prawo zapisu w katalogu storage.');
    }
}

function installCheck(bool $report = true): void
{
    installPrerequisites();
    appKey();
    if (!str_starts_with(config('DB_DSN'), 'mysql:')) {
        throw new DomainException('Ustaw DSN do istniejącej bazy MySQL lub MariaDB.');
    }
    if (config('APP_ENV') === 'production' && (!str_starts_with(appUrl('/'), 'https://')
        || !filter_var(appUrl('/'), FILTER_VALIDATE_URL) || parse_url(appUrl('/'), PHP_URL_HOST) === 'twoja-domena.pl')) {
        throw new DomainException('Ustaw APP_URL na docelową domenę HTTPS.');
    }
    $version = (string) query('SELECT VERSION()')->fetchColumn();
    $maria = stripos($version, 'MariaDB') !== false;
    if (!preg_match('/^(?:5\.5\.5-)?(\d+\.\d+\.\d+)/', $version, $match)
        || version_compare($match[1], $maria ? '10.11.0' : '8.0.0', '<')) {
        throw new DomainException('Wymagany jest MySQL 8.0+ lub MariaDB 10.11+.');
    }
    if ($report) {
        echo "PHP, sterowniki, zależności, katalog danych i połączenie z bazą: OK\n";
    }
}
