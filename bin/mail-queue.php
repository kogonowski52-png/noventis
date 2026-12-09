<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/content.php';

query('DELETE FROM rate_limits WHERE expires_at < CURRENT_TIMESTAMP - INTERVAL 1 DAY LIMIT 5000');

$company = settings();
$setting = static fn(string $name, string $fallback = ''): string => ($company[strtolower($name)] ?? '') ?: config($name, $fallback);
$host = $setting('SMTP_HOST');
$from = $setting('SMTP_FROM');
$to = $setting('SMTP_TO');
if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Skonfiguruj serwer oraz adres nadawcy i odbiorcy SMTP. Zapytania pozostają w kolejce.\n");
    exit(2);
}

require ROOT . '/vendor/autoload.php';

if ((int) query("SELECT GET_LOCK(CONCAT('noventis-mail:', DATABASE()), 0)")->fetchColumn() !== 1) {
    exit(0);
}
$failed = false;
try {
    $jobs = query('SELECT lead_id, attempts FROM mail_queue WHERE sent_at IS NULL AND next_attempt <= CURRENT_TIMESTAMP ORDER BY next_attempt, lead_id LIMIT 10')->fetchAll();
    foreach ($jobs as $job) {
        $lead = (int) $job['lead_id'];
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) $setting('SMTP_PORT', '587');
            $mail->Timeout = 12;
            $mail->SMTPSecure = $setting('SMTP_MODE', 'tls') === 'smtps' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Username = $setting('SMTP_USER');
            $mail->SMTPAuth = $mail->Username !== '';
            $mail->Password = config('SMTP_PASSWORD');
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($from, 'NOVENTIS PSA');
            $mail->addAddress($to);
            $mail->Subject = 'Nowe zapytanie NOVENTIS #' . $lead;
            $mail->Body = "Otrzymano nowe zapytanie. Dane znajdują się w panelu administracyjnym:\n" . appUrl('/admin/zapytania/' . $lead);
            $mail->send();
            query('UPDATE mail_queue SET sent_at = CURRENT_TIMESTAMP WHERE lead_id = ?', [$lead]);
            echo "Wysłano powiadomienie dla zapytania #$lead.\n";
        } catch (Throwable $error) {
            $failed = true;
            $delay = 60 * (2 ** min(8, (int) $job['attempts']));
            query('UPDATE mail_queue SET attempts = LEAST(attempts + 1, 65535), next_attempt = TIMESTAMPADD(SECOND, ?, CURRENT_TIMESTAMP) WHERE lead_id = ?',
                [$delay, $lead]);
            fwrite(STDERR, "Nie udało się wysłać powiadomienia dla zapytania #$lead. Próba zostanie ponowiona.\n");
        }
    }
} finally {
    query("SELECT RELEASE_LOCK(CONCAT('noventis-mail:', DATABASE()))");
}
exit($failed ? 1 : 0);
