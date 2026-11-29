<?php /** Splash screen — overlay, tampil sekali per tab pada kunjungan awal. */ ?>
<div class="splash" id="appSplash" aria-hidden="true">
  <div class="splash__inner">
    <span class="brand-mark splash__logo" aria-hidden="true"></span>
    <span class="splash__brand">
      <strong class="splash__name"><?= e(setting('nama_perpus', 'Perpustakaan')) ?></strong>
      <small class="splash__school"><?= e(setting('nama_sekolah')) ?></small>
    </span>
    <span class="splash__status"><i class="splash__spinner" aria-hidden="true"></i>Memuat…</span>
  </div>
</div>
<script src="<?= asset('js/splash.js') ?>" defer></script>
