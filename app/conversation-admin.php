<?php

declare(strict_types=1);

require_once __DIR__ . '/conversation-csv.php';

const CONVERSATIONS_ROUTE = '/admin/korespondencja/rozmowy';

function conversationAdmin(string $path, string $method, int $admin): void
{
    $view = 'conversations';
    $heading = 'Rejestr rozmów';
    $id = preg_match('~^' . CONVERSATIONS_ROUTE . '/([1-9][0-9]{0,17})$~D', $path, $match) ? (int) $match[1] : 0;
    $screen = match ($path) {
        CONVERSATIONS_ROUTE => 'list',
        CONVERSATIONS_ROUTE . '/import' => 'import',
        CONVERSATIONS_ROUTE . '/eksport.csv' => 'export',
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
            $filters = [];
            foreach (['szukaj', 'status', 'weryfikacja', 'od', 'do'] as $filter) {
                $filters[$filter] = mb_substr(correspondenceGet($filter), 0, 160);
            }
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
        } elseif ($screen === 'import') {
            $heading = 'Import deklarowanych rozmów';
            $report = $_SESSION['conversation_import'] ?? null;
            unset($_SESSION['conversation_import']);
        } elseif ($screen === 'missing') {
            http_response_code(404);
        }
        require ROOT . '/views/admin.php';
    } catch (DomainException $error) {
        if ($screen === 'detail' && $method === 'GET') {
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
