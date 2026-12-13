<?php

declare(strict_types=1);

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__, 3));
}
if (!defined('CONFIG_PATH')) {
    define('CONFIG_PATH', dirname(__DIR__, 3) . '/App/Config');
}
if (!defined('STORAGE')) {
    define('STORAGE', dirname(__DIR__, 3) . '/storage');
}

if (!defined('APP')) {
    define('APP', dirname(__DIR__, 3) . '/App');
}
if (!defined('CACHE_DIR')) {
    define('CACHE_DIR', dirname(__DIR__, 3) . '/storage/cache');
}

require dirname(__DIR__, 3) . '/vendor/autoload.php';