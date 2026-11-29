<?php
/**
 * Layout panel (sidebar + topbar).
 * Variabel: $content (isi halaman), $pageTitle, $active, $extraJs (opsional)
 */
$u    = user();
$role = $u['role'];

\App\Models\NotifikasiService::sweep();

$menu = [
    ['/dashboard', 'dashboard', 'Dashboard', '◧', ['superadmin', 'admin', 'anggota']],
    ['/',          'katalog',   'E-Catalog',  '▤', ['superadmin', 'admin', 'anggota']],
    ['/riwayat',   'riwayat',   $role === 'anggota' ? 'Pinjaman Saya' : 'Riwayat Transaksi', '⟲', ['superadmin', 'admin', 'anggota']],
    ['/wishlist',  'wishlist',  'Wishlist Saya',    '♡', ['anggota']],
    ['/scan',      'scan',      'Scan QR Buku',     '▣', ['anggota']],
    ['/ebook',       'ebook',       'E-Book',          '▤', ['anggota']],
    ['/rekomendasi', 'rekomendasi', 'Rekomendasi',     '✦', ['anggota']],
    ['/reservasi',   'reservasi',   'Reservasi Saya',  '⧖', ['anggota']],
    ['/notifikasi',  'notifikasi',  'Notifikasi',      '◔', ['superadmin', 'admin', 'anggota'], 'data-badge-notif'],
    ['/pengumuman',  'pengumuman',  'Pengumuman',      '◍', ['superadmin', 'admin']],
    'Master Data',
    ['/buku',      'buku',      'Data Buku',        '▮', ['superadmin', 'admin']],
    ['/kategori',  'kategori',  'Kategori & Rak',   '▦', ['superadmin', 'admin']],
    ['/anggota',   'anggota',   'Data Anggota',     '☺', ['superadmin', 'admin']],
    ['/inventori',   'inventori',   'Inventori',       '▦', ['superadmin', 'admin']],
    ['/ulasan/admin','ulasan',      'Ulasan & Rating', '★', ['superadmin', 'admin']],
    ['/ebook/admin', 'ebook',       'Kelola E-Book',   '▤', ['superadmin', 'admin']],
    'Sirkulasi',
    ['/sirkulasi', 'sirkulasi', 'Peminjaman & Pengembalian', '⇄', ['superadmin', 'admin']],
    ['/laporan',   'laporan',   'Laporan & Rekap',  '▥', ['superadmin', 'admin']],
    ['/analitik',       'analitik',  'Analitik',        '▥', ['superadmin', 'admin']],
    ['/reservasi/admin','reservasi', 'Reservasi Buku',  '⧖', ['superadmin', 'admin']],
    'Superadmin',
    ['/users',      'users',      'Akun Staf',        '⚿', ['superadmin']],
    ['/pengaturan', 'pengaturan', 'Pengaturan Sistem', '⚙', ['superadmin']],
    ['/log',        'log',        'Log Aktivitas',    '≣', ['superadmin']],
    ['/backup', 'backup', 'Backup & Restore', '⛁', ['superadmin']],
    'Akun',
    ['/profil',    'profil',    'Profil & Password', '✎', ['superadmin', 'admin', 'anggota']],
];

// Ikon SVG konsisten (stroke) per kunci menu — pengganti karakter unicode
$svg = static function (string $d): string {
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $d . '</svg>';
};
$icons = [
    'dashboard'  => $svg('<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'),
    'katalog'    => $svg('<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>'),
    'riwayat'    => $svg('<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>'),
    'wishlist'   => $svg('<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>'),
    'scan'       => $svg('<path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>'),
    'buku'       => $svg('<path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H19v-3"/>'),
    'kategori'   => $svg('<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>'),
    'anggota'    => $svg('<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14a6 6 0 0 1 3.5 6"/>'),
    'sirkulasi'  => $svg('<path d="M4 8h14l-3-3"/><path d="M20 16H6l3 3"/>'),
    'laporan'    => $svg('<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>'),
    'users'      => $svg('<path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>'),
    'pengaturan' => $svg('<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>'),
    'log'        => $svg('<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>'),
    'profil'     => $svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'),
    'logout'     => $svg('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>'),
    'ebook'       => $svg('<path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M9 7h6M9 11h6"/>'),
    'rekomendasi' => $svg('<path d="m12 3 2.7 5.6 6.3.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.3-.9z"/>'),
    'reservasi'   => $svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'),
    'notifikasi'  => $svg('<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>'),
    'pengumuman'  => $svg('<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>'),
    'inventori'   => $svg('<path d="M21 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-2"/><path d="M3 10h18M9 14h6"/>'),
    'ulasan'      => $svg('<path d="m12 3 2.7 5.6 6.3.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.3-.9z"/>'),
    'analitik'    => $svg('<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>'),
    'backup'      => $svg('<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'),
];

