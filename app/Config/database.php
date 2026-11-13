<?php
/**
 * Koneksi database. Sesuaikan dengan server Anda
 * (atau set environment variable DB_HOST, DB_NAME, DB_USER, DB_PASS).
 */
return [
    'host'      => getenv('DB_HOST') ?: 'localhost',
    'name'      => getenv('DB_NAME') ?: 'perpustakaan_sekolah',
    'user'      => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
    'pass'      => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset'   => 'utf8mb4',
    // opsional (untuk pengujian / driver lain)
    'dsn'       => getenv('DB_DSN') ?: null,
    'pdo_class' => getenv('DB_PDO_CLASS') ?: PDO::class,
];
