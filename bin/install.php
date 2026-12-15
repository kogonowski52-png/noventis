<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/install.php';

try {
    switch ($argv[1] ?? '') {
        case '--init':
            if (is_file(WEB_INSTALL_CONFIG)) {
                throw new DomainException('Istnieje konfiguracja zapisana przez instalator graficzny.');
            }
            $template = file_get_contents(ROOT . '/.env.example');
            $body = preg_replace('/^APP_KEY=$/m', 'APP_KEY=' . bin2hex(random_bytes(32)), $template);
            umask(0077);
            $file = @fopen(ROOT . '/.env', 'x');
            if ($file === false) {
                throw new DomainException('Plik .env już istnieje albo katalog nie pozwala go utworzyć.');
            }
            $length = fwrite($file, $body);
            fclose($file);
            if ($length !== strlen($body)) {
                unlink(ROOT . '/.env');
                throw new RuntimeException('Nie zapisano całej konfiguracji.');
            }
            echo "Utworzono .env z kluczem aplikacji. Uzupełnij domenę, bazę i SMTP.\n";
            break;
        case '--check':
            installCheck();
            break;
        case '--install':
            installCheck();
            [$email, $hash] = adminCredentials($argv[2] ?? '', rtrim((string) fgets(STDIN), "\r\n"));
            runMigrations();
            $statement = query('INSERT INTO admins (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE email = email', [$email, $hash]);
            echo $statement->rowCount() ? "Utworzono administratora.\n" : "Konto już istnieje. Zachowano jego hasło.\n";
            break;
        default:
            fwrite(STDERR, "Użycie: php bin/install.php --init | --check | --install adres-email\n");
            exit(2);
    }
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
} catch (Throwable $error) {
    fwrite(STDERR, "Instalacja zatrzymana. Sprawdź połączenie, uprawnienia do bazy i APP_KEY (" . $error::class . ").\n");
    exit(1);
}
