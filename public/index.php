<?php

declare(strict_types=1);

ini_set('display_errors', '0');
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/content.php';
require ROOT . '/app/cms.php';
require ROOT . '/app/seo.php';
require ROOT . '/app/inquiries.php';
require ROOT . '/app/site.php';
require ROOT . '/app/admin.php';

try {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $path = is_string($requestedPath) ? (rtrim($requestedPath, '/') ?: '/') : '/nieprawidlowy-adres';
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['HEAD', 'GET', 'POST'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        exit;
    }
    if ($path === '/instalacja') {
        require ROOT . '/app/install.php';
        require ROOT . '/app/web-install.php';
        webInstall($method);
        exit;
    }
    if ($path === '/api/kolejka-pocztowa') {
        require ROOT . '/app/mail-scheduler.php';
        mailSchedulerEndpoint($method);
    }
    securityHeaders();
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        admin($path, $method);
    } elseif (preg_match('~^/media/([a-f0-9]{32})$~D', $path, $match) && $method !== 'POST') {
        sendFile($match[1], false);
    } elseif ($path === '/zapytanie' && $method === 'POST') {
        submitInquiry();
    } elseif ($method === 'POST') {
        header('Allow: GET, HEAD');
        http_response_code(405);
    } else {
        $target = redirectTarget($path);
        if ($target === null && $requestedPath !== $path && $path !== '/' && isset(publicRoutes()[$path])) {
            $target = $path;
        }
        if ($target !== null) {
            $queryString = $_SERVER['QUERY_STRING'] ?? '';
            $suffix = $queryString !== '' && !preg_match('/[\x00-\x20\x7f]/', $queryString) ? '?' . $queryString : '';
            header('Location: ' . $target . $suffix, true, 301);
            exit;
        }
        site($path);
    }
} catch (Throwable $error) {
    error_log($error::class . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
    http_response_code(500);
    echo '<!doctype html><html lang="pl"><meta charset="utf-8"><title>Błąd serwera</title><h1>Wystąpił błąd serwera</h1><p>Spróbuj ponownie za chwilę.</p><a href="/">Strona główna</a>';
}
