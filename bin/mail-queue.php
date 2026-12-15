<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/content.php';
require ROOT . '/app/mail.php';
require ROOT . '/app/correspondence.php';

query('DELETE FROM rate_limits WHERE expires_at < CURRENT_TIMESTAMP - INTERVAL 1 DAY LIMIT 5000');

if (!mailQueueLock(0)) {
    exit(0);
}
$moduleReady = correspondenceReady();
$exit = 0;
try {
    $inquiriesReady = true;
    try {
        smtpMailer();
        if (!filter_var(smtpSetting('SMTP_TO', COMPANY_EMAIL), FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Ustaw poprawny adres powiadomień SMTP.');
        }
    } catch (DomainException $error) {
        fwrite(STDERR, $error->getMessage() . " Zapytania pozostają w kolejce.\n");
        $inquiriesReady = false;
        $exit = 2;
    }

    $jobs = $inquiriesReady ? query(
        "(SELECT lead_id, attempts, next_attempt, 'notice' AS kind FROM mail_queue
          WHERE sent_at IS NULL AND next_attempt <= CURRENT_TIMESTAMP ORDER BY next_attempt, lead_id LIMIT 10)
         UNION ALL
         (SELECT lead_id, attempts, next_attempt, 'confirmation' AS kind FROM confirmation_queue
          WHERE sent_at IS NULL AND next_attempt <= CURRENT_TIMESTAMP ORDER BY next_attempt, lead_id LIMIT 10)
         ORDER BY next_attempt, lead_id, kind DESC LIMIT 10"
    )->fetchAll() : [];
    $remaining = $moduleReady ? correspondenceQuota() : 10;
    foreach (array_slice($jobs, 0, $remaining) as $job) {
        $lead = (int) $job['lead_id'];
        $confirmation = $job['kind'] === 'confirmation';
        $table = $confirmation ? 'confirmation_queue' : 'mail_queue';
        $attempt = $moduleReady ? recordMailAttempt($job['kind']) : null;
        try {
            $recipient = '';
            if ($confirmation) {
                $data = json_decode(query('SELECT data FROM leads WHERE id = ?', [$lead])->fetchColumn(), true, flags: JSON_THROW_ON_ERROR);
                $recipient = $data['email'];
            }
            inquiryMessage($lead, $confirmation, $recipient)->send();
            query("UPDATE $table SET sent_at = CURRENT_TIMESTAMP WHERE lead_id = ?", [$lead]);
            if ($attempt !== null) {
                finishMailAttempt($attempt, 'accepted');
            }
            echo "Wysłano wiadomość dla zapytania #$lead.\n";
        } catch (Throwable $error) {
            $exit = 1;
            if ($attempt !== null) {
                finishMailAttempt($attempt, 'failed', 'Próba obsługi powiadomienia zakończyła się błędem.');
            }
            $delay = 60 * (2 ** min(8, (int) $job['attempts']));
            query("UPDATE $table SET attempts = LEAST(attempts + 1, 65535), next_attempt = TIMESTAMPADD(SECOND, ?, CURRENT_TIMESTAMP) WHERE lead_id = ?",
                [$delay, $lead]);
            query('INSERT INTO mail_delivery_log (lead_id, kind) VALUES (?, ?)', [$lead, $job['kind']]);
            fwrite(STDERR, "Nie udało się wysłać wiadomości dla zapytania #$lead. Próba zostanie ponowiona.\n");
        }
    }
} finally {
    mailQueueUnlock();
}
if ($moduleReady) {
    require ROOT . '/app/correspondence-mail.php';
    if (!processCorrespondenceQueue() && $exit === 0) {
        $exit = 1;
    }
}
exit($exit);
