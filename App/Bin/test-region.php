<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    die('This script must be run from the command line');
}

define('ROOT_DIR', dirname(__DIR__, 2));
define('DS', DIRECTORY_SEPARATOR);
define('IS_CLI', true);

$_SERVER['REQUEST_METHOD'] = 'CLI';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'CLI-Script/1.0';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/cli';
$_SERVER['SCRIPT_NAME'] = '/cli.php';

$_SERVER['error_handler'] = [
    'display_errors' => 1,
    'error_reporting' => E_ALL,
    'log_errors' => 1,
    'error_log' => ROOT_DIR . '/var/log/php-cli-errors.log',
    'error' => null,
    'exception' => null,
];

require_once ROOT_DIR . '/vendor/autoload.php';

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

set_exception_handler(function (Throwable $e): void {
    echo '❌ ' . $e->getMessage() . "\n";
    echo '   at ' . $e->getFile() . ':' . $e->getLine() . "\n";
    if (in_array('--verbose', $GLOBALS['argv'] ?? [], true)) {
        echo $e->getTraceAsString() . "\n";
    }
    exit(1);
});

echo "🚀 Booting app...\n";

$app = new App();
$app->boot();

echo "✅ Booted\n";

echo "🔍 Resolving RegionContext...\n";
$ctx = $app->get(RegionContextInterface::class);

echo "\n─── RegionContext ────────────────────────\n";
echo 'region:        ' . $ctx->getRegionCode() . "\n";
echo 'locale:        ' . $ctx->getLocale() . "\n";
echo 'currency:      ' . $ctx->getCurrencyCode() . "\n";
echo 'timezone:      ' . $ctx->getTimezone() . "\n";
echo 'date format:   ' . $ctx->getDateFormat() . "\n";
echo 'wire date:     ' . $ctx->getWireDateFormat() . "\n";
echo 'wire datetime: ' . $ctx->getWireDateTimeFormat() . "\n";
echo 'wire time:     ' . $ctx->getWireTimeFormat() . "\n";
echo 'explicit:      ' . ($ctx->isRegionExplicit() ? 'yes' : 'no') . "\n";
echo "──────────────────────────────────────────\n";

echo "\n─── Tax Policy ────────────────────────\n";
foreach ($ctx->getContextForProductPrice() as $k => $v) {
    printf("%-20s: %s\n", $k, var_export($v, true));
}

echo "\n─── Formatting ────────────────────────\n";
printf("number:   %s\n", $ctx->formatNumber(1234.567));
printf("currency: %s\n", $ctx->formatCurrency(99.99));
printf("date:     %s\n", $ctx->formatDate(new DateTimeImmutable('2026-09-24')));
printf("datetime: %s\n", $ctx->formatDateTime(new DateTimeImmutable('2026-09-24 18:30:00')));