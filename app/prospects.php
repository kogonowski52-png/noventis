<?php

declare(strict_types=1);

const PROSPECT_CATEGORIES = [
    'gmina' => 'Urząd gminy',
    'miasto' => 'Urząd miasta',
    'starostwo' => 'Starostwo powiatowe',
    'szkola' => 'Szkoła',
    'przedszkole' => 'Przedszkole',
    'osp' => 'OSP',
    'psp' => 'PSP',
    'mops' => 'MOPS',
    'gops' => 'GOPS',
    'spoldzielnia' => 'Spółdzielnia mieszkaniowa',
    'wspolnota' => 'Wspólnota mieszkaniowa',
    'komunalny' => 'Zakład komunalny',
    'firma' => 'Przedsiębiorstwo',
];

const PROSPECT_CSV_FIELDS = ['nazwa', 'kategoria', 'miejscowosc', 'odleglosc_km', 'email', 'zrodlo_email'];

function correspondenceReady(): bool
{
    static $ready;
    return $ready ??= (bool) query(
        "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'schema_migrations'"
    )->fetchColumn() && (bool) query(
        "SELECT 1 FROM schema_migrations WHERE version = '005_correspondence.sql'"
    )->fetchColumn();
}

function mailQueueLock(int $timeout): bool
{
    return (int) query("SELECT GET_LOCK(CONCAT('noventis-mail:', DATABASE()), ?)", [$timeout])->fetchColumn() === 1;
}

function mailQueueUnlock(): void
{
    query("SELECT RELEASE_LOCK(CONCAT('noventis-mail:', DATABASE()))");
}

function correspondenceChange(callable $change): mixed
{
    if (!mailQueueLock(3)) {
        throw new DomainException('Kolejka pocztowa pracuje. Ponów zmianę po zakończeniu bieżącej próby.');
    }
    try {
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
    } finally {
        mailQueueUnlock();
    }
}

function correspondenceText(string $value, string $label, int $max, bool $multiline = false): string
{
    $value = trim($value);
    $controls = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if ($value === '' || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max || preg_match($controls, $value)) {
        throw new DomainException("Uzupełnij pole „$label” (do $max znaków).");
    }
    return $multiline ? str_replace(["\r\n", "\r"], "\n", $value) : $value;
}

function correspondenceEmail(string $email): string
{
    $email = strtolower(trim($email));
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[^\x21-\x7E]/', $email)) {
        throw new DomainException('Podaj poprawny adres e-mail.');
    }
    return $email;
}

function correspondenceDate(string $value): string
{
    $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw'));
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $today->getTimezone());
    if (!$date || $date->format('Y-m-d') !== $value || $date > $today || $value < '1900-01-01') {
        throw new DomainException('Podaj poprawną datę dzisiejszą lub wcześniejszą.');
    }
    return $value;
}

function prospectFields(array $data): array
{
    [$name, $category, $locality, $distance, $email, $source] = array_map('trim', $data);
    if (!isset(PROSPECT_CATEGORIES[$category])) {
        throw new DomainException('Wybierz kategorię odbiorcy.');
    }
    if ($distance !== '' && !preg_match('/^(?:0|[1-9][0-9]{0,3})$/D', $distance)) {
        throw new DomainException('Wpisz odległość od Łomży w pełnych kilometrach.');
    }
    return [
        correspondenceText($name, 'Nazwa', 180), $category, correspondenceText($locality, 'Miejscowość', 120),
        $distance === '' ? null : (int) $distance, correspondenceEmail($email),
        correspondenceText($source, 'Źródło adresu e-mail', 500),
    ];
}

function prospectById(int $id): array
{
    $row = query(
        'SELECT p.*, c.id AS consent_id, c.decision AS consent, c.effective_on AS consent_on
         FROM prospects p LEFT JOIN prospect_consents c ON c.id =
          (SELECT MAX(last_consent.id) FROM prospect_consents last_consent WHERE last_consent.prospect_id = p.id)
         WHERE p.id = ?', [$id]
    )->fetch();
    if (!$row) {
        throw new DomainException('Odbiorca jest niedostępny.');
    }
    return $row;
}

