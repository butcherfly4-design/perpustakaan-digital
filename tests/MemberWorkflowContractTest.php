<?php
/**
 * Lightweight contract test runnable with: php tests/MemberWorkflowContractTest.php
 * It deliberately has no framework dependency, so it can be run after PHP is
 * installed even on a fresh XAMPP/Laragon setup.
 */
$root = dirname(__DIR__);
$model = file_get_contents($root . '/app/Models/Peminjaman.php');
$anggotaModel = file_get_contents($root . '/app/Models/Anggota.php');
$routes = file_get_contents($root . '/app/Config/routes.php');
$schema = file_get_contents($root . '/database/database.sql');
$rejectionController = file_get_contents($root . '/app/Controllers/SirkulasiController.php');
$staffDashboard = file_get_contents($root . '/app/Views/dashboard/staf.php');
$registerView = file_get_contents($root . '/app/Views/auth/register.php');
$registerCss = file_get_contents($root . '/public/assets/css/style.css');

$required = [
    'Peminjaman::ajukan' => str_contains($model, 'function ajukan('),
    'Peminjaman::setujui' => str_contains($model, 'function setujui('),
    'Peminjaman::tolak' => str_contains($model, 'function tolak('),
    'Peminjaman::ajukanKembali' => str_contains($model, 'function ajukanKembali('),
    'pending loan status' => str_contains($schema, "'menunggu'"),
    'return request status' => str_contains($schema, "'menunggu_pengembalian'"),
    'notification table' => str_contains($schema, 'CREATE TABLE IF NOT EXISTS notifikasi'),
    'member loan route' => str_contains($routes, '/peminjaman/ajukan'),
    'staff approval route' => str_contains($routes, '/sirkulasi/setujui'),
    'register page route' => str_contains($routes, "'/register'"),
    'register handler route' => str_contains($routes, "'/register'") && str_contains($routes, 'AuthController@register'),
    'member self-registration model' => str_contains($anggotaModel, 'function daftarAnggota('),
    'rejection does not require a reason' => !str_contains($rejectionController, "str('alasan')") && !str_contains($staffDashboard, 'name="alasan"'),
    'registration matches login form layout' => !str_contains($registerView, 'register-progress') && !str_contains($registerView, 'register-section') && !str_contains($registerCss, '.register-card'),
];

foreach ($required as $name => $passes) {
    if (!$passes) {
        fwrite(STDERR, "FAIL: missing $name\n");
        exit(1);
    }
}
echo "PASS: member workflow contracts are present\n";
