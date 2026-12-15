<?php

declare(strict_types=1);

require_once __DIR__ . '/conversations.php';

function conversationCsvInput(string $cell): string
{
    if (str_starts_with($cell, "''")) {
        return substr($cell, 1);
    }
    return str_starts_with($cell, "'") && spreadsheetCell(substr($cell, 1)) === $cell ? substr($cell, 1) : $cell;
}

function readConversationCsv(string $path): array
{
    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new DomainException('Nie można odczytać pliku CSV.');
    }
    $rows = [];
    $invalid = [];
    try {
        $headerLine = fgets($file);
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine === false ? '' : $headerLine);
        if (array_map('trim', str_getcsv(trim($headerLine), ';', '"', '')) !== array_keys(CONVERSATION_FIELDS)) {
            throw new DomainException('Nagłówek CSV musi zawierać sześć wskazanych kolumn oddzielonych średnikami.');
        }
        $record = 1;
        $total = 0;
        while (($row = fgetcsv($file, null, ';', '"', '')) !== false) {
            $record++;
            if ($row === [null]) {
                continue;
            }
            if (++$total > CONVERSATION_CSV_MAX_ROWS) {
                throw new DomainException('Plik przekracza limit ' . CONVERSATION_CSV_MAX_ROWS . ' rekordów. Podziel go na części.');
            }
            try {
                if (count($row) !== count(CONVERSATION_FIELDS)) {
                    throw new DomainException('Rekord musi mieć sześć pól.');
                }
                $rows[$record] = conversationFields(array_map('conversationCsvInput', $row));
            } catch (DomainException $error) {
                $invalid[$record] = $error->getMessage();
            }
        }
        if (!feof($file)) {
            throw new DomainException('Odczyt CSV został przerwany. Prześlij ponownie cały plik.');
        }
    } finally {
        fclose($file);
    }
    if ($total === 0) {
        throw new DomainException('Plik CSV nie zawiera rekordów.');
    }
    return [$rows, $invalid, $total];
}

function importConversationCsv(string $path, int $admin): array
{
    [$rows, $issues, $total] = readConversationCsv($path);
    return correspondenceChange(static function () use ($rows, $issues, $total, $admin): array {
        $counts = ['added' => 0, 'duplicates' => 0, 'invalid' => count($issues), 'missing' => 0, 'total' => $total];
        $emails = array_unique(array_column($rows, 0));
        $recipients = [];
        foreach (array_chunk($emails, 250) as $group) {
            $placeholders = implode(', ', array_fill(0, count($group), '?'));
            $recipients += query("SELECT email, id FROM prospects WHERE email IN ($placeholders)", $group)->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $insert = db()->prepare(
            'INSERT INTO prospect_conversations (prospect_id, conversation_on, declared_status, contact_person, declared_scope,
             notes, imported_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $findKey = db()->prepare('SELECT 1 FROM prospect_conversation_keys WHERE fingerprint = ?');
        $saveKey = db()->prepare('INSERT INTO prospect_conversation_keys (fingerprint, conversation_id) VALUES (?, ?)');
        foreach ($rows as $record => $row) {
            [$email, $date, $status, $person, $scope, $notes] = $row;
            if (!isset($recipients[$email])) {
                $counts['missing']++;
                $issues[$record] = 'Adresu nie ma w bazie odbiorców.';
                continue;
            }
            $fingerprint = hash('sha256', json($row));
            $findKey->execute([$fingerprint]);
            if ($findKey->fetchColumn()) {
                $counts['duplicates']++;
                $issues[$record] = 'Taki wpis rozmowy już istnieje.';
                continue;
            }
            $insert->execute([$recipients[$email], $date, $status, $person, $scope, $notes, $admin]);
            $saveKey->execute([$fingerprint, (int) db()->lastInsertId()]);
            $counts['added']++;
        }
        audit($admin, sprintf(
            'Import rozmów. Zapisano: %d. Duplikaty: %d. Błędne: %d. Brak odbiorcy: %d.',
            $counts['added'], $counts['duplicates'], $counts['invalid'], $counts['missing']
        ));
        ksort($issues);
        return [$counts, array_slice($issues, 0, 40, true)];
    });
}

function conversationSelection(array $filters): array
{
    $params = [];
    $conditions = [];
    foreach (['szukaj' => ['p.email', 'p.name'], 'status' => ['c.declared_status']] as $filter => $columns) {
        if ($filters[$filter] === '') {
            continue;
        }
        $term = '%' . strtr($filters[$filter], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where = array_map(static fn(string $column): string => "CONVERT($column USING utf8mb4) LIKE ? ESCAPE '!'", $columns);
        $conditions[] = '(' . implode(' OR ', $where) . ')';
        array_push($params, ...array_fill(0, count($columns), $term));
    }
    if (isset(CONVERSATION_STATES[$filters['weryfikacja']])) {
        $conditions[] = 'c.review_state = ?';
        $params[] = $filters['weryfikacja'];
    }
    if (!empty($filters['kategoria'])) {
        $placeholders = implode(', ', array_fill(0, count($filters['kategoria']), '?'));
        $conditions[] = "p.category IN ($placeholders)";
        array_push($params, ...$filters['kategoria']);
    }
    foreach (['od' => '>=', 'do' => '<='] as $date => $operator) {
        if ($filters[$date] !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$date]);
            if (!$parsed || $parsed->format('Y-m-d') !== $filters[$date] || $filters[$date] < '1900-01-01') {
                throw new DomainException('Wybierz poprawny zakres dat rozmów.');
            }
            $conditions[] = "c.conversation_on $operator ?";
            $params[] = $filters[$date];
        }
    }
    if ($filters['od'] !== '' && $filters['do'] !== '' && $filters['od'] > $filters['do']) {
        throw new DomainException('Początek zakresu dat musi poprzedzać koniec.');
    }
    return [' FROM prospect_conversations c JOIN prospects p ON p.id = c.prospect_id'
        . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : ''), $params];
}

function exportConversations(array $filters, int $admin): void
{
    [$selection, $params] = conversationSelection($filters);
    audit($admin, 'Eksport rejestru rozmów');
    $fields = 'p.email, c.conversation_on, c.declared_status, c.contact_person, c.declared_scope, c.notes';
    $rows = query("SELECT $fields $selection ORDER BY c.conversation_on DESC, c.id DESC", $params);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="noventis-rejestr-rozmow.csv"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_keys(CONVERSATION_FIELDS), ';', '"', '');
    foreach ($rows as $row) {
        $cells = array_map(static fn(string $cell): string => str_starts_with($cell, "'") ? "'" . $cell : spreadsheetCell($cell), array_values($row));
        fputcsv($out, $cells, ';', '"', '');
    }
    fclose($out);
}