// Sembunyikan judul grup yang tidak punya item untuk role ini
$items = [];
$groupBuf = null;
foreach ($menu as $m) {
    if (is_string($m)) {
        $groupBuf = $m;
        continue;
    }
    if (!in_array($role, $m[4], true)) {
        continue;
    }
    if ($groupBuf !== null) {
        $items[] = $groupBuf;
        $groupBuf = null;
    }
    $items[] = $m;
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Panel') ?> · <?= e(setting('nama_perpus', 'Perpustakaan')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/glass.css') ?>">
<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<?php require __DIR__ . '/partials/splash-head.php'; ?>
<script>window.APP = {base: <?= json_encode(BASE_URL) ?>};</script>
</head>
<body class="panel glass">
<?php require __DIR__ . '/partials/splash.php'; ?>
<a class="skip-link" href="#main">Lewati ke konten utama</a>
<div class="glass-bg" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
  <a class="brand" href="<?= url('/dashboard') ?>">
    <span class="brand-mark">P</span>
    <span><strong><?= e(setting('nama_perpus', 'Perpustakaan')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span>
  </a>
  <nav aria-label="Menu">
    <?php foreach ($items as $m): ?>
      <?php if (is_string($m)): ?>
        <div class="nav-group"><?= e($m) ?></div>
      <?php else: ?>
        <?php $isActive = ($active ?? '') === $m[1]; $extraAttr = $m[5] ?? ''; ?>
        <a class="nav-item<?= $isActive ? ' active' : '' ?>"<?= $extraAttr !== '' ? ' ' . $extraAttr : '' ?> href="<?= url($m[0]) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
          <span class="ico"><?= $icons[$m[1]] ?? e($m[3]) ?></span><span class="nav-label"><?= e($m[2]) ?></span>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-user">
    <span class="avatar" aria-hidden="true"><?= e(initials($u['nama'])) ?></span>
    <span class="side-user-text"><strong><?= e($u['nama']) ?></strong><small class="role role-<?= e($role) ?>"><?= e(role_label($role)) ?></small></span>
  </div>
  <form method="post" action="<?= url('/logout') ?>" class="logout-form" data-no-loading>
    <?= csrf_field() ?>
    <button class="nav-item logout" type="submit"><span class="ico"><?= $icons['logout'] ?></span><span class="nav-label">Keluar</span></button>
  </form>
</aside>
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="main">
  <header class="topbar">
    <button class="icon-btn menu-toggle" id="menuToggle" type="button" aria-label="Buka menu navigasi">☰</button>
    <h1><?= e($pageTitle ?? '') ?></h1>
    <div class="who">
      <span class="avatar"><?= e(initials($u['nama'])) ?></span>
      <span class="who-text"><strong><?= e($u['nama']) ?></strong><small class="role role-<?= e($role) ?>"><?= e(role_label($role)) ?></small></span>
    </div>
  </header>
  <main class="content" id="main" tabindex="-1">
    <?= $content ?>
  </main>
  <footer class="footer no-print">© <?= date('Y') ?> <?= e(setting('nama_perpus', 'Perpustakaan')) ?> · <?= e(setting('nama_sekolah')) ?></footer>
</div>
<?php $toastIcon = ['success' => '✓', 'error' => '!', 'warn' => '!', 'warning' => '!', 'info' => 'i']; ?>
<div class="toast-stack no-print" id="toastStack" role="region" aria-live="polite" aria-label="Notifikasi">
  <?php foreach (flash() as $f): $ft = (string) ($f['t'] ?? 'info'); ?>
    <div class="toast toast-<?= e($ft) ?>" role="<?= $ft === 'error' ? 'alert' : 'status' ?>">
      <span class="toast-ico" aria-hidden="true"><?= e($toastIcon[$ft] ?? 'i') ?></span>
      <div class="toast-msg"><?= e($f['m']) ?></div>
      <button class="toast-x" type="button" aria-label="Tutup notifikasi">×</button>
    </div>
  <?php endforeach; ?>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/notifikasi-badge.js') ?>" defer></script>
<script src="<?= asset('js/glass.js') ?>" defer></script>
<?php foreach ((array) ($extraJs ?? []) as $js): ?>
<script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
