<?php

declare(strict_types=1);

require_once __DIR__ . '/prospects.php';

const CONVERSATION_FIELDS = [
    'email' => 'Adres e-mail',
    'data_deklarowanej_rozmowy' => 'Data deklarowanej rozmowy',
    'status_deklaracji' => 'Status deklaracji',
    'osoba_lub_funkcja' => 'Osoba lub funkcja',
    'zakres_deklarowany' => 'Zakres deklarowany',
    'notatka_z_rozmowy' => 'Notatka z rozmowy',
];
const CONVERSATION_STATES = [
    'pending' => 'Do weryfikacji',
    'once' => 'Jednorazowa oferta',
    'marketing' => 'Przyszłe kampanie marketingowe',
    'rejected' => 'Bez uprawnienia',
];
const CONVERSATION_CSV_MAX_ROWS = 2000;
const CONVERSATION_CSV_MAX_BYTES = 2 * 1024 * 1024;

function conversationsReady(): bool
{
    static $ready;
    return $ready ??= correspondenceReady() && (bool) query(
        "SELECT 1 FROM schema_migrations WHERE version = '007_conversation_register.sql'"
    )->fetchColumn();
}

function offerCampaignsReady(): bool
{
    static $ready;
    return $ready ??= conversationsReady() && (bool) query(
        "SELECT 1 FROM schema_migrations WHERE version = '008_one_off_campaigns.sql'"
    )->fetchColumn();
}

function conversationFields(array $input): array
{
    [$email, $date, $status, $person, $scope, $notes] = array_map('trim', $input);
    foreach ([$status, $person, $scope, $notes] as $value) {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new DomainException('Użyj kodowania UTF-8.');
        }
    }
    return [
        correspondenceEmail($email),
        correspondenceDate($date),
        correspondenceText($status, 'Status deklaracji', 160),
        $person === '' ? '' : correspondenceText($person, 'Osoba lub funkcja', 255),
        $scope === '' ? '' : correspondenceText($scope, 'Zakres deklarowany', 1000, true),
        $notes === '' ? '' : correspondenceText($notes, 'Notatka z rozmowy', 4000, true),
    ];
}

function conversationData(array $row): array
{
    return [$row['email'], $row['conversation_on'], $row['declared_status'], $row['contact_person'], $row['declared_scope'], $row['notes']];
}

function conversationById(int $id): array
{
    $row = query(
        'SELECT c.*, p.email, p.name, p.excluded_at, u.message_id AS used_message
         FROM prospect_conversations c JOIN prospects p ON p.id = c.prospect_id
         LEFT JOIN conversation_offer_uses u ON u.conversation_id = c.id WHERE c.id = ?', [$id]
    )->fetch();
    if (!$row) {
        throw new DomainException('Wpis rozmowy jest niedostępny.');
    }
    return $row;
}

function conversationEvent(array $row, string $event, int $admin): void
{
    $snapshot = array_combine(array_keys(CONVERSATION_FIELDS), conversationData($row)) + [
        'review_state' => $row['review_state'],
        'verified_scope' => $row['verified_scope'],
        'review_evidence' => $row['review_evidence'],
        'marketing_consent_id' => $row['marketing_consent_id'],
        'prospect_id' => $row['prospect_id'],
    ];
    query(
        'INSERT INTO prospect_conversation_events (conversation_id, event, snapshot, admin_id, created_at)
         VALUES (?, ?, ?, ?, UTC_TIMESTAMP())', [$row['id'], $event, json($snapshot), $admin]
    );
}

function conversationRevision(array $row, int $revision): void
{
    if ((int) $row['revision'] !== $revision) {
        throw new DomainException('Wpis zmienił się od chwili otwarcia. Sprawdź najnowszą wersję.');
    }
}

