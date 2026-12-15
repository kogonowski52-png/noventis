<?php

declare(strict_types=1);

require_once ROOT . '/app/campaigns.php';
require_once ROOT . '/app/campaign-consents.php';
require_once ROOT . '/app/correspondence-admin.php';
require_once ROOT . '/app/conversation-admin.php';

function campaignAdmin(string $path, string $method, int $adminId): void
{
    $view = 'campaigns';
    $heading = 'Kampanie e-mailowe';
    $base = '/admin/kampanie';
    $id = preg_match('~^/admin/kampanie/([1-9][0-9]{0,17})$~D', $path, $match) ? (int) $match[1] : 0;
    $screen = match ($path) {
        $base => 'list',
        "$base/nowa" => 'new',
        "$base/jednorazowe" => 'offer-new',
        "$base/zgody" => 'consents',
        "$base/kolejka" => 'queue',
        default => $id ? 'detail' : 'missing',
    };
    if (!campaignsReady()) {
        if ($method === 'POST') {
            adminMessage('Zastosuj migrację kampanii w aktualizacji bazy danych.', '/admin/aktualizacja', true);
        }
        $screen = 'migration';
        require ROOT . '/views/admin.php';
        return;
    }
    $fallback = $id || $screen !== 'missing' ? $path : $base;
    try {
        $campaign = $id ? campaignById($id) : null;
        if ($screen === 'offer-new') {
            if (!offerCampaignsReady()) {
                adminMessage('Zastosuj migrację kampanii jednorazowych ofert.', '/admin/aktualizacja', true);
            }
            $token = $method === 'POST' ? post('selection_token') : correspondenceGet('wybor');
            if ($token === '') {
                adminMessage('Zaznacz wpisy w rejestrze rozmów i wybierz nową kampanię jednorazowych ofert.', CONVERSATIONS_ROUTE);
            }
            $selection = conversationBatch($token, 'campaign')['ids'];
            $candidates = offerCampaignCandidates($selection);
            $fallback .= '?' . http_build_query(['wybor' => $token]);
        }
        if ($method === 'POST') {
            campaignAdminAction($screen, $id, $path, $adminId, $campaign, $selection ?? null);
        }
        if ($screen === 'detail') {
            $heading = $campaign['name'];
        } elseif ($screen === 'consents') {
            $heading = 'Import udokumentowanych zgód';
        } elseif ($screen === 'queue') {
            $heading = 'Przetwarzanie kolejki pocztowej';
        } elseif ($screen === 'new') {
            $heading = 'Nowa kampania';
        } elseif ($screen === 'offer-new') {
            $heading = 'Nowa kampania jednorazowych ofert';
        } elseif ($screen === 'missing') {
            http_response_code(404);
        }
        require ROOT . '/views/admin.php';
    } catch (DomainException $error) {
        if ($id && $method !== 'POST') {
            adminMessage($error->getMessage(), $base, true);
        }
        if ($method === 'POST' && post('action') === 'save') {
            $input = array_map('post', ['name', 'subject', 'html', 'locality', 'distance', 'starts_at', 'window_start', 'window_end', 'interval_minutes']);
            $_SESSION['unsaved_campaign'] = [
                'path' => $path,
                'fields' => array_combine(
                    ['name', 'subject', 'html', 'locality', 'distance', 'starts_at', 'window_start', 'window_end', 'interval_minutes'],
                    array_map(static fn(string $field): string => mb_substr($field, 0, 12000), $input)
                ),
                'categories' => array_intersect(array_keys(PROSPECT_CATEGORIES), array_filter((array) ($_POST['categories'] ?? []), 'is_string')),
                'logo' => post('logo') === 'yes',
                'offer_scope' => mb_substr(post('offer_scope'), 0, 1000),
                'weekdays' => array_filter((array) ($_POST['weekdays'] ?? []), 'is_string'),
            ];
        }
        adminMessage($error->getMessage(), $fallback, true);
    }
}

