<?php

declare(strict_types=1);

require_once __DIR__ . '/prospects.php';
require_once __DIR__ . '/conversations.php';

const CORRESPONDENCE_STATES = [
    'draft' => 'Szkic',
    'queued' => 'Zatwierdzona do wysyłki',
    'paused' => 'Wstrzymana',
    'cancelled' => 'Anulowana',
    'blocked' => 'Zablokowana',
    'sending' => 'Trwa próba SMTP',
    'accepted' => 'Przyjęta przez SMTP',
    'confirmed' => 'Dostarczenie potwierdzone ręcznie',
    'failed' => 'Błąd SMTP',
    'unknown' => 'Wynik próby nieznany',
    'bounced' => 'Niedostarczenie odnotowane ręcznie',
];

function correspondenceTemplates(): array
{
    $packs = [
        'gminy' => ['Gminy i miasta', 'Utrzymanie obiektów i terenów gminnych dla {{instytucja}}',
            'Możemy wspólnie ustalić harmonogram dla kilku adresów, sezonowy zakres prac i sposób odbioru zadań w poszczególnych jednostkach.'],
        'szkoly' => ['Szkoły i przedszkola', 'Obsługa obiektów oświatowych {{instytucja}}',
            'Plan prac możemy dopasować do zajęć, egzaminów i przerw szkolnych. Przy wycenie uwzględnimy zasady dostępu do sal i terenów zewnętrznych.'],
        'straz' => ['OSP i PSP', 'Utrzymanie remizy i otoczenia {{instytucja}}',
            'Przy pracach w obrębie remizy ustalamy dostępność wjazdu, kolejność prac i terminy z uwzględnieniem wyjazdów jednostki.'],
        'mieszkania' => ['Spółdzielnie i wspólnoty', 'Obsługa nieruchomości {{instytucja}}',
            'Zakres możemy rozpisać według budynków, części wspólnych i zadań sezonowych. Określimy także sposób zgłaszania usterek.'],
        'firmy' => ['Przedsiębiorstwa', 'Obsługa nieruchomości firmowych {{instytucja}}',
            'Przy planowaniu uwzględnimy godziny pracy, ruch dostaw i dostępność placów, parkingów oraz pomieszczeń.'],
        'ogolny' => ['Oferta ogólna NOVENTIS', 'Oferta usług NOVENTIS dla {{instytucja}}',
            'Łączymy prace jednorazowe i stałą obsługę nieruchomości. Wycena zależy od zakresu, lokalizacji i częstotliwości prac.'],
    ];
    $templates = [];
    foreach ($packs as $key => [$name, $subject, $context]) {
        $templates[$key] = [
            'name' => $name, 'subject' => $subject,
            'body' => "Dzień dobry,\n\nprzedstawiamy ofertę NOVENTIS PSA dla {{instytucja}}. Obsługujemy Łomżę i okolice.\n\n"
                . "Proponowany zakres: {{uslugi}}.\n\n$context\n\n"
                . "Jeśli chcą Państwo porozmawiać o konkretnym obiekcie, prosimy o adres, krótki opis potrzeb i planowany termin.",
        ];
    }
    foreach (query('SELECT id, name, subject, body FROM correspondence_templates ORDER BY name, id') as $template) {
        $templates['wlasny-' . $template['id']] = $template;
    }
    return $templates;
}

function correspondenceServices(): string
{
    $public = catalogue()['uslugi'];
    $labels = [
        'utrzymanie-czystosci' => 'utrzymanie czystości', 'uslugi-brukarskie' => 'brukarstwo',
        'ogrodzenia' => 'ogrodzenia', 'bramy-i-furtki' => 'bramy i furtki', 'automatyka-bramowa' => 'automatyka bramowa',
        'domofony-i-wideodomofony' => 'domofony i wideodomofony', 'monitoring-i-bezpieczenstwo' => 'monitoring CCTV',
        'systemy-alarmowe' => 'systemy alarmowe', 'utrzymanie-terenow-zielonych' => 'utrzymanie zieleni',
        'odsniezanie' => 'odśnieżanie', 'prace-techniczne-i-remontowe' => 'prace techniczne i remontowe',
    ];
    return implode(', ', array_intersect_key($labels, $public));
}

