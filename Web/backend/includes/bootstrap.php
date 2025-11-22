<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

date_default_timezone_set(TIMEZONE);

/**
 * Simple autoloader for backend classes.
 */
spl_autoload_register(function ($class) {
    $prefixes = [
        'Controllers\\' => __DIR__ . '/../controllers/',
        'Models\\' => __DIR__ . '/../models/',
        'Services\\' => __DIR__ . '/../services/',
        'Helpers\\' => __DIR__ . '/../helpers/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) === 0) {
            $relativeClass = substr($class, $len);
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
            if (file_exists($file)) {
                require_once $file;
            }
        }
    }
});

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/helpers.php';

// Expose system status awareness
$GLOBALS['system_online'] = $system_online;

if (!$system_online) {
    http_response_code(503);
}