function invalidateConversationReview(array $row, int $admin): void
{
    if ($row['review_state'] === 'once') {
        query(
            "UPDATE correspondence_messages m JOIN conversation_offer_messages l ON l.message_id = m.id
             SET m.status = 'blocked', m.last_error = 'Zmieniono weryfikację rozmowy.', m.revision = m.revision + 1
             WHERE l.conversation_id = ? AND m.status IN ('queued', 'paused')", [$row['id']]
        );
    }

    if ($row['marketing_consent_id'] === null) {
        return;
    }
    $recipient = prospectById((int) $row['prospect_id']);
    if ((string) $recipient['consent_id'] === (string) $row['marketing_consent_id']) {
        query(
            "INSERT INTO prospect_consents (prospect_id, decision, effective_on, evidence, admin_id, recorded_at)
             VALUES (?, 'revoked', ?, ?, ?, UTC_TIMESTAMP())",
            [$row['prospect_id'], $recipient['consent_on'], 'Cofnięto weryfikację udokumentowania zgody z rozmowy #' . $row['id'] . '.', $admin]
        );
        query('INSERT INTO conversation_consent_resets (consent_id, conversation_id) VALUES (?, ?)', [(int) db()->lastInsertId(), $row['id']]);
    }
}

function saveConversation(int $id, int $revision, array $fields, int $admin): void
{
    $values = conversationFields($fields);
    [$email, $date, $status, $person, $scope, $notes] = $values;
    correspondenceChange(static function () use ($id, $revision, $values, $email, $date, $status, $person, $scope, $notes, $admin): void {
        $row = conversationById($id);
        conversationRevision($row, $revision);
        if ($values === conversationData($row)) {
            return;
        }
        $prospect = query('SELECT id FROM prospects WHERE email = ?', [$email])->fetchColumn();
        if (!$prospect) {
            throw new DomainException('Adres musi należeć do istniejącego odbiorcy.');
        }
        $fingerprint = hash('sha256', json($values));
        $owner = query('SELECT conversation_id FROM prospect_conversation_keys WHERE fingerprint = ?', [$fingerprint])->fetchColumn();
        if ($owner && (int) $owner !== $id) {
            throw new DomainException('Taki wpis rozmowy istnieje już w rejestrze.');
        }
        if (!$owner) {
            query('INSERT INTO prospect_conversation_keys (fingerprint, conversation_id) VALUES (?, ?)', [$fingerprint, $id]);
        }
        invalidateConversationReview($row, $admin);
        conversationEvent($row, 'edit', $admin);
        query(
            "UPDATE prospect_conversations
             SET prospect_id = ?, conversation_on = ?, declared_status = ?, contact_person = ?, declared_scope = ?, notes = ?,
                 review_state = 'pending', verified_scope = NULL, review_evidence = NULL,
                 reviewed_by = NULL, reviewed_at = NULL, marketing_consent_id = NULL,
                 revision = revision + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?",
            [$prospect, $date, $status, $person, $scope, $notes, $id]
        );
    });
}

function verifyConversation(int $id, int $revision, string $decision, string $scope, string $evidence, int $admin): void
{
    if (!in_array($decision, ['once', 'marketing', 'rejected'], true)) {
        throw new DomainException('Wybierz wynik weryfikacji.');
    }
    $scope = $decision === 'rejected' ? null : correspondenceText($scope, 'Potwierdzony zakres kontaktu', 1000, true);
    $evidence = correspondenceText($evidence, 'Dokumentacja weryfikacji', 1000, true);
    correspondenceChange(static function () use ($id, $revision, $decision, $scope, $evidence, $admin): void {
        $row = conversationById($id);
        conversationRevision($row, $revision);
        if ($row['review_state'] !== 'pending') {
            throw new DomainException('Cofnij dotychczasową weryfikację przed zapisaniem nowej.');
        }
        if ($decision !== 'rejected' && $row['excluded_at'] !== null) {
            throw new DomainException('Adres jest na liście wykluczeń.');
        }
        $consent = null;
        if ($decision === 'once') {
            $problem = conversationOfferAvailability($row);
            if ($problem !== null) {
                throw new DomainException($problem);
            }
        }
        if ($decision === 'marketing') {
            $recipient = prospectById((int) $row['prospect_id']);
            $sameDayWithdrawal = $recipient['consent_on'] === $row['conversation_on'] && $recipient['consent'] === 'revoked'
                && !query('SELECT 1 FROM conversation_consent_resets WHERE consent_id = ? AND conversation_id = ?', [$recipient['consent_id'], $id])->fetchColumn();
            if ($recipient['consent_on'] > $row['conversation_on'] || $sameDayWithdrawal) {
                throw new DomainException('Data rozmowy nie uprawnia do zmiany nowszej decyzji lub wycofania zgody z tego samego dnia.');
            }
            query(
                "INSERT INTO prospect_consents (prospect_id, decision, effective_on, evidence, admin_id, recorded_at)
                 VALUES (?, 'granted', ?, ?, ?, UTC_TIMESTAMP())",
                [$row['prospect_id'], $row['conversation_on'], 'Zweryfikowana zgoda na przyszłe kampanie e-mail. Rejestr rozmów #' . $id . '.', $admin]
            );
            $consent = (int) db()->lastInsertId();
        }
        recordConversationReview($row, $decision, $scope, $evidence, $admin, $consent);
    });
}

