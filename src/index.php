<?php

declare(strict_types=1);

// ==========================================================
// BOOTSTRAP LAYER
// ==========================================================

defined('ROOT_DIR') or define('ROOT_DIR', realpath(dirname(__DIR__)));
defined('DS') or define('DS', DIRECTORY_SEPARATOR);

defined('LOG_DIR') or define(
    'LOG_DIR',
    ROOT_DIR . DS . 'storage' . DS . 'logs',
);

if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}

// ---- Autoload --------------------------------------------------------
$autoload = ROOT_DIR . DS . 'vendor' . DS . 'autoload.php';
if (!is_file($autoload)) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    die('vendor/autoload.php not found. Run: composer install');
}
require_once $autoload;

// ---- Minimal bootstrap handlers -------------------------------------
// These run only between here and $app->boot(). They are replaced by
// the full ErrorHandling inside AbstractApp::loadErrorHandlers().
set_error_handler(static function (
    int $severity,
    string $message,
    string $file,
    int $line,
): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    // Notices and deprecations must not throw — otherwise a PHP minor
    // bump (e.g. 8.4 deprecations in a vendor lib) turns into a hard
    // boot failure.
    $nonFatal = E_NOTICE | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED;
    if (($severity & $nonFatal) !== 0) {
        error_log(sprintf('[Bootstrap] %s in %s:%d', $message, $file, $line));
        return true;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf(
        '[Bootstrap Error] %s: %s in %s:%d',
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
    ));

    // Same guard as the full handler: only set status if we still can.
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<h1>Application Bootstrap Failed</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
});

// ==========================================================
// APPLICATION LAYER
// ==========================================================

$app = new App();
$app->boot()->run();