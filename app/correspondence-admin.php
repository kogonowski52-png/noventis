<?php

declare(strict_types=1);

require_once ROOT . '/app/correspondence.php';

function correspondenceGet(string $name): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
}

function correspondenceId(string $value): int
{
    return preg_match('/^[1-9][0-9]{0,17}$/D', $value) ? (int) $value : 0;
}

function correspondenceRecipientIds(array $values): array
{
    $ids = [];
    foreach ($values as $value) {
        $id = is_string($value) ? correspondenceId($value) : 0;
        if ($id === 0 || count($values) > 50) {
            throw new DomainException('Wybierz od 1 do 50 poprawnych odbiorców.');
        }
        $ids[$id] = $id;
    }
    if (!$ids) {
        throw new DomainException('Zaznacz co najmniej jednego odbiorcę.');
    }
    return array_values($ids);
}

function prospectFilters(): array
{
    return [
        'szukaj' => mb_substr(correspondenceGet('szukaj'), 0, 120),
        'kategoria' => correspondenceGet('kategoria'),
        'obszar' => correspondenceGet('obszar'),
        'zgoda' => correspondenceGet('zgoda'),
    ];
}

function exportProspects(): void
{
    [$selection, $parameters] = prospectSelection(...array_values(prospectFilters()));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="noventis-odbiorcy.csv"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, PROSPECT_CSV_FIELDS, ';', '"', '');
    foreach (query(
        'SELECT p.name, p.category, p.locality, p.distance_km, p.email, p.email_source' . $selection . ' ORDER BY p.id', $parameters
    ) as $row) {
        fputcsv($out, array_map(static fn($field): string => spreadsheetCell((string) $field), array_values($row)), ';', '"', '');
    }
    fclose($out);
}

function prospectFromLead(int $lead): array
{
    $entry = query('SELECT data FROM leads WHERE id = ?', [$lead])->fetchColumn();
    $data = $entry === false ? [] : json_decode($entry, true, flags: JSON_THROW_ON_ERROR);
    if (!in_array($data['type'] ?? 'quote', ['quote', 'procurement'], true)) {
        throw new DomainException('Wskaż zapytanie ofertowe w rejestrze.');
    }
    return [
        'name' => ($data['company'] ?? '') ?: ($data['name'] ?? ''),
        'locality' => $data['city'] ?? '',
        'email' => correspondenceEmail((string) ($data['email'] ?? '')),
        'email_source' => 'Zapytanie z formularza #' . $lead,
    ];
}

