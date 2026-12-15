<?php

declare(strict_types=1);

const ROOT = __DIR__ . '/..';

const WEB_INSTALL_CONFIG = ROOT . '/storage/install-config.json';

if (is_file(ROOT . '/.env')) {
    $values = parse_ini_file(ROOT . '/.env', false, INI_SCANNER_RAW);
} elseif (is_file(WEB_INSTALL_CONFIG)) {
    $values = json_decode(file_get_contents(WEB_INSTALL_CONFIG), true, flags: JSON_THROW_ON_ERROR);
} else {
    $values = [];
}
if (!is_array($values)) {
    throw new RuntimeException('Invalid environment configuration');
}
foreach ($values as $key => $value) {
    if (getenv($key) === false) {
        putenv($key . '=' . $value);
    }
}

function config(string $name, string $fallback = ''): string
{
    $value = getenv($name);
    return $value === false ? $fallback : $value;
}

function db(): PDO
{
    static $connection;
    return $connection ??= new PDO(config('DB_DSN'), config('DB_USER'), config('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function query(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function appUrl(string $path): string
{
    return rtrim(config('APP_URL', 'http://localhost:3000'), '/') . $path;
}

function sessionStart(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('noventis_session');
    session_set_cookie_params([
        'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => config('APP_ENV', 'production') !== 'local',
    ]);
    session_start();
}

function csrf(): string
{
    sessionStart();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(): bool
{
    sessionStart();
    return isset($_SESSION['csrf'], $_POST['csrf']) && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function indexingEnabled(): bool
{
    return config('APP_ENV') === 'production' && config('APP_INDEXING') === 'enabled';
}

function securityHeaders(): void
{
    $google = analyticsId() !== '';
    $scripts = $google ? ' https://www.googletagmanager.com' : '';
    $connections = $google ? ' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com' : '';
    header("Content-Security-Policy: default-src 'self'; script-src 'self'$scripts; connect-src 'self'$connections; img-src 'self' data:$connections; style-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header_remove('X-Powered-By');
    if (!indexingEnabled()) {
        header('X-Robots-Tag: noindex, nofollow');
    }
    if (config('APP_ENV', 'production') !== 'local') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function json(array $data): string
{
    return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

function appKey(): string
{
    $key = config('APP_KEY');
    if (strlen($key) < 32) {
        throw new RuntimeException('APP_KEY must have at least 32 characters');
    }
    return $key;
}

function rateLimited(string $scope, int $seconds, int $limit): bool
{
    $window = intdiv(time(), $seconds);
    $bucket = hash_hmac('sha256', $scope . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), appKey());
    query('INSERT INTO rate_limits (bucket, window_id, hits, expires_at) VALUES (?, ?, 1, FROM_UNIXTIME(?)) ON DUPLICATE KEY UPDATE hits = hits + 1',
        [$bucket, $window, ($window + 1) * $seconds]);
    return (int) query('SELECT hits FROM rate_limits WHERE bucket = ? AND window_id = ?', [$bucket, $window])->fetchColumn() > $limit;
}
