<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    fwrite(STDERR, "Użycie: php bin/admin-user.php adres-email. Przekaż hasło przez standardowe wejście.\n");
    exit(2);
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (mb_strlen($password) < 14 || strlen($password) > 72) {
    fwrite(STDERR, "Hasło musi mieć co najmniej 14 znaków i maksymalnie 72 bajty.\n");
    exit(2);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
query('INSERT INTO admins (email, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)', [$email, $hash]);
echo "Zapisano konto administratora.\n";