function correspondenceAdmin(string $path, string $method, int $adminId): void
{
    $prospectRoot = '/admin/odbiorcy';
    $mailRoot = '/admin/korespondencja';
    if (preg_match('~^/admin/korespondencja/rozmowy(?:/|$)~D', $path)) {
        require_once ROOT . '/app/conversation-admin.php';
        conversationAdmin($path, $method, $adminId);
        return;
    }
    $view = str_starts_with($path, $prospectRoot) ? 'prospects' : 'correspondence';
    $heading = $view === 'prospects' ? 'Baza potencjalnych klientów' : 'Korespondencja handlowa';
    if (!correspondenceReady()) {
        if ($method === 'POST') {
            adminMessage('Zastosuj migrację korespondencji w panelu aktualizacji bazy.', '/admin/aktualizacja', true);
        }
        $screen = 'migration';
        require ROOT . '/views/admin.php';
        return;
    }

    $fallback = $view === 'prospects' ? $prospectRoot : $mailRoot;
    try {
        $prospectId = preg_match('~^/admin/odbiorcy/([1-9][0-9]{0,17})$~D', $path, $matches) ? (int) $matches[1] : 0;
        $messageId = preg_match('~^/admin/korespondencja/([1-9][0-9]{0,17})$~D', $path, $matches) ? (int) $matches[1] : 0;
        $screens = [
            $prospectRoot => 'prospect-list', $prospectRoot . '/nowy' => 'new-prospect',
            $mailRoot => 'message-list', $mailRoot . '/szkice' => 'compose', $mailRoot . '/szablony' => 'templates',
        ];
        $screen = $screens[$path] ?? ($prospectId ? 'prospect' : ($messageId ? 'message' : 'missing'));
        if ($method === 'POST') {
            $fallback = in_array($screen, ['missing', 'compose'], true) ? $fallback : $path;
            if ($screen === 'compose' && post('action') === 'create-drafts') {
                $values = $_POST['recipient'] ?? [];
                $ids = correspondenceRecipientIds(is_array($values) ? $values : []);
                $fallback = $path . '?' . http_build_query([
                    'odbiorcy' => implode(',', $ids), 'zaproszenie' => correspondenceId(post('request_id')),
                    'rozmowa' => correspondenceId(post('conversation_id')),
                ]);
            }
            correspondenceAdminAction($screen, $path, $prospectId, $messageId, $adminId);
        }

        if ($path === $prospectRoot . '/eksport.csv') {
            audit($adminId, 'Eksport bazy potencjalnych klientów');
            exportProspects();
            return;
        }
        $leadId = correspondenceId(correspondenceGet('zapytanie'));
        $template = [];
        if ($screen === 'prospect') {
            $prospect = prospectById($prospectId);
            $heading = $prospect['name'];
        } elseif ($screen === 'new-prospect' && $leadId) {
            $prospect = prospectFromLead($leadId);
            $existing = query('SELECT id FROM prospects WHERE email = ?', [$prospect['email']])->fetchColumn();
            if ($existing) {
                redirect("$prospectRoot/$existing?zapytanie=$leadId");
            }
        } elseif ($screen === 'compose') {
            $selection = $_GET['odbiorcy'] ?? '';
            $ids = correspondenceRecipientIds(is_array($selection) ? $selection : explode(',', correspondenceGet('odbiorcy')));
            $recipients = array_map('prospectById', $ids);
            $requestId = correspondenceId(correspondenceGet('zaproszenie'));
            $conversationId = correspondenceId(correspondenceGet('rozmowa'));
            if ((($requestId || $conversationId) && count($ids) !== 1) || ($requestId && $conversationId)) {
                throw new DomainException('Wybierz jednego odbiorcę i jedną podstawę wysyłki.');
            }
            $request = $requestId ? prospectRequest($requestId, $ids[0]) : null;
            $offer = null;
            if ($conversationId) {
                if (!conversationsReady()) {
                    throw new DomainException('Zastosuj migrację rejestru rozmów.');
                }
                $offer = conversationById($conversationId);
                $problem = conversationOfferEligibility($offer, ['prospect_id' => $ids[0]]);
                if ($problem !== null) {
                    throw new DomainException($problem);
                }
            }
            $templateKey = correspondenceGet('szablon') ?: 'ogolny';
            $templates = $request || $offer ? [] : correspondenceTemplates();
            $template = $request ? [
                'subject' => 'Odpowiedź dla {{instytucja}}',
                'body' => "Dzień dobry,\n\nodpowiadamy na zapytanie dotyczące: {{uslugi}}.\n\n",
            ] : ($offer ? [
                'subject' => 'Oferta NOVENTIS dla {{instytucja}}',
                'body' => "Dzień dobry,\n\nw nawiązaniu do rozmowy przedstawiamy jednorazową ofertę dotyczącą: {{uslugi}}.",
            ] : ($templates[$templateKey] ?? $templates['ogolny']));
            $heading = $request ? 'Odpowiedź na zapytanie' : ($offer ? 'Przygotuj jednorazową ofertę' : 'Przygotuj wiadomości');
        } elseif ($screen === 'message') {
            $message = correspondenceMessage($messageId);
            $prospect = prospectById((int) $message['prospect_id']);
            $request = $message['request_id'] === null ? null : prospectRequest((int) $message['request_id'], (int) $prospect['id']);
            $offer = conversationOfferForMessage($messageId);
            $heading = 'Wiadomość #' . $messageId;
        } elseif ($screen === 'templates') {
            $templates = correspondenceTemplates();
            $templateKey = correspondenceGet('szablon');
            $template = $templates[$templateKey] ?? [];
            $heading = 'Szablony wiadomości';
        } elseif ($screen === 'missing') {
            http_response_code(404);
        }
        require ROOT . '/views/admin.php';
    } catch (DomainException $error) {
        if ($method === 'POST' && str_starts_with($fallback, '/admin/korespondencja/szkice?')) {
            $_SESSION['correspondence_draft_input'] = [
                'subject' => mb_substr(post('subject'), 0, 200), 'body' => mb_substr(post('body'), 0, 12000),
                'scope' => mb_substr(post('scope'), 0, 1000), 'schedule' => mb_substr(post('schedule'), 0, 16),
            ];
        }
        adminMessage($error->getMessage(), $fallback, true);
    }
}

