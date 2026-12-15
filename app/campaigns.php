<?php

declare(strict_types=1);

require_once ROOT . '/app/correspondence.php';
require_once ROOT . '/app/campaign-html.php';
require_once ROOT . '/app/conversation-campaigns.php';

const CAMPAIGN_TEST_ADDRESS = 'kogonowski52@gmail.com';
const CAMPAIGN_INTERVALS = [5, 10, 15, 30, 60];
const CAMPAIGN_STATES = [
    'draft' => 'Szkic', 'approved' => 'Zatwierdzona', 'running' => 'Uruchomiona',
    'paused' => 'Wstrzymana', 'completed' => 'Zakończona', 'cancelled' => 'Anulowana',
];
const CAMPAIGN_DELIVERY_STATES = [
    'pending' => 'Oczekuje', 'sending' => 'Próba SMTP', 'accepted' => 'Przyjęta przez SMTP',
    'blocked' => 'Zablokowana', 'failed' => 'Błąd SMTP', 'unknown' => 'Nieznany wynik', 'cancelled' => 'Anulowana',
];

function campaignsReady(): bool
{
    static $ready;
    return $ready ??= correspondenceReady() && (bool) query(
        "SELECT 1 FROM schema_migrations WHERE version = '006_campaigns.sql'"
    )->fetchColumn();
}

function campaignById(int $id): array
{
    $row = query('SELECT * FROM email_campaigns WHERE id = ?', [$id])->fetch();
    if (!$row) {
        throw new DomainException('Kampania jest niedostępna.');
    }
    $row['audience'] = json_decode($row['audience'], true, flags: JSON_THROW_ON_ERROR);
    return $row + (offerCampaignsReady()
        ? (query('SELECT weekday_mask, offer_scope FROM conversation_campaigns WHERE campaign_id = ?', [$id])->fetch() ?: [])
        : []);
}

function campaignDeliveryTable(array $campaign): string
{
    return isset($campaign['weekday_mask']) ? 'conversation_campaign_deliveries' : 'campaign_deliveries';
}

function campaignAudience(array $categories, string $locality, string $distance): array
{
    foreach ($categories as $category) {
        if (!is_string($category) || !isset(PROSPECT_CATEGORIES[$category])) {
            throw new DomainException('Wybierz prawidłowe kategorie.');
        }
    }
    if ($locality !== '') {
        $locality = correspondenceText($locality, 'Miejscowość', 120);
    }
    if ($distance !== '' && !preg_match('/^(?:0|[1-9][0-9]{0,3})$/D', $distance)) {
        throw new DomainException('Podaj odległość w pełnych kilometrach, do 9999.');
    }
    return ['categories' => array_values(array_unique($categories)), 'locality' => $locality, 'distance' => $distance === '' ? null : (int) $distance];
}

function campaignSelection(array $audience, bool $eligibleOnly): array
{
    [$sql, $params] = prospectSelection('', '', '', '');
    $conditions = [];
    if ($audience['categories']) {
        $placeholders = implode(', ', array_fill(0, count($audience['categories']), '?'));
        $conditions[] = "p.category IN ($placeholders)";
        $params = $audience['categories'];
    }
    if ($audience['locality'] !== '') {
        $conditions[] = 'p.locality = ?';
        $params[] = $audience['locality'];
    }
    if ($audience['distance'] !== null) {
        $conditions[] = "(p.distance_km <= ? OR (p.distance_km IS NULL AND p.locality = 'Łomża'))";
        $params[] = $audience['distance'];
    }
    if ($eligibleOnly) {
        $conditions[] = "p.excluded_at IS NULL AND c.decision = 'granted'";
    }
    return [$sql . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : ''), $params];
}

function campaignAudienceCounts(array $audience): array
{
    [$sql, $params] = campaignSelection($audience, false);
    return query(
        "SELECT COUNT(*) AS matched, COUNT(CASE WHEN p.excluded_at IS NULL AND c.decision = 'granted' THEN 1 END) AS eligible $sql",
        $params
    )->fetch();
}

