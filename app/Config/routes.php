<?php
/**
 * DAFTAR ROUTE
 *   $r->get|post(path, 'Controller@method', [middleware...])
 * Middleware: 'guest' | 'auth' | 'role:superadmin,admin'
 * Semua request POST otomatis diverifikasi token CSRF-nya oleh Router.
 */

$staff = ['role:superadmin,admin'];
$super = ['role:superadmin'];
$auth  = ['auth'];

/* ---------- Publik ---------- */
$r->get('/',            'CatalogController@index');
$r->get('/katalog',     'CatalogController@index');
$r->get('/api/katalog', 'CatalogController@api');

/* ---------- Autentikasi ---------- */
$r->get('/login',   'AuthController@form',   ['guest']);
$r->post('/login',  'AuthController@login');
$r->get('/register', 'AuthController@registerForm', ['guest']);
$r->post('/register', 'AuthController@register', ['guest']);
$r->post('/logout', 'AuthController@logout');

/* Lupa & reset password (token sekali pakai, kedaluwarsa 1 jam) */
$r->get('/lupa-password',          'AuthController@lupaForm',      ['guest']);
$r->post('/lupa-password',         'AuthController@kirimReset',    ['guest']);
$r->get('/reset-password/{token}', 'AuthController@resetForm');
$r->post('/reset-password',        'AuthController@resetPassword');

/* ---------- Semua pengguna login ---------- */
$r->get('/dashboard', 'DashboardController@index', $auth);
$r->get('/riwayat',   'RiwayatController@index',   $auth);
$r->get('/profil',    'ProfilController@index',    $auth);
$r->post('/profil/update', 'ProfilController@update', $auth);
$r->post('/profil/password', 'ProfilController@password', $auth);
$r->post('/notifikasi/baca', 'NotifikasiController@baca', $auth);
$r->post('/notifikasi/semua-baca', 'NotifikasiController@semuaBaca', $auth);
$r->get('/kartu',     'KartuController@show',      $auth);   // kartu milik sendiri
$r->get('/kartu/{id}', 'KartuController@show',     $auth);   // staf: kartu anggota lain

/* ---------- Admin & Superadmin ---------- */
$r->get('/api/cari', 'ApiController@cari', $staff);

$r->get('/buku',              'BukuController@index',  $staff);
$r->post('/buku/simpan',      'BukuController@save',   $staff);
$r->post('/buku/hapus',       'BukuController@delete', $staff);

$r->get('/kategori',          'KategoriController@index',  $staff);
$r->post('/kategori/simpan',  'KategoriController@save',   $staff);
$r->post('/kategori/hapus',   'KategoriController@delete', $staff);

$r->get('/anggota',           'AnggotaController@index',  $staff);
$r->post('/anggota/simpan',   'AnggotaController@save',   $staff);
$r->post('/anggota/hapus',    'AnggotaController@delete', $staff);
$r->post('/anggota/import',   'AnggotaController@import', $staff);
$r->get('/anggota/template',  'AnggotaController@template', $staff);

$r->get('/sirkulasi',             'SirkulasiController@index',      $staff);
$r->post('/sirkulasi/pinjam',     'SirkulasiController@pinjam',     $staff);
$r->post('/sirkulasi/kembali',    'SirkulasiController@kembali',    $staff);
$r->post('/sirkulasi/perpanjang', 'SirkulasiController@perpanjang', $staff);
$r->post('/sirkulasi/bayar',      'SirkulasiController@bayar',      $staff);
$r->post('/sirkulasi/setujui',    'SirkulasiController@setujui',    $staff);
$r->post('/sirkulasi/tolak',      'SirkulasiController@tolak',      $staff);

/* ---------- Peminjaman mandiri anggota ---------- */
$r->post('/peminjaman/ajukan', 'SirkulasiController@ajukan', ['role:anggota']);
$r->post('/peminjaman/kembali', 'SirkulasiController@ajukanKembali', ['role:anggota']);

/* ---------- Wishlist & scan QR buku ---------- */
$member = ['role:anggota'];
$r->get('/wishlist',         'WishlistController@index',   $member);
$r->post('/wishlist/tambah', 'WishlistController@tambah',  $member);
$r->post('/wishlist/hapus',  'WishlistController@hapus',   $member);
$r->get('/scan',             'WishlistController@scanner', $member);
$r->get('/scan/{kode}',      'WishlistController@scan',    $auth);   // anggota: halaman buku; staf: diarahkan ke Data Buku
$r->get('/buku/qr',          'BukuController@qr',          $staff);  // cetak label QR

