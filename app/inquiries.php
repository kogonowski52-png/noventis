<?php

declare(strict_types=1);

const FILE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
const MAX_FILE_BYTES = 8 * 1024 * 1024;

function uploadRows(array $field): array
{
    $names = $field['name'] ?? [];
    if (!is_array($names)) {
        return $names === [] ? [] : [$field];
    }
    $rows = [];
    foreach ($names as $index => $name) {
        $rows[] = ['name' => $name, 'tmp_name' => $field['tmp_name'][$index], 'error' => $field['error'][$index], 'size' => $field['size'][$index]];
    }
    return $rows;
}

function checkUpload(array $file, bool $public): array
{
    $name = preg_replace('/[^\pL\pN ._()\-]/u', '_', basename(str_replace('\\', '/', (string) $file['name']))) ?: 'zalacznik';
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || $file['size'] < 1 || $file['size'] > MAX_FILE_BYTES) {
        throw new DomainException('Sprawdź, czy każdy plik ma najwyżej 8 MB i został poprawnie przesłany.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(FILE_TYPES[$extension]) || FILE_TYPES[$extension] !== $mime || ($public && $mime === 'application/pdf')) {
        throw new DomainException('Dozwolone są wyłącznie zdjęcia JPG, PNG i WebP oraz pliki PDF w zapytaniu.');
    }
    if ($mime === 'application/pdf') {
        $data = file_get_contents($file['tmp_name']);
        // Decode escaped PDF name bytes before checking for common active objects.
        $names = preg_replace_callback('/#([0-9a-f]{2})/i', static fn(array $match): string => chr(hexdec($match[1])), $data);
        if (!str_starts_with($data, '%PDF-') || !str_ends_with(rtrim($data), '%%EOF')
            || preg_match('~/(?:JavaScript|JS|Launch|EmbeddedFile|RichMedia|OpenAction|AA|Encrypt|XFA)\b~i', $names)) {
            throw new DomainException('Prześlij dokument PDF bez aktywnych elementów i plików osadzonych.');
        }
    } else {
        $size = @getimagesize($file['tmp_name']);
        if (!$size || ($size['mime'] ?? '') !== $mime || $size[0] * $size[1] > 20000000 || max($size[0], $size[1]) > 12000) {
            throw new DomainException('Zdjęcie jest uszkodzone lub przekracza 20 megapikseli.');
        }
    }
    scanUpload($file['tmp_name']);
    return ['id' => bin2hex(random_bytes(16)), 'name' => mb_strcut($name, 0, 235), 'mime' => $mime,
        'size' => (int) $file['size'], 'tmp' => $file['tmp_name']];
}

function scanUpload(string $path): void
{
    $scanner = config('UPLOAD_SCANNER');
    if ($scanner === '') {
        return;
    }
    if (!str_starts_with($scanner, '/') || !is_executable($scanner) || !function_exists('proc_open')) {
        error_log('NOVENTIS upload scanner configuration is unavailable');
        throw new DomainException('Weryfikacja plików jest czasowo niedostępna. Spróbuj ponownie lub wyślij zapytanie bez pliku.');
    }
    $process = @proc_open([$scanner, '--no-summary', $path], [
        ['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w'],
    ], $pipes, null, []);
    if (!is_resource($process)) {
        throw new DomainException('Weryfikacja plików jest czasowo niedostępna.');
    }
    $deadline = hrtime(true) + 10_000_000_000;
    do {
        $state = proc_get_status($process);
        if (!$state['running']) {
            break;
        }
        usleep(50_000);
    } while (hrtime(true) < $deadline);
    if ($state['running']) {
        proc_terminate($process, 9);
    }
    proc_close($process);
    if ($state['exitcode'] === 1) {
        throw new DomainException('Skaner odrzucił załącznik. Usuń ten plik z zapytania.');
    }
    if ($state['exitcode'] !== 0) {
        error_log('NOVENTIS upload scanner did not complete successfully');
        throw new DomainException('Weryfikacja plików jest czasowo niedostępna. Spróbuj ponownie lub wyślij zapytanie bez pliku.');
    }
}

function privatePath(string $id): string
{
    return ROOT . '/storage/private/' . $id;
}