function recordConversationReview(array $row, string $decision, ?string $scope, string $evidence, int $admin, ?int $consent = null): void
{
    query(
        'UPDATE prospect_conversations SET review_state = ?, verified_scope = ?, review_evidence = ?, reviewed_by = ?,
         reviewed_at = UTC_TIMESTAMP(), marketing_consent_id = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?',
        [$decision, $scope, $evidence, $admin, $consent, $row['id']]
    );
    $snapshot = array_replace($row, [
        'review_state' => $decision, 'verified_scope' => $scope, 'review_evidence' => $evidence, 'marketing_consent_id' => $consent,
    ]);
    conversationEvent($snapshot, 'review', $admin);
}

function resetConversation(int $id, int $revision, int $admin): void
{
    correspondenceChange(static function () use ($id, $revision, $admin): void {
        $row = conversationById($id);
        conversationRevision($row, $revision);
        if ($row['review_state'] === 'pending') {
            throw new DomainException('Wpis już oczekuje na weryfikację.');
        }
        invalidateConversationReview($row, $admin);
        conversationEvent($row, 'reset', $admin);
        query(
            "UPDATE prospect_conversations SET review_state = 'pending', verified_scope = NULL, review_evidence = NULL,
             reviewed_by = NULL, reviewed_at = NULL, marketing_consent_id = NULL,
             revision = revision + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?", [$id]
        );
    });
}

function conversationOfferAvailability(array $row): ?string
{
    if ($row['excluded_at'] !== null) {
        return 'Adres wykluczony z wysyłki.';
    }
    if ($row['used_message'] !== null || query(
        'SELECT 1 FROM conversation_offer_uses WHERE prospect_id = ? AND conversation_on = ?', [$row['prospect_id'], $row['conversation_on']]
    )->fetchColumn() || (offerCampaignsReady() && query(
        'SELECT 1 FROM conversation_campaign_uses WHERE conversation_id = ? OR (prospect_id = ? AND conversation_on = ?) LIMIT 1',
        [$row['id'], $row['prospect_id'], $row['conversation_on']]
    )->fetchColumn())) {
        return 'Jednorazową ofertę z tej rozmowy wykorzystano już przy próbie SMTP.';
    }
    if (query(
        "SELECT 1 FROM prospect_consents c WHERE c.prospect_id = ? AND c.decision = 'revoked' AND c.effective_on >= ?
         AND NOT EXISTS (SELECT 1 FROM conversation_consent_resets r WHERE r.consent_id = c.id) LIMIT 1",
        [$row['prospect_id'], $row['conversation_on']]
    )->fetchColumn()) {
        return 'W rejestrze jest późniejsze lub równoczesne wycofanie zgody.';
    }
    return null;
}

function conversationOfferForMessage(int $id): ?array
{
    if (!conversationsReady()) {
        return null;
    }
    $link = query('SELECT * FROM conversation_offer_messages WHERE message_id = ?', [$id])->fetch();
    return $link ? conversationById((int) $link['conversation_id']) + ['approved_revision' => $link['approved_revision']] : null;
}

function conversationOfferEligibility(array $row, array $message, bool $sending = false): ?string
{
    if ($row['review_state'] !== 'once' || (string) $row['prospect_id'] !== (string) $message['prospect_id']
        || ($sending && (string) $row['revision'] !== (string) $row['approved_revision'])) {
        return 'Uprawnienie do jednorazowej oferty wymaga ponownego sprawdzenia.';
    }
    return conversationOfferAvailability($row);
}
