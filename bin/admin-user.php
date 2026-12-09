<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/install.php';

try {
    [$email, $hash] = adminCredentials($argv[1] ?? '', rtrim((string) fgets(STDIN), "\r\n"));
    query('INSERT INTO admins (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)', [$email, $hash]);
    echo "Zapisano konto administratora.\n";
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . " Użycie: php bin/admin-user.php adres-email. Podaj hasło przez standardowe wejście.\n");
    exit(2);
}