function keepFile(array $file, ?int $lead, string $alt = ''): void
{
    $directory = dirname(privatePath($file['id']));
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot initialize storage');
    }
    $path = privatePath($file['id']);
    try {
        if (str_starts_with($file['mime'], 'image/')) {
            $image = @imagecreatefromstring(file_get_contents($file['tmp']));
            if (!$image) {
                throw new DomainException('Zdjęcie jest uszkodzone.');
            }
            $longest = max(imagesx($image), imagesy($image));
            if ($longest > 1800) {
                $image = imagescale($image, max(1, (int) round(imagesx($image) * 1800 / $longest)));
                if (!$image) {
                    throw new RuntimeException('Image resize failed');
                }
            }
            if (!imagewebp($image, $path, 86) || !is_file($path) || !filesize($path)) {
                throw new RuntimeException('Image conversion failed');
            }
            $file['name'] = pathinfo($file['name'], PATHINFO_FILENAME) . '.webp';
            $file['mime'] = 'image/webp';
            $file['size'] = filesize($path);
        } elseif (!move_uploaded_file($file['tmp'], $path)) {
            throw new RuntimeException('Upload failed');
        }
        chmod($path, 0600);
        query('INSERT INTO files (id, lead_id, original_name, mime, size_bytes, description) VALUES (?, ?, ?, ?, ?, ?)',
            [$file['id'], $lead, $file['name'], $file['mime'], $file['size'], $alt]);
    } catch (Throwable $error) {
        if (is_file($path)) {
            unlink($path);
        }
        throw $error;
    }
}

function sendFile(string $id, bool $private): void
{
    $file = query('SELECT * FROM files WHERE id = ?', [$id])->fetch();
    if (!$file || ($private !== ($file['lead_id'] !== null)) || !is_file(privatePath($id))) {
        http_response_code(404);
        return;
    }
    header('Content-Type: ' . ($private ? 'application/octet-stream' : $file['mime']));
    header('Content-Length: ' . $file['size_bytes']);
    header('Cache-Control: ' . ($private ? 'private, no-store' : 'public, max-age=86400'));
    if ($private) {
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['original_name']));
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
        readfile(privatePath($id));
    }
}

function inquiryFields(): array
{
    return [
        'name' => ['Imię i nazwisko', 'text', 120, true, 'name'],
        'company' => ['Nazwa firmy lub instytucji', 'text', 150, false, 'organization'],
        'nip' => ['NIP', 'text', 14, false, 'off'],
        'phone' => ['Numer telefonu', 'tel', 35, true, 'tel'],
        'email' => ['Adres e-mail', 'email', 254, true, 'email'],
        'city' => ['Miejscowość', 'text', 100, true, 'address-level2'],
        'address' => ['Adres realizacji', 'text', 180, false, 'street-address'],
        'area' => ['Powierzchnia lub wielkość obiektu', 'text', 80, false, 'off'],
        'schedule' => ['Preferowany termin', 'text', 80, false, 'off'],
    ];
}

const PROCUREMENT_TYPES = [
    'service' => 'Zapytanie o usługę',
    'request' => 'Zapytanie ofertowe',
    'procedure' => 'Zaproszenie do postępowania zakupowego',
    'invite' => 'Zaproszenie do złożenia oferty',
    'valuation' => 'Oszacowanie wartości zamówienia',
    'visit' => 'Wizja lokalna',
    'ongoing' => 'Stała obsługa obiektu',
    'one' => 'Zlecenie jednorazowe',
];

function inquiryTypeLabel(array $data): string
{
    return match ($data['type'] ?? 'quote') {
        'callback' => 'Rozmowa',
        'procurement' => 'Zapytanie instytucji',
        default => 'Wycena',
    };
}

function procurementFields(): array
{
    return [
        'procedure_number' => ['Numer postępowania', 'text', 120],
        'procedure_deadline' => ['Termin składania ofert (czas polski)', 'datetime-local', 16],
        'procedure_url' => ['Adres ogłoszenia lub dokumentacji', 'url', 500],
    ];
}

