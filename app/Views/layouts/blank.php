<?php /** Layout kosong (login, kartu anggota, halaman error). Variabel: $content, $pageTitle, $bodyClass, $bodyStyle */ ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Perpustakaan') ?> · <?= e(setting('nama_perpus', 'Perpustakaan')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/glass.css') ?>">
<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<?php require __DIR__ . '/partials/splash-head.php'; ?>
<script>window.APP = {base: <?= json_encode(BASE_URL) ?>};</script>
</head>
<body class="<?= e(trim((string) ($bodyClass ?? '') . ' glass')) ?>"<?= !empty($bodyStyle) ? ' style="' . e($bodyStyle) . '"' : '' ?>>
<?php require __DIR__ . '/partials/splash.php'; ?>
<div class="glass-bg" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<?= $content ?>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/glass.js') ?>" defer></script>
</body>
</html>
