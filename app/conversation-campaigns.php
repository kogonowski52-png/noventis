<?php

declare(strict_types=1);

require_once __DIR__ . '/conversations.php';

const OFFER_CAMPAIGN_INTERVALS = [5, 10, 15, 20, 30, 60];
const OFFER_CAMPAIGN_WEEKDAYS = [1 => 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];
const CONVERSATION_SELECTION_LIMIT = 5000;

function offerCampaignSchedule(array $weekdays, string $scope): array
{
    $mask = 0;
    foreach ($weekdays as $day) {
        if (!is_string($day) || !preg_match('/^[1-7]$/D', $day)) {
            throw new DomainException('Wybierz prawidłowe dni wysyłki.');
        }
        $mask |= 1 << ((int) $day - 1);
    }
    if (!$mask) {
        throw new DomainException('Wybierz co najmniej jeden dzień wysyłki.');
    }
    return [$mask, correspondenceText($scope, 'Potwierdzony zakres oferty', 1000, true)];
}

function offerCampaignCandidates(array $selection): array
{
    $selected = [];
    foreach (array_chunk(array_keys($selection), 250) as $ids) {
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        foreach (query(
            "SELECT c.id, c.prospect_id, c.revision, c.conversation_on, c.declared_status, c.contact_person, c.declared_scope,
                    c.notes, c.review_state, c.verified_scope,
                    p.email, p.name, p.excluded_at,
                    EXISTS (SELECT 1 FROM conversation_offer_uses u WHERE u.conversation_id = c.id) AS used_individual,
                    EXISTS (SELECT 1 FROM conversation_campaign_uses u WHERE u.conversation_id = c.id) AS used_campaign,
                    i.message_id AS used_message, u.delivery_id AS used_delivery,
                    EXISTS (SELECT 1 FROM prospect_consents pc WHERE pc.prospect_id = c.prospect_id AND pc.decision = 'revoked'
                        AND pc.effective_on >= c.conversation_on AND NOT EXISTS
                        (SELECT 1 FROM conversation_consent_resets r WHERE r.consent_id = pc.id)) AS withdrawn
             FROM prospect_conversations c JOIN prospects p ON p.id = c.prospect_id
             LEFT JOIN conversation_offer_uses i ON i.prospect_id = c.prospect_id AND i.conversation_on = c.conversation_on
             LEFT JOIN conversation_campaign_uses u ON u.prospect_id = c.prospect_id AND u.conversation_on = c.conversation_on
             WHERE c.id IN ($placeholders)", $ids
        ) as $row) {
            $selected[(int) $row['id']] = $row;
        }
    }
    return array_replace(array_intersect_key($selection, $selected), $selected);
}

function verifyOfferSelection(array $selection, string $scope, string $evidence, int $admin): array
{
    $scope = correspondenceText($scope, 'Potwierdzony zakres oferty', 1000, true);
    $evidence = correspondenceText($evidence, 'Wykaz dokumentacji', 1000, true);
    return correspondenceChange(static function () use ($selection, $scope, $evidence, $admin): array {
        $rows = offerCampaignCandidates($selection);
        $added = 0;
        foreach ($rows as $row) {
            if ($row['review_state'] !== 'pending' || (int) $row['revision'] !== (int) $selection[$row['id']]
                || offerCandidateProblem($row) !== null) {
                continue;
            }
            recordConversationReview($row, 'once', $scope, $evidence, $admin);
            $added++;
        }
        audit($admin, "Zbiorcza weryfikacja jednorazowych ofert. Zatwierdzono: $added. Wybrano: " . count($selection) . '.');
        return [$added, count($selection) - $added];
    });
}

function offerCandidateProblem(array $row): ?string
{
    return match (true) {
        $row['excluded_at'] !== null => 'Adres jest na liście wykluczeń.',
        $row['used_message'] !== null || $row['used_delivery'] !== null || $row['used_individual'] || $row['used_campaign']
            => 'Uprawnienie wykorzystano przy próbie SMTP.',
        (bool) $row['withdrawn'] => 'Odnotowano wycofanie zgody po rozmowie lub w jej dniu.',
        default => null,
    };
}

