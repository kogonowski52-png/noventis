<?php

declare(strict_types=1);

require_once ROOT . '/app/campaigns.php';
require_once ROOT . '/app/mail.php';
require_once ROOT . '/app/correspondence-mail.php';

function deliverCampaignEmail(array $campaign, string $address, string $name, string $messageId, bool $test = false): array
{
    $smtp = new CorrespondenceSmtp();
    $error = null;
    try {
        $mail = smtpMailer(COMPANY_EMAIL, 'NOVENTIS PSA – Biuro');
        $mail->setSMTPInstance($smtp);
        $mail->addAddress($address, $name);
        $mail->addReplyTo(COMPANY_EMAIL, 'NOVENTIS PSA – Biuro');
        $mail->MessageID = $messageId;
        $mail->isHTML();
        $mail->Subject = ($test ? '[TEST] ' : '') . $campaign['subject'];
        $mail->Body = campaignEmailHtml($campaign);
        $mail->AltBody = campaignEmailText($campaign);
        if ($campaign['logo']) {
            $mail->addEmbeddedImage(ROOT . '/public/assets/mail-logo.png', 'noventis-logo');
        }
        if (!$mail->send()) {
            throw new RuntimeException('SMTP send failed.');
        }
    } catch (Throwable $failure) {
        if (!$smtp->accepted) {
            $error = $smtp->diagnosis ?? ($failure instanceof DomainException
                ? 'Konfiguracja SMTP jest niepełna.'
                : 'Nie udało się przygotować wiadomości lub nawiązać połączenia SMTP.');
        }
    } finally {
        if (isset($mail)) {
            $mail->smtpClose();
        }
    }
    return [$error === null ? 'accepted' : ($smtp->uncertain ? 'unknown' : 'failed'), $error];
}

function campaignTransaction(callable $change): mixed
{
    db()->beginTransaction();
    try {
        $result = $change();
        db()->commit();
        return $result;
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function recoverCampaignAttempts(): void
{
    $reason = 'Poprzedni proces zakończył się przed zapisaniem wyniku SMTP.';
    $tables = ['campaign_deliveries', 'campaign_tests'];
    if (offerCampaignsReady()) {
        $tables[] = 'conversation_campaign_deliveries';
    }
    foreach ($tables as $table) {
        if (!query("SELECT 1 FROM $table WHERE status = 'sending' LIMIT 1")->fetchColumn()) {
            continue;
        }
        campaignTransaction(static function () use ($reason, $table): void {
            if ($table !== 'campaign_tests') {
                query(
                    "UPDATE email_campaigns SET status = 'paused', pause_reason = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP()
                     WHERE status = 'running' AND id IN (SELECT campaign_id FROM $table WHERE status = 'sending')", [$reason]
                );
            }
            query(
                "UPDATE mail_attempts SET result = 'unknown', error = ?
                 WHERE id IN (SELECT attempt_id FROM $table WHERE status = 'sending')", [$reason]
            );
            query("UPDATE $table SET status = 'unknown', last_error = ? WHERE status = 'sending'", [$reason]);
        });
    }
}

function completeCampaignIfFinished(int $id, string $table): void
{
    query(
        "UPDATE email_campaigns SET status = 'completed', revision = revision + 1, updated_at = UTC_TIMESTAMP()
         WHERE id = ? AND status = 'running' AND NOT EXISTS
         (SELECT 1 FROM $table WHERE campaign_id = ? AND status IN ('pending', 'sending'))", [$id, $id]
    );
}

function claimCampaignDelivery(array $campaign): ?array
{
    return campaignTransaction(static function () use ($campaign): ?array {
        $id = (int) $campaign['id'];
        $table = campaignDeliveryTable($campaign);
        if (isset($campaign['weekday_mask'])) {
            $delivery = offerCampaignClaim($campaign);
        } else {
            query(
                "UPDATE campaign_deliveries d
                 LEFT JOIN prospects p ON p.id = d.prospect_id
                 LEFT JOIN prospect_consents c ON c.id = (SELECT MAX(last_consent.id) FROM prospect_consents last_consent
                     WHERE last_consent.prospect_id = p.id)
                 SET d.status = 'blocked', d.last_error = 'Zgoda lub status adresu zmieniły się po zatwierdzeniu kampanii.'
                 WHERE d.campaign_id = ? AND d.status = 'pending'
                 AND (p.excluded_at IS NOT NULL OR c.id IS NULL OR c.id <> d.consent_id OR c.decision <> 'granted')", [$id]
            );
            $delivery = query(
                "SELECT * FROM campaign_deliveries WHERE campaign_id = ? AND status = 'pending' ORDER BY id LIMIT 1", [$id]
            )->fetch();
        }
        if (!$delivery) {
            completeCampaignIfFinished($id, $table);
            return null;
        }
        $attempt = recordMailAttempt('campaign');
        query(
            "UPDATE $table SET status = 'sending', attempt_id = ?, attempted_at = UTC_TIMESTAMP() WHERE id = ?",
            [$attempt, $delivery['id']]
        );
        query('UPDATE email_campaigns SET next_at = TIMESTAMPADD(MINUTE, ?, UTC_TIMESTAMP()) WHERE id = ?', [
            $campaign['interval_minutes'], $id,
        ]);
        return $delivery + ['attempt' => $attempt];
    });
}

function dueCampaign(DateTimeImmutable $localTime): array|false
{
    $hour = $localTime->format('H:i');
    $window = '(m.window_start = m.window_end OR (m.window_start < m.window_end AND ? >= m.window_start AND ? < m.window_end)
        OR (m.window_start > m.window_end AND (? >= m.window_start OR ? < m.window_end)))';
    $fields = 'm.*';
    $join = '';
    $params = [$hour, $hour, $hour, $hour];
    if (offerCampaignsReady()) {
        $fields .= ', o.weekday_mask, o.offer_scope';
        $join = ' LEFT JOIN conversation_campaigns o ON o.campaign_id = m.id';
        $window .= ' AND (o.weekday_mask IS NULL OR (o.weekday_mask & CASE
            WHEN m.window_start > m.window_end AND ? < m.window_end THEN ? ELSE ? END) <> 0)';
        $params = [...$params, $hour, 1 << ((int) $localTime->modify('-1 day')->format('N') - 1), 1 << ((int) $localTime->format('N') - 1)];
    }
    return query(
        "SELECT $fields FROM email_campaigns m $join WHERE m.status = 'running'
         AND m.starts_at <= UTC_TIMESTAMP() AND m.next_at <= UTC_TIMESTAMP() AND $window ORDER BY m.next_at, m.id LIMIT 1", $params
    )->fetch();
}