function saveProspect(int $id, array $fields): int
{
    [$name, $category, $locality, $distance, $email, $source] = prospectFields($fields);
    if ($id) {
        $current = prospectById($id);
        if ($current['email'] !== $email) {
            throw new DomainException('Zapisz nowy adres jako odrębnego odbiorcę, aby zachować historię i zgody poprzedniego adresu.');
        }
        query(
            'UPDATE prospects SET name = ?, category = ?, locality = ?, distance_km = ?, email_source = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?',
            [$name, $category, $locality, $distance, $source, $id]
        );
        return $id;
    }
    if (!insertProspect([$name, $category, $locality, $distance, $email, $source])) {
        throw new DomainException('Odbiorca o tym adresie e-mail jest już w bazie.');
    }
    return (int) db()->lastInsertId();
}

function insertProspect(array $values): bool
{
    try {
        query(
            'INSERT INTO prospects (name, category, locality, distance_km, email, email_source, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())', $values
        );
        return true;
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            return false;
        }
        throw $error;
    }
}

function importProspects(string $path): array
{
    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new DomainException('Nie można odczytać pliku CSV.');
    }
    $rows = [];
    try {
        $headerLine = fgets($file);
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine === false ? '' : $headerLine);
        $separator = str_contains($headerLine, ';') ? ';' : ',';
        if (array_map('trim', str_getcsv(trim($headerLine), $separator, '"', '')) !== PROSPECT_CSV_FIELDS) {
            throw new DomainException('Nagłówek CSV musi zawierać kolumny w kolejności z pliku eksportu.');
        }
        $line = 1;
        while (($row = fgetcsv($file, null, $separator, '"', '')) !== false) {
            $line++;
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count(PROSPECT_CSV_FIELDS) || count($rows) >= 500) {
                throw new DomainException("Rekord $line ma błędną liczbę kolumn lub plik zawiera więcej niż 500 odbiorców.");
            }
            $row = array_map(static function (string $cell): string {
                return str_starts_with($cell, "'") && spreadsheetCell(substr($cell, 1)) === $cell ? substr($cell, 1) : $cell;
            }, $row);
            try {
                $rows[] = prospectFields($row);
            } catch (DomainException $error) {
                throw new DomainException("Rekord $line. " . $error->getMessage(), previous: $error);
            }
        }
    } finally {
        fclose($file);
    }

    $added = 0;
    db()->beginTransaction();
    try {
        foreach ($rows as $row) {
            $added += (int) insertProspect($row);
        }
        db()->commit();
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
    return [$added, count($rows) - $added];
}

function prospectSelection(string $search, string $category, string $region, string $state): array
{
    $clauses = [];
    $parameters = [];
    if ($search !== '') {
        $term = '%' . strtr(mb_substr($search, 0, 120), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $clauses[] = "(p.name LIKE ? ESCAPE '!' OR CONVERT(p.email USING utf8mb4) LIKE ? ESCAPE '!' OR p.locality LIKE ? ESCAPE '!')";
        $parameters = [$term, $term, $term];
    }
    if (isset(PROSPECT_CATEGORIES[$category])) {
        $clauses[] = 'p.category = ?';
        $parameters[] = $category;
    }
    if ($region === 'near') {
        $clauses[] = "(p.distance_km <= 100 OR (p.distance_km IS NULL AND p.locality = 'Łomża'))";
    }
    $stateFilter = match ($state) {
        'excluded' => 'p.excluded_at IS NOT NULL',
        'allowed' => "p.excluded_at IS NULL AND c.decision = 'granted'",
        'none' => "p.excluded_at IS NULL AND (c.decision IS NULL OR c.decision = 'revoked')",
        default => '',
    };
    if ($stateFilter !== '') {
        $clauses[] = $stateFilter;
    }
    $sql = ' FROM prospects p LEFT JOIN prospect_consents c ON c.id =
        (SELECT MAX(last_consent.id) FROM prospect_consents last_consent WHERE last_consent.prospect_id = p.id)';
    return [$sql . ($clauses ? ' WHERE ' . implode(' AND ', $clauses) : ''), $parameters];
}

function changeProspectConsent(int $id, string $decision, string $date, string $evidence, int $admin): void
{
    if (!in_array($decision, ['granted', 'revoked'], true)) {
        throw new DomainException('Wybierz decyzję dotyczącą zgody.');
    }
    $date = correspondenceDate($date);
    $evidence = correspondenceText($evidence, 'Źródło i zakres decyzji', 500);
    correspondenceChange(static function () use ($id, $decision, $date, $evidence, $admin): void {
        $recipient = prospectById($id);
        if ($recipient['consent_on'] !== null && $date < $recipient['consent_on']) {
            throw new DomainException('Data decyzji jest wcześniejsza niż data ostatniej decyzji w rejestrze.');
        }
        query(
            'INSERT INTO prospect_consents (prospect_id, decision, effective_on, evidence, admin_id, recorded_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$id, $decision, $date, $evidence, $admin]
        );
        if ($decision === 'revoked') {
            query(
                "UPDATE correspondence_messages SET status = 'blocked', last_error = 'Zgoda została wycofana', revision = revision + 1
                 WHERE prospect_id = ? AND request_id IS NULL AND status IN ('queued', 'paused')", [$id]
            );
        }
    });
}

function prospectActivity(int $id, ?int $message, string $kind, string $body, int $admin): void
{
    query(
        'INSERT INTO prospect_activity (prospect_id, message_id, kind, body, admin_id, created_at)
         VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$id, $message, $kind, $body, $admin]
    );
}