$r->get('/laporan', 'LaporanController@index', $staff);
$r->get('/laporan/csv', 'LaporanController@export', $staff);

/* ---------- Khusus Superadmin ---------- */
$r->get('/users',            'UserController@index',  $super);
$r->post('/users/simpan',    'UserController@save',   $super);
$r->post('/users/hapus',     'UserController@delete', $super);

$r->get('/pengaturan',         'PengaturanController@index',  $super);
$r->post('/pengaturan/simpan', 'PengaturanController@update', $super);

$r->get('/log', 'LogController@index', $super);

/* ---------- 8 FITUR BARU ---------- */
/* F1: Rating & Review buku */
$r->get('/buku/{kode}',        'UlasanController@detail');
$r->get('/api/ulasan/{bukuId}','UlasanController@api');
$r->post('/ulasan/simpan',     'UlasanController@simpan',   ['role:anggota']);
$r->post('/ulasan/hapus',      'UlasanController@hapus',    ['role:anggota']);
$r->get('/ulasan/admin',       'UlasanController@admin',    $staff);
$r->post('/ulasan/moderasi',   'UlasanController@moderasi', $staff);

/* F2: Dashboard analitik */
$r->get('/analitik',     'AnalitikController@index', $staff);
$r->get('/api/analitik', 'AnalitikController@api',   $staff);

/* F3: Reservasi buku (antrean FCFS) */
$r->get('/reservasi',             'ReservasiController@index',            $member);
$r->post('/reservasi/buat',       'ReservasiController@buat',             $member);
$r->post('/reservasi/batal',      'ReservasiController@batal',            $member);
$r->get('/reservasi/admin',       'ReservasiController@admin',            $staff);
$r->post('/reservasi/diambil',    'ReservasiController@tandaiDiambil',    $staff);
$r->post('/reservasi/kedaluwarsa','ReservasiController@tandaiKedaluwarsa',$staff);

/* F4: E-book digital (PDF) */
$r->get('/ebook',             'EbookController@index',  $auth);
$r->get('/ebook/detail/{id}', 'EbookController@detail', $auth);
$r->get('/ebook/baca/{id}',   'EbookController@baca',   $auth);
$r->get('/ebook/stream/{id}', 'EbookController@stream', $auth);
$r->get('/ebook/admin',       'EbookController@admin',  $staff);
$r->post('/ebook/simpan',     'EbookController@simpan', $staff);
$r->post('/ebook/hapus',      'EbookController@hapus',  $staff);

/* F7: Rekomendasi personal anggota */
$r->get('/rekomendasi', 'RekomendasiController@index', $member);

/* F8: Inventori lanjutan (kondisi eksemplar) */
$r->get('/inventori',            'InventoriController@index',     $staff);
$r->post('/inventori/sesuaikan', 'InventoriController@sesuaikan', $staff);
$r->get('/inventori/riwayat',    'InventoriController@riwayat',   $staff);

/* F5: Notifikasi otomatis, preferensi, pengumuman */
$r->get('/notifikasi',                  'NotifikasiBaruController@index',             $auth);
$r->post('/notifikasi/hapus',           'NotifikasiBaruController@hapus',             $auth);
$r->get('/notifikasi/pengaturan',       'NotifikasiBaruController@pengaturan',        $auth);
$r->post('/notifikasi/pengaturan/simpan','NotifikasiBaruController@simpanPengaturan', $auth);
$r->get('/api/notifikasi/badge',        'NotifikasiBaruController@badge',             $auth);
$r->get('/pengumuman',                  'PengumumanController@index',                 $staff);
$r->post('/pengumuman/simpan',          'PengumumanController@simpan',                $staff);
$r->post('/pengumuman/nonaktifkan',     'PengumumanController@nonaktifkan',           $staff);

/* F6: Backup & restore database (superadmin saja) */
$r->get('/backup',               'BackupController@index',    $super);
$r->post('/backup/buat',         'BackupController@buat',     $super);
$r->get('/backup/download/{id}', 'BackupController@download', $super);
$r->post('/backup/hapus',        'BackupController@hapus',    $super);
$r->post('/backup/restore',      'BackupController@restore',  $super);