function offerCampaignQualification(array $campaign): array
{
    $entries = query(
        'SELECT id, conversation_id, conversation_revision, prospect_id, recipient_email
         FROM conversation_campaign_deliveries WHERE campaign_id = ? ORDER BY id', [$campaign['id']]
    )->fetchAll();
    $candidates = offerCampaignCandidates(array_column($entries, 'conversation_revision', 'conversation_id'));
    $addresses = [];
    $decisions = [];
    foreach ($entries as $entry) {
        $row = $candidates[$entry['conversation_id']];
        $problem = match (true) {
            (int) $row['revision'] !== (int) $entry['conversation_revision'] => 'Wpis zmienił się po wyborze odbiorców.',
            $row['review_state'] !== 'once' => 'Brak zweryfikowanego uprawnienia do jednorazowej oferty.',
            $row['verified_scope'] !== $campaign['offer_scope'] => 'Potwierdzony zakres rozmowy jest inny niż zakres kampanii.',
            default => offerCandidateProblem($row),
        };
        if ($problem === null && isset($addresses[$entry['recipient_email']])) {
            $problem = 'Adres już jest zakwalifikowany do tej kampanii.';
        }
        if ($problem === null) {
            $addresses[$entry['recipient_email']] = true;
        }
        $decisions[$entry['id']] = $problem;
    }
    return $decisions;
}

function offerCampaignSaveAudience(int $id, array $selection): void
{
    $insert = db()->prepare(
        'INSERT INTO conversation_campaign_deliveries (campaign_id, conversation_id, conversation_revision, prospect_id, recipient_name, recipient_email)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $rows = offerCampaignCandidates($selection);
    foreach ($rows as $row) {
        $insert->execute([$id, $row['id'], $selection[$row['id']], $row['prospect_id'], $row['name'], $row['email']]);
    }
    if (!$rows) {
        throw new DomainException('Wybrane wpisy są niedostępne.');
    }
}

function offerCampaignApprove(array $campaign, int $admin): void
{
    $decisions = offerCampaignQualification($campaign);
    if (!in_array(null, $decisions, true)) {
        throw new DomainException('W wyborze nie ma aktualnych uprawnień do jednorazowej oferty w tym zakresie.');
    }
    $update = db()->prepare(
        'UPDATE conversation_campaign_deliveries SET status = ?, last_error = ?, qualified_at = IF(? = 1, UTC_TIMESTAMP(), NULL) WHERE id = ?'
    );
    foreach ($decisions as $id => $problem) {
        $update->execute([$problem === null ? 'pending' : 'blocked', $problem, (int) ($problem === null), $id]);
    }
    query(
        'UPDATE email_campaigns SET audience_count = ?, approved_by = ?, approved_at = UTC_TIMESTAMP() WHERE id = ?',
        [count($decisions), $admin, $campaign['id']]
    );
}

function offerCampaignDeliveryProblem(array $campaign, array $entry): ?string
{
    $row = conversationById((int) $entry['conversation_id']);
    if ((int) $row['revision'] !== (int) $entry['conversation_revision']
        || $row['review_state'] !== 'once' || $row['verified_scope'] !== $campaign['offer_scope']
        || (int) $row['prospect_id'] !== (int) $entry['prospect_id'] || $row['email'] !== $entry['recipient_email']) {
        return 'Wpis lub zakres uprawnienia zmienił się po zakwalifikowaniu.';
    }
    return conversationOfferAvailability($row);
}

function offerCampaignClaim(array $campaign): ?array
{
    $id = (int) $campaign['id'];
    $table = 'conversation_campaign_deliveries';
    while ($entry = query("SELECT * FROM $table WHERE campaign_id = ? AND status = 'pending' ORDER BY id LIMIT 1", [$id])->fetch()) {
        $problem = offerCampaignDeliveryProblem($campaign, $entry);
        if ($problem !== null) {
            query("UPDATE $table SET status = 'blocked', last_error = ? WHERE id = ?", [$problem, $entry['id']]);
            continue;
        }
        query(
            'INSERT INTO conversation_campaign_uses (prospect_id, conversation_on, conversation_id, delivery_id, attempted_at)
             SELECT prospect_id, conversation_on, id, ?, UTC_TIMESTAMP() FROM prospect_conversations WHERE id = ?',
            [$entry['id'], $entry['conversation_id']]
        );
        return $entry;
    }
    return null;
}