function submitInquiry(): never
{
    sessionStart();
    $data = [];
    $errors = [];
    $return = post('return');
    if (!preg_match('~^/(?:wycena|kontakt|dla-instytucji|(?:uslugi|dla-kogo|lokalnie)/[a-z0-9-]+)?$~D', $return)) {
        $return = '/wycena';
    }
    $institution = $return === '/dla-instytucji';
    if (str_starts_with($return, '/wycena') && post('type') === 'callback') {
        $return .= '?rozmowa=1';
    }
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $_SESSION['inquiry'] = ['errors' => ['Przesłane dane przekraczają dopuszczalny rozmiar.']];
        redirect($return . '#formularz');
    }
    if (!validCsrf()) {
        http_response_code(403);
        exit('Sesja formularza wygasła. Wróć do strony i spróbuj ponownie.');
    }
    if (rateLimited('inquiry', 3600, 15)) {
        header('Retry-After: 3600');
        http_response_code(429);
        exit('Zbyt wiele prób wysłania zapytania. Spróbuj ponownie później.');
    }
    if (post('website') !== '') {
        http_response_code(400);
        exit('Nie można przyjąć zgłoszenia.');
    }
    foreach (inquiryFields() as $key => [$label, , $limit, $required]) {
        $value = post($key);
        $required = $required || ($institution && $key === 'company');
        if (($required && $value === '') || mb_strlen($value) > $limit || !mb_check_encoding($value, 'UTF-8')) {
            $errors[] = 'Sprawdź pole „' . $label . '”.';
        }
        $data[$key] = mb_substr($value, 0, $limit);
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Wpisz poprawny adres e-mail.';
    }
    if (!preg_match('/^\+?[0-9 ()-]{6,34}$/D', $data['phone']) || strlen(preg_replace('/\D/', '', $data['phone'])) < 7) {
        $errors[] = 'Wpisz poprawny numer telefonu.';
    }
    if ($data['nip'] !== '' && !preg_match('/^\d{10}$/D', preg_replace('/[ -]/', '', $data['nip']))) {
        $errors[] = 'NIP powinien składać się z 10 cyfr.';
    }
    $callback = $return === '/wycena?rozmowa=1';
    $data['type'] = $institution ? 'procurement' : ($callback ? 'callback' : 'quote');
    if ($institution || ($return === '/wycena' && post('procurement_type') !== '')) {
        $data['procurement_type'] = post('procurement_type');
        if (!isset(PROCUREMENT_TYPES[$data['procurement_type']])) {
            $errors[] = 'Wybierz cel zapytania instytucji.';
        }
        foreach (procurementFields() as $key => [$label, , $limit]) {
            $value = post($key);
            if (mb_strlen($value) > $limit || !mb_check_encoding($value, 'UTF-8')) {
                $errors[] = 'Sprawdź pole „' . $label . '”.';
            }
            $data[$key] = mb_substr($value, 0, $limit);
        }
        $deadline = $data['procedure_deadline'];
        if ($deadline !== '') {
            $format = 'Y-m-d\TH:i';
            $date = DateTimeImmutable::createFromFormat('!' . $format, $deadline, new DateTimeZone('Europe/Warsaw'));
            if ($date === false || $date->format($format) !== $deadline) {
                $errors[] = 'Podaj poprawny termin składania ofert.';
            }
        }
        $url = $data['procedure_url'];
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null)) {
            $errors[] = 'Podaj poprawny adres ogłoszenia w formacie HTTP lub HTTPS.';
        }
    }
    $submittedServices = is_array($_POST['services'] ?? null) ? array_filter($_POST['services'], 'is_string') : [];
    $offeredServices = catalogue()['uslugi'];
    $data['services'] = array_values(array_intersect(array_keys($offeredServices), $submittedServices));
    $data['service_names'] = array_map(static fn(string $slug): string => $offeredServices[$slug]['title'], $data['services']);
    $data['cooperation'] = post('cooperation');
    $data['description'] = mb_substr(post('description'), 0, 5000);
    $data['privacy'] = post('privacy') === 'yes';
    if ($data['type'] === 'quote' && (!$data['services'] || $data['description'] === '')) {
        $errors[] = 'Wybierz przynajmniej jedną usługę i opisz zamówienie.';
    }
    if ($institution && $data['description'] === '') {
        $errors[] = 'Opisz przedmiot zapytania lub wymagane prace.';
    }
    if (!in_array($data['cooperation'], ['one', 'ongoing', 'undecided'], true) || mb_strlen(post('description')) > 5000) {
        $errors[] = 'Sprawdź rodzaj współpracy i długość opisu.';
    }
    if (!$data['privacy']) {
        $errors[] = 'Potwierdź zapoznanie się z informacją o przetwarzaniu danych.';
    }
    try {
        $uploads = array_filter(uploadRows($_FILES['attachments'] ?? []), static fn(array $file): bool => $file['error'] !== UPLOAD_ERR_NO_FILE);
        if (count($uploads) > 4) {
            throw new DomainException('Dołącz najwyżej cztery pliki.');
        }
        $files = array_map(static fn(array $file): array => checkUpload($file, false), $uploads);
    } catch (DomainException $error) {
        $errors[] = $error->getMessage();
    }
    if ($errors) {
        $_SESSION['inquiry'] = compact('data', 'errors');
        redirect($return . '#formularz');
    }
    $data['privacy_notice'] = '2026-12-09';
    db()->beginTransaction();
    try {
        query('INSERT INTO leads (data) VALUES (?)', [json($data)]);
        $lead = (int) db()->lastInsertId();
        foreach ($files as $file) {
            keepFile($file, $lead);
        }
        query('INSERT INTO mail_queue (lead_id) VALUES (?)', [$lead]);
        query('INSERT INTO confirmation_queue (lead_id) VALUES (?)', [$lead]);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        foreach ($files as $file) {
            if (is_file(privatePath($file['id']))) {
                unlink(privatePath($file['id']));
            }
        }
        if (!$error instanceof DomainException) {
            error_log('Inquiry persistence failed: ' . $error::class);
        }
        $errors = [$error instanceof DomainException ? $error->getMessage() : 'Zapis zapytania chwilowo się nie powiódł. Spróbuj ponownie.'];
        $_SESSION['inquiry'] = compact('data', 'errors');
        redirect($return . '#formularz');
    }
    $_SESSION['inquiry'] = ['sent' => $lead, 'type' => $data['type']];
    redirect($return . '#formularz');
}