function correspondenceAdminAction(string $screen, string $path, int $prospectId, int $messageId, int $admin): never
{
    $action = post('action');
    if ($action === 'save-prospect' && in_array($screen, ['new-prospect', 'prospect'], true)) {
        $lead = correspondenceId(post('source_lead'));
        $fields = array_map('post', PROSPECT_CSV_FIELDS);
        if ($lead && !$prospectId && prospectFromLead($lead)['email'] !== correspondenceEmail($fields[4])) {
            throw new DomainException('Adres musi być zgodny z adresem zgłoszenia.');
        }
        $id = saveProspect($prospectId, $fields);
        audit($admin, 'Zapisano odbiorcę #' . $id);
        adminMessage('Zapisano odbiorcę.', '/admin/odbiorcy/' . $id . ($lead ? "?zapytanie=$lead" : ''));
    }
    if ($screen === 'prospect-list' && $action === 'import') {
        $file = $_FILES['csv'] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) > 1048576) {
            throw new DomainException('Wybierz plik CSV do 1 MB.');
        }
        [$added, $duplicates] = importProspects($file['tmp_name']);
        audit($admin, "Import bazy odbiorców. Nowe: $added. Duplikaty: $duplicates.");
        adminMessage("Dodano: $added. Pominięto duplikaty: $duplicates.", $path);
    }
    if ($screen === 'prospect') {
        correspondenceProspectAction($prospectId, $path, $action, $admin);
    }
    if ($screen === 'compose' && $action === 'create-drafts') {
        $values = $_POST['recipient'] ?? [];
        $ids = correspondenceRecipientIds(is_array($values) ? $values : []);
        $batch = post('batch');
        createCorrespondenceDrafts(
            $ids, correspondenceId(post('request_id')), $batch, array_map('post', ['subject', 'body', 'scope', 'schedule']),
            $admin, correspondenceId(post('conversation_id'))
        );
        adminMessage('Zapisano indywidualne szkice. Otwórz każdą wiadomość do sprawdzenia i zatwierdzenia.', '/admin/korespondencja?zestaw=' . $batch);
    }
    if ($screen === 'message') {
        correspondenceMessageAction($messageId, $path, $action, $admin);
    }
    if ($screen === 'message-list') {
        changeCorrespondenceControl($action, $admin);
        adminMessage('Zapisano stan lub limity kolejki.', $path);
    }
    if ($screen === 'templates' && $action === 'save-template') {
        $name = correspondenceText(post('name'), 'Nazwa szablonu', 120);
        $subject = correspondenceText(post('subject'), 'Temat', 200);
        $body = correspondenceText(post('body'), 'Treść', 12000, true);
        $id = correspondenceId(post('template_id'));
        if ($id) {
            if (!query('SELECT 1 FROM correspondence_templates WHERE id = ?', [$id])->fetchColumn()) {
                throw new DomainException('Ten szablon jest niedostępny.');
            }
            query('UPDATE correspondence_templates SET name = ?, subject = ?, body = ?, admin_id = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
                [$name, $subject, $body, $admin, $id]);
        } else {
            query('INSERT INTO correspondence_templates (name, subject, body, admin_id, updated_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())',
                [$name, $subject, $body, $admin]);
            $id = (int) db()->lastInsertId();
        }
        adminMessage('Zapisano szablon.', $path . '?szablon=wlasny-' . $id);
    }
    http_response_code(405);
    exit('Metoda niedozwolona.');
}

