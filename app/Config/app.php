<?php
/** Konfigurasi aplikasi. */
return [
    'timezone' => 'Asia/Jakarta',
    'per_page' => 10,
    // true = tampilkan detail error (hanya untuk pengembangan)
    'debug'    => (bool) getenv('APP_DEBUG'),
];