function saveCampaign(int $id, int $revision, array $fields, array $categories, bool $logo, int $admin, ?array $offer = null): int
{
    [$name, $subject, $html, $locality, $distance, $start, $from, $to, $interval] = $fields;
    $name = correspondenceText($name, 'Nazwa kampanii', 150);
    $subject = correspondenceText($subject, 'Temat', 200);
    $html = campaignCleanHtml($html);
    $audience = json(campaignAudience($categories, $locality, $distance));
    $start = correspondenceSchedule($start);
    foreach ([$from, $to] as $hour) {
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $hour)) {
            throw new DomainException('Podaj poprawne godziny wysyłki.');
        }
    }
    if (!in_array($interval, array_map('strval', $offer ? OFFER_CAMPAIGN_INTERVALS : CAMPAIGN_INTERVALS), true)) {
        throw new DomainException('Wybierz dostępny odstęp wysyłki.');
    }
    $values = [$name, $subject, $html, (int) $logo, $audience, $start, $start, $from, $to, (int) $interval];
    return correspondenceChange(static function () use ($values, $id, $revision, $admin, $offer): int {
        if (!$id) {
            query(
                'INSERT INTO email_campaigns (name, subject, html, logo, audience, starts_at, next_at, window_start, window_end,
                 interval_minutes, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
                [...$values, $admin]
            );
            $saved = (int) db()->lastInsertId();
            if ($offer) {
                query(
                    'INSERT INTO conversation_campaigns (campaign_id, weekday_mask, offer_scope) VALUES (?, ?, ?)',
                    [$saved, $offer['weekdays'], $offer['scope']]
                );
                offerCampaignSaveAudience($saved, $offer['selection']);
            }
            return $saved;
        }
        $changed = query(
            "UPDATE email_campaigns SET name = ?, subject = ?, html = ?, logo = ?, audience = ?, starts_at = ?, next_at = ?,
             window_start = ?, window_end = ?, interval_minutes = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND revision = ? AND status = 'draft'", [...$values, $id, $revision]
        )->rowCount();
        if (!$changed) {
            throw new DomainException('Kampania zmieniła się od otwarcia. Edytować można aktualny szkic.');
        }
        if ($offer) {
            query('UPDATE conversation_campaigns SET weekday_mask = ?, offer_scope = ? WHERE campaign_id = ?', [$offer['weekdays'], $offer['scope'], $id]);
        }
        return $id;
    });
}

function changeCampaign(int $id, int $revision, string $action, int $admin): void
{
    correspondenceChange(static function () use ($id, $revision, $action, $admin): void {
        $campaign = campaignById($id);
        if ((int) $campaign['revision'] !== $revision) {
            throw new DomainException('Kampania zmieniła się od otwarcia. Sprawdź najnowszy stan.');
        }
        $status = $campaign['status'];
        $next = match ($action) {
            'approve' => $status === 'draft' ? 'approved' : null,
            'start' => $status === 'approved' ? 'running' : null,
            'resume' => $status === 'paused' ? 'running' : null,
            'pause' => $status === 'running' ? 'paused' : null,
            'cancel' => in_array($status, ['draft', 'approved', 'running', 'paused'], true) ? 'cancelled' : null,
            default => null,
        };
        if ($next === null) {
            throw new DomainException('Ta operacja jest niedostępna dla obecnego statusu kampanii.');
        }

        if ($next === 'approved' && isset($campaign['weekday_mask'])) {
            offerCampaignApprove($campaign, $admin);
        } elseif ($next === 'approved') {
            $matched = campaignAudienceCounts($campaign['audience'])['matched'];
            [$sql, $params] = campaignSelection($campaign['audience'], true);
            $count = query(
                "INSERT INTO campaign_deliveries (campaign_id, prospect_id, consent_id, recipient_name, recipient_email)
                 SELECT ?, p.id, c.id, p.name, p.email $sql",
                [$id, ...$params]
            )->rowCount();
            if (!$count) {
                throw new DomainException('W wybranej grupie nie ma odbiorców z aktywną zgodą poza listą wykluczeń.');
            }
            query('UPDATE email_campaigns SET audience_count = ?, approved_by = ?, approved_at = UTC_TIMESTAMP() WHERE id = ?', [$matched, $admin, $id]);
        }
        if ($next === 'cancelled') {
            $table = campaignDeliveryTable($campaign);
            query("UPDATE $table SET status = 'cancelled' WHERE campaign_id = ? AND status IN ('pending', 'selected')", [$id]);
        }
        query(
            'UPDATE email_campaigns SET status = ?, pause_reason = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [$next, $next === 'paused' ? 'Kampania wstrzymana ręcznie.' : null, $id]
        );
        audit($admin, "Kampania #$id ($next)");
    });
}
