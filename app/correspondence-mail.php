<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\SMTP;

require_once ROOT . '/vendor/autoload.php';

final class CorrespondenceSmtp extends SMTP
{
    public bool $accepted = false;
    public bool $uncertain = false;
    public ?string $diagnosis = null;

    protected function sendCommand($command, $commandstring, $expect)
    {
        $success = parent::sendCommand($command, $commandstring, $expect);
        if ($command === 'DATA END' && $success) {
            $this->accepted = true;
        }
        if (!$success && !in_array($command, ['QUIT', 'RSET'], true)) {
            $code = (int) ($this->getError()['smtp_code'] ?? 0);
            $definitiveRejection = $code >= 400 && $code < 600;
            $this->uncertain = $command === 'DATA END' && !$definitiveRejection;
            $step = match ($command) {
                'MAIL FROM' => 'nadawca',
                'RCPT TO' => 'odbiorca',
                'DATA', 'DATA END' => 'przyjęcie treści',
                'STARTTLS' => 'negocjacja TLS',
                'EHLO', 'HELO' => 'powitanie',
                default => 'uwierzytelnienie lub sesja',
            };
            $this->diagnosis = ($definitiveRejection ? "SMTP $code" : 'Brak prawidłowej odpowiedzi SMTP') . " ($step).";
        }
        return $success;
    }
}

function recoverCorrespondenceAttempt(): void
{
    $reason = 'Poprzedni proces zakończył się przed zapisaniem wyniku SMTP.';
    if (!query("SELECT 1 FROM correspondence_messages WHERE status = 'sending' LIMIT 1")->fetchColumn()) {
        return;
    }
    db()->beginTransaction();
    try {
        query(
            "UPDATE mail_attempts SET result = 'unknown', error = ?
             WHERE kind = 'correspondence' AND result = 'started'", [$reason]
        );
        query(
            "UPDATE correspondence_messages SET status = 'unknown', last_error = ?, revision = revision + 1 WHERE status = 'sending'",
            [$reason]
        );
        pauseCorrespondenceQueue($reason);
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function claimCorrespondenceAttempt(int $id, ?array $offer = null): int
{
    db()->beginTransaction();
    try {
        if ($offer !== null) {
            // Zużycie uprawnienia i rozpoczęcie próby SMTP muszą być zapisane razem.
            query(
                'INSERT INTO conversation_offer_uses (prospect_id, conversation_on, conversation_id, message_id, attempted_at)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP())',
                [$offer['prospect_id'], $offer['conversation_on'], $offer['id'], $id]
            );
        }
        query("UPDATE correspondence_messages SET status = 'sending', revision = revision + 1 WHERE id = ?", [$id]);
        $attempt = recordMailAttempt('correspondence', $id);
        db()->commit();
        return $attempt;
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function sendCorrespondence(array $item, int $attempt): bool
{
    $id = (int) $item['id'];
    $smtp = new CorrespondenceSmtp();
    $error = null;
    try {
        $mail = smtpMailer(COMPANY_EMAIL, 'NOVENTIS PSA – Biuro');
        $mail->setSMTPInstance($smtp);
        $mail->addAddress($item['recipient_email'], $item['recipient_name']);
        $mail->addReplyTo(COMPANY_EMAIL, 'NOVENTIS PSA – Biuro');
        $mail->isHTML(false);
        $mail->Subject = $item['subject'];
        $mail->Body = correspondenceBody($item);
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

    $status = $error === null ? 'accepted' : ($smtp->uncertain ? 'unknown' : 'failed');
    db()->beginTransaction();
    try {
        finishMailAttempt($attempt, $status, $error);
        query(
            "UPDATE correspondence_messages SET status = ?, last_error = ?, accepted_at = IF(? = 'accepted', UTC_TIMESTAMP(), NULL),
             revision = revision + 1 WHERE id = ?", [$status, $error, $status, $id]
        );
        if ($error !== null) {
            pauseCorrespondenceQueue("Wiadomość #$id. $error");
        }
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
    return $error === null;
}

function processCorrespondenceQueue(int $limit, callable $report): array
{
    $attempted = 0;
    for ($i = 0; $i < $limit; $i++) {
        if (!mailQueueLock(0)) {
            return [$attempted, false];
        }
        try {
            recoverCorrespondenceAttempt();
            if ((int) correspondenceControl()['paused'] || correspondenceQuota() === 0) {
                return [$attempted, false];
            }
            $item = query(
                "SELECT * FROM correspondence_messages
                 WHERE status = 'queued' AND approved_at IS NOT NULL AND approved_by IS NOT NULL
                 AND scheduled_at <= UTC_TIMESTAMP() ORDER BY scheduled_at, id LIMIT 1"
            )->fetch();
            if (!$item) {
                return [$attempted, false];
            }
            $id = (int) $item['id'];
            $recipient = prospectById((int) $item['prospect_id']);
            $request = $item['request_id'] === null ? null : prospectRequest((int) $item['request_id'], (int) $recipient['id']);
            $offer = conversationOfferForMessage($id);
            $reason = $offer ? conversationOfferEligibility($offer, $item, true) : correspondenceEligibility($recipient, $request);
            if ($reason === null && !$offer && $request === null && (string) $recipient['consent_id'] !== (string) $item['consent_id']) {
                $reason = 'Po zatwierdzeniu zmienił się wpis zgody. Ponownie przejrzyj wiadomość.';
            }
            if ($reason !== null) {
                query(
                    "UPDATE correspondence_messages SET status = 'blocked', last_error = ?, revision = revision + 1 WHERE id = ?",
                    [$reason, $id]
                );
                continue;
            }

            $attempted++;
            if (!sendCorrespondence($item, claimCorrespondenceAttempt($id, $offer))) {
                $report("Wstrzymano korespondencję po problemie SMTP przy wiadomości #$id.", true);
                return [$attempted, true];
            }
            $report("SMTP przyjął wiadomość #$id.", false);
        } finally {
            mailQueueUnlock();
        }
    }
    return [$attempted, false];
}
