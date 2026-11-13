<?php
/** Bootstrap integration test CLI: tanpa sesi, tanpa HTTP. */
define('APP_PATH', dirname(__DIR__) . '/app');
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', '');
require APP_PATH . '/Core/Config.php';
require APP_PATH . '/Core/Database.php';
require APP_PATH . '/Core/HttpException.php';
require APP_PATH . '/Core/Model.php';
require APP_PATH . '/Models/Pengaturan.php';
require APP_PATH . '/Models/LogAktivitas.php';
require APP_PATH . '/Core/helpers.php';