function campaignAdminAction(string $screen, int $id, string $path, int $admin, ?array $campaign = null, ?array $selection = null): never
{
    $action = post('action');
    $revision = correspondenceId(post('revision'));
    if ($action === 'save' && in_array($screen, ['new', 'offer-new', 'detail'], true)) {
        $categories = $_POST['categories'] ?? [];
        if (!is_array($categories) || count($categories) > count(PROSPECT_CATEGORIES)) {
            throw new DomainException('Wybierz prawidłowe kategorie.');
        }
        $offer = null;
        if ($screen === 'offer-new' || isset($campaign['weekday_mask'])) {
            $days = $_POST['weekdays'] ?? [];
            if (!is_array($days) || count($days) > 7) {
                throw new DomainException('Wybierz prawidłowe dni wysyłki.');
            }
            [$weekdays, $scope] = offerCampaignSchedule($days, $campaign['offer_scope'] ?? post('offer_scope'));
            if ($screen === 'offer-new') {
                $hasScope = false;
                foreach (offerCampaignCandidates($selection ?? []) as $row) {
                    if ($row['review_state'] === 'once' && $row['verified_scope'] === $scope && offerCandidateProblem($row) === null
                        && (int) $row['revision'] === (int) $selection[$row['id']]) {
                        $hasScope = true;
                        break;
                    }
                }
                if (!$hasScope) {
                    throw new DomainException('Wybierz zakres, do którego zakwalifikowano co najmniej jednego odbiorcę.');
                }
            }
            $offer = ['weekdays' => $weekdays, 'scope' => $scope, 'selection' => $selection ?? []];
            $categories = [];
        }
        $saved = saveCampaign(
            $id, $revision,
            array_map('post', ['name', 'subject', 'html', 'locality', 'distance', 'starts_at', 'window_start', 'window_end', 'interval_minutes']),
            $categories, post('logo') === 'yes', $admin, $offer
        );
        if ($screen === 'offer-new') {
            unset($_SESSION['conversation_batches'][post('selection_token')]);
        }
        unset($_SESSION['unsaved_campaign']);
        adminMessage('Zapisano szkic kampanii i podgląd.', '/admin/kampanie/' . $saved);
    }
    if ($screen === 'detail') {
        if ($action === 'test') {
            require_once ROOT . '/app/campaign-mail.php';
            $status = testCampaignEmail($id, $revision, post('nonce'), $admin);
            adminMessage(
                $status === 'accepted' ? 'SMTP przyjął wiadomość testową.' : 'Sprawdź wynik próby w historii testów.',
                $path, $status !== 'accepted'
            );
        }
        if ($action === 'approve' && post('reviewed') !== 'yes') {
            throw new DomainException('Potwierdź sprawdzenie podglądu kampanii i filtrów odbiorców.');
        }
        if ($action === 'approve' && isset($campaign['weekday_mask']) && post('scope_checked') !== 'yes') {
            throw new DomainException('Potwierdź zgodność treści oferty z udokumentowanym wspólnym zakresem.');
        }
        if ($action === 'cancel' && post('cancel_checked') !== 'yes') {
            throw new DomainException('Potwierdź anulowanie kampanii.');
        }
        changeCampaign($id, $revision, $action, $admin);
        adminMessage('Zapisano stan kampanii.', $path);
    }
    if ($screen === 'consents' && $action === 'import') {
        if (post('verified') !== 'yes') {
            throw new DomainException('Potwierdź, że każdy wiersz ma udokumentowaną zgodę na e-mail handlowy od NOVENTIS.');
        }
        $file = $_FILES['csv'] ?? [];
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) > 1048576) {
            throw new DomainException('Wybierz plik CSV do 1 MB.');
        }
        [$added, $skipped] = importCampaignConsents($file['tmp_name'], $admin);
        adminMessage("Zapisano zgody: $added. Pominięto wpisy: $skipped.", $path);
    }
    if ($screen === 'queue') {
        require_once ROOT . '/app/mail-scheduler.php';
        if (in_array($action, ['rotate-token', 'disable-token'], true)) {
            changeMailScheduler($action === 'rotate-token', $admin);
            adminMessage('Zapisano ustawienia harmonogramu.', $path);
        }
        if ($action === 'tick-json') {
            session_write_close();
            header('Content-Type: application/json; charset=utf-8');
            exit(json(mailQueueResponse()));
        }
        if ($action === 'tick') {
            $result = mailQueueResponse();
            $message = $result['attempts'] ? 'Wykonano jeden krok kolejki.' : 'Brak wiadomości gotowych do wysłania w tym kroku.';
            if ($result['error']) {
                $message .= ' Wystąpił błąd poczty. Sprawdź historię kampanii lub ustawienia SMTP.';
            }
            adminMessage($message, $path, $result['error']);
        }
    }
    http_response_code(405);
    exit('Metoda niedozwolona.');
}