function correspondenceProspectAction(int $id, string $path, string $action, int $admin): void
{
    if ($action === 'consent') {
        if (post('decision') === 'granted' && post('verified') !== 'yes') {
            throw new DomainException('Potwierdź udokumentowaną zgodę dotyczącą tego adresu.');
        }
        changeProspectConsent($id, post('decision'), post('effective_on'), post('evidence'), $admin);
        adminMessage('Zapisano decyzję o zgodzie.', $path);
    }
    if (in_array($action, ['exclude', 'include'], true)) {
        changeProspectExclusion($id, $action === 'exclude', post('reason'), $admin);
        adminMessage('Zmieniono status wykluczenia.', $path);
    }
    if ($action === 'request') {
        $lead = correspondenceId(post('source_lead'));
        if (!$lead && post('verified') !== 'yes') {
            throw new DomainException('Potwierdź otrzymanie zapytania lub zaproszenia i wskaż dokumentację.');
        }
        $request = recordProspectRequest($id, $lead, post('received_on'), post('reference'), post('scope'), $admin);
        adminMessage('Zapisano kontekst otrzymanego zapytania.', $path . '#zapytanie-' . $request);
    }
    if ($action === 'close-request') {
        closeProspectRequest(correspondenceId(post('request_id')), $id);
        adminMessage('Zamknięto kontekst zapytania.', $path);
    }
    if (in_array($action, ['note', 'reply'], true)) {
        prospectById($id);
        prospectActivity($id, null, $action, correspondenceText(post('body'), 'Notatka lub odpowiedź', 8000, true), $admin);
        adminMessage('Dodano wpis do historii kontaktu.', $path . '#historia');
    }
}

function correspondenceMessageAction(int $id, string $path, string $action, int $admin): void
{
    $revision = correspondenceId(post('revision'));
    if ($action === 'save-message') {
        editCorrespondenceDraft($id, $revision, post('subject'), post('body'), post('schedule'));
    } elseif ($action === 'approve') {
        if (post('reviewed') !== 'yes') {
            throw new DomainException('Potwierdź sprawdzenie odbiorcy, treści i podstawy wysyłki.');
        }
        approveCorrespondence($id, $revision, $admin);
    } elseif (in_array($action, ['note', 'reply'], true)) {
        $message = correspondenceMessage($id);
        prospectActivity((int) $message['prospect_id'], $id, $action, correspondenceText(post('evidence'), 'Notatka lub odpowiedź', 8000, true), $admin);
    } else {
        changeCorrespondenceState($id, $revision, $action, post('evidence'), $admin);
    }
    adminMessage('Zapisano zmianę wiadomości.', $path);
}

function changeCorrespondenceControl(string $action, int $admin): void
{
    correspondenceChange(static function () use ($action, $admin): void {
        switch ($action) {
            case 'limits':
                $hour = filter_var(post('hourly_limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
                $day = filter_var(post('daily_limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
                if ($hour === false || $day === false || $hour > $day) {
                    throw new DomainException('Podaj dodatnie limity. Limit dobowy musi być co najmniej tak wysoki jak godzinowy.');
                }
                query('UPDATE correspondence_control SET hourly_limit = ?, daily_limit = ? WHERE id = 1', [$hour, $day]);
                break;
            case 'pause-queue':
                pauseCorrespondenceQueue('Kolejka wstrzymana ręcznie.');
                break;
            case 'resume-queue':
                query("UPDATE correspondence_control SET paused = 0, pause_reason = '' WHERE id = 1");
                break;
            case 'cancel-queue':
                if (post('cancel_checked') !== 'yes') {
                    throw new DomainException('Potwierdź anulowanie kolejki.');
                }
                pauseCorrespondenceQueue('Kolejka anulowana ręcznie.');
                query(
                    "UPDATE correspondence_messages SET status = 'cancelled', revision = revision + 1 WHERE status IN ('queued', 'paused')"
                );
                break;
            default:
                throw new DomainException('Wybierz prawidłowe działanie kolejki.');
        }
        audit($admin, 'Zmieniono konfigurację kolejki (' . $action . ')');
    });
}