function changeProspectExclusion(int $id, bool $exclude, string $reason, int $admin): void
{
    $reason = correspondenceText($reason, 'Powód', 500);
    correspondenceChange(static function () use ($id, $exclude, $reason, $admin): void {
        $prospect = prospectById($id);
        if (($prospect['excluded_at'] !== null) === $exclude) {
            throw new DomainException('Status wykluczenia już jest aktualny.');
        }
        query('UPDATE prospects SET excluded_at = IF(? = 1, UTC_TIMESTAMP(), NULL), updated_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $exclude, $id]);
        if ($exclude) {
            query(
                "UPDATE correspondence_messages SET status = 'blocked', last_error = 'Adres wykluczony z wysyłki', revision = revision + 1
                 WHERE prospect_id = ? AND status IN ('queued', 'paused')", [$id]
            );
        }
        prospectActivity($id, null, $exclude ? 'excluded' : 'included', $reason, $admin);
    });
}

function prospectRequest(int $id, int $prospect): array
{
    $request = query('SELECT * FROM prospect_requests WHERE id = ? AND prospect_id = ?', [$id, $prospect])->fetch();
    if (!$request) {
        throw new DomainException('Zapytanie lub zaproszenie jest niedostępne.');
    }
    return $request;
}

function recordProspectRequest(int $id, int $lead, string $date, string $reference, string $scope, int $admin): int
{
    $prospect = prospectById($id);
    $scope = correspondenceText($scope, 'Zakres odpowiedzi wynikający z zapytania', 1000, true);
    if ($lead) {
        $entry = query('SELECT data, DATE(created_at) AS received_on FROM leads WHERE id = ?', [$lead])->fetch();
        $data = $entry ? json_decode($entry['data'], true, flags: JSON_THROW_ON_ERROR) : [];
        if (strtolower(trim((string) ($data['email'] ?? ''))) !== $prospect['email']
            || !in_array($data['type'] ?? 'quote', ['quote', 'procurement'], true)) {
            throw new DomainException('Wskaż zapytanie ofertowe z rejestru należące do tego adresu.');
        }
        if (query('SELECT 1 FROM prospect_requests WHERE lead_id = ?', [$lead])->fetchColumn()) {
            throw new DomainException('To zapytanie jest już powiązane z korespondencją.');
        }
        $date = $entry['received_on'];
        $reference = 'Zapytanie z formularza #' . $lead;
    } else {
        $date = correspondenceDate($date);
        $reference = correspondenceText($reference, 'Dowód lub sygnatura otrzymanego zapytania', 500);
    }
    try {
        query(
            'INSERT INTO prospect_requests (prospect_id, lead_id, received_on, reference, scope, admin_id, recorded_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$id, $lead ?: null, $date, $reference, $scope, $admin]
        );
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('To zapytanie jest już powiązane z korespondencją.', previous: $error);
        }
        throw $error;
    }
    return (int) db()->lastInsertId();
}

function closeProspectRequest(int $id, int $prospect): void
{
    correspondenceChange(static function () use ($id, $prospect): void {
        prospectRequest($id, $prospect);
        query('UPDATE prospect_requests SET closed_at = UTC_TIMESTAMP() WHERE id = ? AND closed_at IS NULL', [$id]);
        query(
            "UPDATE correspondence_messages SET status = 'blocked', last_error = 'Kontekst zapytania zamknięty', revision = revision + 1
             WHERE request_id = ? AND status IN ('queued', 'paused')", [$id]
        );
    });
}