function correspondenceSchedule(string $value): string
{
    $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Europe/Warsaw'));
    if (!$time || $time->format('Y-m-d\TH:i') !== $value || $value < '2000-01-01' || $value > '9999-12-31T23:59') {
        throw new DomainException('Podaj poprawny termin wysyłki w czasie polskim.');
    }
    return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function correspondenceLocal(?string $value, string $format = 'Y-m-d H:i'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Warsaw'))->format($format);
}

function correspondenceEligibility(array $recipient, ?array $request): ?string
{
    if ($recipient['excluded_at'] !== null) {
        return 'Adres wykluczony z wysyłki.';
    }
    if ($request !== null) {
        return $request['closed_at'] === null ? null : 'Kontekst zapytania jest zamknięty.';
    }
    return $recipient['consent'] === 'granted' ? null : 'Brak wymaganej zgody na informację handlową.';
}

function correspondenceMessage(int $id): array
{
    $item = query('SELECT * FROM correspondence_messages WHERE id = ?', [$id])->fetch();
    if (!$item) {
        throw new DomainException('Wiadomość jest niedostępna.');
    }
    return $item;
}

function correspondenceBody(array $item): string
{
    $body = $item['body'] . "\n\nZ poważaniem,\nNOVENTIS PSA – Biuro\n"
        . COMPANY_EMAIL . "\nhttps://noventis24.pl";
    if ($item['request_id'] === null) {
        $body .= "\n\nZgodę na otrzymywanie informacji handlowych można wycofać, odpowiadając na tę wiadomość.";
    }
    return $body;
}

function createCorrespondenceDrafts(array $recipients, int $requestId, string $batch, array $fields, int $admin, int $conversationId = 0): void
{
    if (!$recipients || count($recipients) > 50 || !preg_match('/^[a-f0-9]{32}$/D', $batch)
        || (($requestId || $conversationId) && count($recipients) !== 1) || ($requestId && $conversationId)) {
        throw new DomainException('Wybierz od 1 do 50 odbiorców. Odpowiedź i oferta jednorazowa mają jednego adresata i jedną podstawę.');
    }
    if ($conversationId) {
        if (!conversationsReady()) {
            throw new DomainException('Zastosuj migrację rejestru rozmów.');
        }
        $offer = conversationById($conversationId);
        $problem = conversationOfferEligibility($offer, ['prospect_id' => $recipients[0]]);
        if ($problem !== null) {
            throw new DomainException($problem);
        }
    }
    [$subject, $body, $services, $schedule] = $fields;
    $subject = correspondenceText($subject, 'Temat', 200);
    $body = correspondenceText($body, 'Treść', 12000, true);
    $services = correspondenceText($services, 'Zakres usług', 1000, true);
    $schedule = correspondenceSchedule($schedule);

    db()->beginTransaction();
    try {
        foreach ($recipients as $id) {
            $recipient = prospectById($id);
            if ($requestId) {
                prospectRequest($requestId, $id);
            }
            $values = ['{{instytucja}}' => $recipient['name'], '{{uslugi}}' => $services];
            $personalSubject = correspondenceText(strtr($subject, $values), 'Temat po personalizacji', 200);
            $personalBody = correspondenceText(strtr($body, $values), 'Treść po personalizacji', 12000, true);
            $insert = query(
                'INSERT INTO correspondence_messages
                 (batch_key, prospect_id, request_id, recipient_name, recipient_email, subject, body, scheduled_at, created_at, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?) ON DUPLICATE KEY UPDATE id = correspondence_messages.id',
                [$batch, $id, $requestId ?: null, $recipient['name'], $recipient['email'], $personalSubject, $personalBody, $schedule, $admin]
            );
            if ($conversationId && $insert->rowCount() === 1) {
                query(
                    'INSERT INTO conversation_offer_messages (message_id, conversation_id) VALUES (?, ?)',
                    [(int) db()->lastInsertId(), $conversationId]
                );
            }
        }
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

function correspondenceRevision(array $item, int $revision): void
{
    if ((int) $item['revision'] !== $revision) {
        throw new DomainException('Wiadomość zmieniła się od otwarcia. Sprawdź najnowszy podgląd.');
    }
}

function editCorrespondenceDraft(int $id, int $revision, string $subject, string $body, string $schedule): void
{
    $subject = correspondenceText($subject, 'Temat', 200);
    $body = correspondenceText($body, 'Treść', 12000, true);
    $schedule = correspondenceSchedule($schedule);
    correspondenceChange(static function () use ($id, $revision, $subject, $body, $schedule): void {
        $item = correspondenceMessage($id);
        correspondenceRevision($item, $revision);
        if (!in_array($item['status'], ['draft', 'queued', 'paused', 'blocked', 'failed'], true)) {
            throw new DomainException('Tego stanu wiadomości nie można edytować.');
        }
        query(
            "UPDATE correspondence_messages SET subject = ?, body = ?, scheduled_at = ?, status = 'draft', consent_id = NULL,
             approved_at = NULL, approved_by = NULL, last_error = NULL, revision = revision + 1 WHERE id = ?",
            [$subject, $body, $schedule, $id]
        );
    });
}

function approveCorrespondence(int $id, int $revision, int $admin): void
{
    correspondenceChange(static function () use ($id, $revision, $admin): void {
        $item = correspondenceMessage($id);
        correspondenceRevision($item, $revision);
        if (!in_array($item['status'], ['draft', 'paused'], true)) {
            throw new DomainException('Zatwierdź gotowy szkic lub wstrzymaną wiadomość.');
        }
        $recipient = prospectById((int) $item['prospect_id']);
        $request = $item['request_id'] === null ? null : prospectRequest((int) $item['request_id'], (int) $recipient['id']);
        $offer = conversationOfferForMessage($id);
        $problem = $offer ? conversationOfferEligibility($offer, $item) : correspondenceEligibility($recipient, $request);
        if ($problem !== null) {
            throw new DomainException($problem);
        }
        if ($offer) {
            if (query(
                "SELECT 1 FROM conversation_offer_messages l JOIN prospect_conversations c ON c.id = l.conversation_id
                 JOIN correspondence_messages m ON m.id = l.message_id
                 WHERE c.prospect_id = ? AND c.conversation_on = ? AND m.id <> ? AND m.status IN ('queued', 'paused') LIMIT 1",
                [$offer['prospect_id'], $offer['conversation_on'], $id]
            )->fetchColumn()) {
                throw new DomainException('Dla tego adresu i daty rozmowy zatwierdzono już jednorazową ofertę.');
            }
            query('UPDATE conversation_offer_messages SET approved_revision = ? WHERE message_id = ?', [$offer['revision'], $id]);
        }
        query(
            "UPDATE correspondence_messages SET status = 'queued', approved_by = ?, approved_at = UTC_TIMESTAMP(),
             consent_id = ?, last_error = NULL, revision = revision + 1 WHERE id = ?",
            [$admin, $request === null && !$offer ? $recipient['consent_id'] : null, $id]
        );
        prospectActivity((int) $recipient['id'], $id, 'approved', 'Zatwierdzono indywidualną treść i termin wysyłki.', $admin);
    });
}

function changeCorrespondenceState(int $id, int $revision, string $action, string $evidence, int $admin): void
{
    correspondenceChange(static function () use ($id, $revision, $action, $evidence, $admin): void {
        $item = correspondenceMessage($id);
        correspondenceRevision($item, $revision);
        $status = $item['status'];
        $next = match ($action) {
            'pause-message' => $status === 'queued' ? 'paused' : null,
            'cancel-message' => in_array($status, ['draft', 'queued', 'paused', 'blocked', 'failed'], true) ? 'cancelled' : null,
            'confirm-delivery' => in_array($status, ['accepted', 'unknown'], true) ? 'confirmed' : null,
            'record-bounce' => in_array($status, ['accepted', 'unknown', 'confirmed'], true) ? 'bounced' : null,
            default => null,
        };
        if ($next === null) {
            throw new DomainException('Ta operacja jest niedostępna dla obecnego statusu.');
        }
        if (in_array($next, ['confirmed', 'bounced'], true)) {
            $evidence = correspondenceText($evidence, 'Źródło ustalenia', 1000);
            prospectActivity((int) $item['prospect_id'], $id, $next, $evidence, $admin);
        }
        query(
            "UPDATE correspondence_messages SET status = ?, confirmed_at = IF(? = 'confirmed', UTC_TIMESTAMP(), confirmed_at),
             revision = revision + 1 WHERE id = ?", [$next, $next, $id]
        );
        if ($next === 'bounced') {
            pauseCorrespondenceQueue("Ręcznie odnotowano niedostarczenie wiadomości #$id.");
        }
    });
}

function pauseCorrespondenceQueue(string $reason): void
{
    query('UPDATE correspondence_control SET paused = 1, pause_reason = ? WHERE id = 1', [$reason]);
}

function correspondenceControl(): array
{
    return query('SELECT * FROM correspondence_control WHERE id = 1')->fetch();
}

function correspondenceQuota(): int
{
    $limits = correspondenceControl();
    $usage = query(
        'SELECT COUNT(*) AS daily, COUNT(CASE WHEN attempted_at >= UTC_TIMESTAMP() - INTERVAL 1 HOUR THEN 1 END) AS hourly
         FROM mail_attempts WHERE attempted_at >= UTC_TIMESTAMP() - INTERVAL 1 DAY'
    )->fetch();
    return max(0, min((int) $limits['hourly_limit'] - (int) $usage['hourly'], (int) $limits['daily_limit'] - (int) $usage['daily']));
}

function recordMailAttempt(string $kind, ?int $message = null): int
{
    query(
        "INSERT INTO mail_attempts (kind, message_id, result, attempted_at) VALUES (?, ?, 'started', UTC_TIMESTAMP())",
        [$kind, $message]
    );
    return (int) db()->lastInsertId();
}

function finishMailAttempt(int $attempt, string $result, ?string $error = null): void
{
    query('UPDATE mail_attempts SET result = ?, error = ? WHERE id = ?', [$result, $error, $attempt]);
}
