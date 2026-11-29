<?php /** Layout halaman publik (E-Catalog). Variabel: $content, $pageTitle (opsional), $extraJs */ ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'E-Catalog') ?> · <?= e(setting('nama_perpus', 'Perpustakaan')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/glass.css') ?>">
<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<?php require __DIR__ . '/partials/splash-head.php'; ?>
<script>window.APP = {base: <?= json_encode(BASE_URL) ?>};</script>
</head>
<body class="public glass">
<?php require __DIR__ . '/partials/splash.php'; ?>
<div class="glass-bg" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<?= $content ?>
<div class="footer">© <?= date('Y') ?> <?= e(setting('nama_perpus')) ?> · <?= e(setting('nama_sekolah')) ?></div>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/glass.js') ?>" defer></script>
<?php foreach ((array) ($extraJs ?? []) as $js): ?>
<script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
