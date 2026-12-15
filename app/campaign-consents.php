<?php

declare(strict_types=1);

function importCampaignConsents(string $path, int $admin): array
{
    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new DomainException('Nie można odczytać pliku zgód.');
    }

    $rows = [];
    try {
        $header = fgets($file);
        $header = trim(preg_replace('/^\xEF\xBB\xBF/', '', $header === false ? '' : $header));
        $delimiter = str_contains($header, ';') ? ';' : ',';
        if (array_map('trim', str_getcsv($header, $delimiter, '"', '')) !== ['email', 'data_zgody', 'dowod_zgody']) {
            throw new DomainException('Wymagany nagłówek CSV to email;data_zgody;dowod_zgody.');
        }
        for ($record = 2; ($row = fgetcsv($file, null, $delimiter, '"', '')) !== false; $record++) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== 3 || count($rows) >= 500) {
                throw new DomainException("Rekord $record. Wymagane są 3 kolumny i maksymalnie 500 rekordów.");
            }
            try {
                $rows[$record] = [
                    correspondenceEmail($row[0]), correspondenceDate(trim($row[1])),
                    correspondenceText($row[2], 'Dowód i zakres zgody', 500),
                ];
            } catch (DomainException $error) {
                throw new DomainException("Rekord $record. " . $error->getMessage(), previous: $error);
            }
        }
    } finally {
        fclose($file);
    }

    return correspondenceChange(static function () use ($rows, $admin): array {
        $added = 0;
        $skipped = 0;
        foreach ($rows as $record => [$email, $date, $evidence]) {
            $id = query('SELECT id FROM prospects WHERE email = ?', [$email])->fetchColumn();
            if (!$id) {
                throw new DomainException("Rekord $record. Adresu nie ma w bazie odbiorców. Nie zapisano żadnych zgód z tego pliku.");
            }
            $key = hash('sha256', $date . "\n" . $evidence);
            $alreadyImported = query(
                'SELECT 1 FROM imported_prospect_consents WHERE prospect_id = ? AND evidence_key = ?', [$id, $key]
            )->fetchColumn();
            $latest = query(
                'SELECT decision, effective_on, evidence FROM prospect_consents WHERE prospect_id = ? ORDER BY id DESC LIMIT 1', [$id]
            )->fetch();
            if ($alreadyImported || ($latest && ($date < $latest['effective_on']
                || ($date === $latest['effective_on'] && ($latest['decision'] === 'revoked' || $latest['evidence'] === $evidence))))) {
                $skipped++;
                continue;
            }
            query('INSERT INTO imported_prospect_consents (prospect_id, evidence_key) VALUES (?, ?)', [$id, $key]);
            query(
                "INSERT INTO prospect_consents (prospect_id, decision, effective_on, evidence, admin_id, recorded_at)
                 VALUES (?, 'granted', ?, ?, ?, UTC_TIMESTAMP())", [$id, $date, $evidence, $admin]
            );
            $added++;
        }
        audit($admin, "Import zgód. Dodane: $added. Pominięte: $skipped.");
        return [$added, $skipped];
    });
}
