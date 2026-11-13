<?php
/**
 * FRONT CONTROLLER
 * Semua request (selain file statis di /public) masuk lewat file ini.
 */

// Dukungan `php -S localhost:8000 public/index.php` : biarkan file statis dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

require APP_PATH . '/Core/App.php';

(new App\Core\App())->run();
