<?php

declare(strict_types=1);

require_once ROOT . '/app/mail-queue.php';

function mailQueueResponse(): array
{
    [$attempts, $exit] = runMailQueue(true, static function (string $message, bool $error): void {});
    return ['attempts' => $attempts, 'error' => $exit !== 0];
}

function mailSchedulerEndpoint(string $method): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit(json(['error' => 'method']));
    }
    if (!in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true)) {
        http_response_code(403);
        exit(json(['error' => 'https']));
    }
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer ([a-f0-9]{64})$/Di', $auth, $match) || !campaignsReady()) {
        header('WWW-Authenticate: Bearer');
        http_response_code(401);
        exit(json(['error' => 'unauthorized']));
    }
    $hash = query('SELECT token_hash FROM mail_scheduler WHERE id = 1')->fetchColumn();
    if (!is_string($hash) || !hash_equals($hash, hash('sha256', $match[1]))) {
        header('WWW-Authenticate: Bearer');
        http_response_code(401);
        exit(json(['error' => 'unauthorized']));
    }
    exit(json(mailQueueResponse()));
}

function changeMailScheduler(bool $enable, int $admin): void
{
    $key = $enable ? bin2hex(random_bytes(32)) : null;
    query('UPDATE mail_scheduler SET token_hash = ? WHERE id = 1', [$key !== null ? hash('sha256', $key) : null]);
    audit($admin, $enable ? 'Utworzono klucz harmonogramu poczty' : 'Wyłączono klucz harmonogramu poczty');
    if ($key !== null) {
        $_SESSION['new_mail_scheduler_token'] = $key;
    } else {
        unset($_SESSION['new_mail_scheduler_token']);
    }
}
