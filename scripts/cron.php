<?php
/** Jalankan via: php scripts/cron.php  (opsional; tanpa ini sistem tetap jalan lewat sweep per-request). */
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
require APP_PATH . '/Models/Notifikasi.php';
require APP_PATH . '/Models/Reservasi.php';
require APP_PATH . '/Models/Mailer.php';
require APP_PATH . '/Models/NotifikasiService.php';
App\Models\NotifikasiService::sweep();
echo "Sweep selesai: " . date('Y-m-d H:i:s') . PHP_EOL;