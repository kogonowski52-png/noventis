<?php

declare(strict_types=1);

require_once __DIR__ . '/conversation-csv.php';
require_once __DIR__ . '/conversation-campaigns.php';

const CONVERSATIONS_ROUTE = '/admin/korespondencja/rozmowy';

function conversationFilters(): array
{
    $filters = [];
    foreach (['szukaj', 'status', 'weryfikacja', 'od', 'do'] as $filter) {
        $filters[$filter] = mb_substr(correspondenceGet($filter), 0, 160);
    }
    $values = array_filter((array) ($_GET['kategoria'] ?? []), 'is_string');
    $filters['kategoria'] = array_values(array_intersect(array_keys(PROSPECT_CATEGORIES), $values));
    return $filters;
}

function conversationSelectedIds(): array
{
    [$sql, $params] = conversationSelection(conversationFilters());
    $order = ' ORDER BY c.conversation_on DESC, c.id DESC';
    $mode = post('selection_mode');
    if ($mode === 'marked') {
        $submitted = $_POST['conversation'] ?? [];
        if (!is_array($submitted) || count($submitted) > 50) {
            throw new DomainException('Zaznacz wpisy z bieżącej strony.');
        }
        $ids = array_values(array_filter(array_map(
            static fn($value): int => is_string($value) ? correspondenceId($value) : 0, $submitted
        )));
        if (!$ids) {
            throw new DomainException('Zaznacz co najmniej jeden wpis.');
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql .= (str_contains($sql, ' WHERE ') ? ' AND ' : ' WHERE ') . "c.id IN ($placeholders)";
        $params = [...$params, ...$ids];
        $limit = ' LIMIT 50';
    } elseif ($mode === 'page') {
        $offset = (max(1, min(100000, (int) correspondenceGet('strona'))) - 1) * 50;
        $limit = " LIMIT 50 OFFSET $offset";
    } elseif ($mode === 'filtered') {
        $limit = ' LIMIT ' . (CONVERSATION_SELECTION_LIMIT + 1);
    } else {
        throw new DomainException('Wybierz zakres zaznaczenia.');
    }
    $result = query('SELECT c.id, c.revision' . $sql . $order . $limit, $params)->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!$result || count($result) > CONVERSATION_SELECTION_LIMIT) {
        throw new DomainException('Wybierz od 1 do ' . CONVERSATION_SELECTION_LIMIT . ' wpisów. Zawęź filtry, jeśli wynik jest większy.');
    }
    return $result;
}

function conversationBatch(string $token, string $kind): array
{
    $batch = preg_match('/^[a-f0-9]{32}$/D', $token) ? ($_SESSION['conversation_batches'][$token] ?? null) : null;
    if (!$batch || $batch['kind'] !== $kind || $batch['until'] < time()) {
        throw new DomainException('Wybór wygasł. Zaznacz ponownie wpisy w rejestrze rozmów.');
    }
    return $batch;
}

function conversationAdmin(string $path, string $method, int $admin): void
{
    $view = 'conversations';
    $heading = 'Rejestr rozmów';
    $id = preg_match('~^' . CONVERSATIONS_ROUTE . '/([1-9][0-9]{0,17})$~D', $path, $match) ? (int) $match[1] : 0;
    $screen = match ($path) {
        CONVERSATIONS_ROUTE => 'list',
        CONVERSATIONS_ROUTE . '/import' => 'import',
        CONVERSATIONS_ROUTE . '/eksport.csv' => 'export',
        CONVERSATIONS_ROUTE . '/zbiorczo' => 'batch',
        default => $id ? 'detail' : 'missing',
    };
    if (!conversationsReady()) {
        if ($method === 'POST') {
            adminMessage('Zastosuj migrację rejestru rozmów w aktualizacji bazy danych.', '/admin/aktualizacja', true);
        }
        $screen = 'migration';
        require ROOT . '/views/admin.php';
        return;
    }
    $fallback = in_array($screen, ['detail', 'import'], true) ? $path : CONVERSATIONS_ROUTE;
    try {
        if ($screen === 'detail') {
            $conversation = conversationById($id);
            $heading = 'Rozmowa #' . $id;
        }
        if ($method === 'POST') {
            conversationAdminAction($screen, $id, $path, $admin);
        }
        if ($screen === 'list' || $screen === 'export') {
            $filters = conversationFilters();
            if ($screen === 'export') {
                exportConversations($filters, $admin);
                return;
            }
            [$selection, $params] = conversationSelection($filters);
            $page = max(1, min(100000, (int) correspondenceGet('strona')));
            $offset = ($page - 1) * 50;
            $items = query(
                'SELECT c.id, p.name, p.email, c.conversation_on, c.declared_status, c.review_state' . $selection
                . " ORDER BY c.conversation_on DESC, c.id DESC LIMIT 51 OFFSET $offset", $params
            )->fetchAll();
        } elseif ($screen === 'batch') {
            if (!offerCampaignsReady()) {
                adminMessage('Zastosuj migrację zbiorczej obsługi rozmów.', '/admin/aktualizacja', true);
            }
            $token = correspondenceGet('wybor');
            $batch = conversationBatch($token, 'verify');
            $rows = offerCampaignCandidates($batch['ids']);
            $heading = 'Zbiorcza weryfikacja rozmów';
        } elseif ($screen === 'import') {
            $heading = 'Import deklarowanych rozmów';
            $report = $_SESSION['conversation_import'] ?? null;
            unset($_SESSION['conversation_import']);
        } elseif ($screen === 'missing') {
            http_response_code(404);
        }
        require ROOT . '/views/admin.php';
    } catch (DomainException $error) {
        if ($screen === 'list' && $method === 'POST') {
            $fallback .= '?' . http_build_query(conversationFilters() + ['strona' => (int) correspondenceGet('strona')]);
        } elseif ($screen === 'batch' && $method === 'POST') {
            $fallback = $path . '?' . http_build_query(['wybor' => post('selection_token')]);
        } elseif ($screen === 'detail' && $method === 'GET') {
            $fallback = CONVERSATIONS_ROUTE;
        } elseif ($screen === 'detail' && post('action') === 'save') {
            $_SESSION['conversation_unsaved'] = [
                'id' => $id,
                'revision' => correspondenceId(post('revision')),
                'fields' => array_map(static fn(string $key): string => mb_substr(post($key), 0, 4000), array_keys(CONVERSATION_FIELDS)),
            ];
        }
        adminMessage($error->getMessage(), $fallback, true);
    }
}

