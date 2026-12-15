<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/content.php';
require ROOT . '/app/mail-queue.php';

[, $exit] = runMailQueue(false, static function (string $message, bool $error): void {
    fwrite($error ? STDERR : STDOUT, $message . PHP_EOL);
});
exit($exit);