function processCampaignQueue(callable $report): ?bool
{
    if (!campaignsReady() || !mailQueueLock(0)) {
        return null;
    }
    try {
        recoverCampaignAttempts();
        if ((int) correspondenceControl()['paused'] || correspondenceQuota() === 0) {
            return null;
        }
        $campaign = dueCampaign(new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')));
        if (!$campaign) {
            return null;
        }
        $delivery = claimCampaignDelivery($campaign);
        if (!$delivery) {
            return null;
        }
        $id = (int) $campaign['id'];
        $table = campaignDeliveryTable($campaign);
        $messageId = '<campaign-' . $id . '-' . $delivery['id'] . '@noventis24.pl>';
        [$status, $error] = deliverCampaignEmail($campaign, $delivery['recipient_email'], $delivery['recipient_name'], $messageId);
        campaignTransaction(static function () use ($id, $table, $delivery, $status, $error): void {
            finishMailAttempt($delivery['attempt'], $status, $error);
            query(
                "UPDATE $table SET status = ?, last_error = ?, accepted_at = IF(? = 'accepted', UTC_TIMESTAMP(), NULL)
                 WHERE id = ?", [$status, $error, $status, $delivery['id']]
            );
            if ($error !== null) {
                query(
                    "UPDATE email_campaigns SET status = 'paused', pause_reason = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP()
                     WHERE id = ?", [$error, $id]
                );
            } else {
                completeCampaignIfFinished($id, $table);
            }
        });
        $report($error === null ? "SMTP przyjął wiadomość kampanii #$id." : "Wstrzymano kampanię #$id po problemie SMTP.", $error !== null);
        return $error === null;
    } finally {
        mailQueueUnlock();
    }
}

function testCampaignEmail(int $id, int $revision, string $nonce, int $admin, ?callable $deliver = null): string
{
    if (!preg_match('/^[a-f0-9]{32}$/D', $nonce)) {
        throw new DomainException('Odśwież podgląd przed wysłaniem testu.');
    }
    if (!mailQueueLock(3)) {
        throw new DomainException('Kolejka pocztowa pracuje. Ponów po zakończeniu bieżącej próby.');
    }
    try {
        recoverCampaignAttempts();
        $campaign = campaignById($id);
        if ((int) $campaign['revision'] !== $revision) {
            throw new DomainException('Kampania zmieniła się od otwarcia. Sprawdź najnowszy podgląd.');
        }
        if (query('SELECT 1 FROM campaign_tests WHERE nonce = ?', [$nonce])->fetchColumn()) {
            throw new DomainException('Ta próba testowa jest już w historii.');
        }
        if (correspondenceQuota() === 0) {
            throw new DomainException('Limit SMTP jest wyczerpany.');
        }
        [$attempt, $test] = campaignTransaction(static function () use ($id, $nonce, $admin): array {
            $attempt = recordMailAttempt('campaign-test');
            query(
                "INSERT INTO campaign_tests (campaign_id, nonce, attempt_id, tested_by, tested_at, status)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), 'sending')", [$id, $nonce, $attempt, $admin]
            );
            return [$attempt, (int) db()->lastInsertId()];
        });
        [$status, $error] = ($deliver ?? deliverCampaignEmail(...))($campaign, CAMPAIGN_TEST_ADDRESS, '', "<campaign-test-$test@noventis24.pl>", true);
        campaignTransaction(static function () use ($test, $attempt, $status, $error): void {
            finishMailAttempt($attempt, $status, $error);
            query('UPDATE campaign_tests SET status = ?, last_error = ? WHERE id = ?', [$status, $error, $test]);
        });
        return $status;
    } finally {
        mailQueueUnlock();
    }
}