function conversationAdminAction(string $screen, int $id, string $path, int $admin): never
{
    $action = post('action');
    if ($screen === 'list' && in_array($action, ['select-verify', 'select-campaign'], true)) {
        if (!offerCampaignsReady()) {
            adminMessage('Zastosuj migrację zbiorczej obsługi rozmów.', '/admin/aktualizacja', true);
        }
        $token = bin2hex(random_bytes(16));
        $kind = $action === 'select-verify' ? 'verify' : 'campaign';
        $selection = ['ids' => conversationSelectedIds(), 'kind' => $kind, 'until' => time() + 1800];
        $batches = $_SESSION['conversation_batches'] ?? [];
        $_SESSION['conversation_batches'] = array_slice($batches, -5, null, true) + [$token => $selection];
        $next = $kind === 'verify' ? CONVERSATIONS_ROUTE . '/zbiorczo' : '/admin/kampanie/jednorazowe';
        redirect($next . '?' . http_build_query(['wybor' => $token]));
    }
    if ($screen === 'batch' && $action === 'verify-selection') {
        if (!offerCampaignsReady()) {
            adminMessage('Zastosuj migrację zbiorczej obsługi rozmów.', '/admin/aktualizacja', true);
        }
        $token = post('selection_token');
        $batch = conversationBatch($token, 'verify');
        if (post('verified') !== 'yes') {
            throw new DomainException('Potwierdź sprawdzenie dokumentacji dla wszystkich uprawnionych adresów w wyborze.');
        }
        [$added, $skipped] = verifyOfferSelection($batch['ids'], post('verified_scope'), post('evidence'), $admin);
        unset($_SESSION['conversation_batches'][$token]);
        adminMessage("Zweryfikowano jednorazowe oferty: $added. Pominięto wpisy: $skipped.", CONVERSATIONS_ROUTE . '?weryfikacja=once');
    }
    if ($screen === 'import' && $action === 'import') {
        $file = $_FILES['csv'] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) > CONVERSATION_CSV_MAX_BYTES) {
            throw new DomainException('Wybierz plik CSV do 2 MB. Obowiązuje też limit przesyłania ustawiony w PHP.');
        }
        $_SESSION['conversation_import'] = importConversationCsv($file['tmp_name'], $admin);
        redirect($path);
    }
    if ($screen === 'detail') {
        $revision = correspondenceId(post('revision'));
        if ($action === 'save') {
            saveConversation($id, $revision, array_map('post', array_keys(CONVERSATION_FIELDS)), $admin);
            unset($_SESSION['conversation_unsaved']);
            adminMessage('Zapisano pola rozmowy.', $path);
        }
        if ($action === 'verify') {
            $decision = post('decision');
            if ($decision !== 'rejected' && post('verified') !== 'yes') {
                throw new DomainException('Potwierdź zgodność rodzaju kontaktu z dokumentacją rozmowy.');
            }
            if ($decision === 'marketing' && post('full_marketing') !== 'yes') {
                throw new DomainException('Kampanie wymagają udokumentowanej zgody na przyszłe kampanie e-mail NOVENTIS w pełnym zakresie ofert.');
            }
            verifyConversation($id, $revision, $decision, post('verified_scope'), post('evidence'), $admin);
            adminMessage('Zapisano wynik weryfikacji.', $path);
        }
        if ($action === 'reset') {
            if (post('confirmed') !== 'yes') {
                throw new DomainException('Potwierdź cofnięcie weryfikacji.');
            }
            resetConversation($id, $revision, $admin);
            adminMessage('Cofnięto weryfikację wpisu.', $path);
        }
    }
    http_response_code(405);
    exit('Metoda niedozwolona.');
}
