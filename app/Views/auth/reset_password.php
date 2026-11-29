  <section class="login-art">
    <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
    <div>
      <h2>Buat password baru.</h2>
      <p>Link reset ini hanya dapat digunakan sekali dan berlaku selama 1 jam demi keamanan akun Anda.</p>
    </div>
    <div class="shelf" aria-hidden="true">
      <?php foreach ([[20,90],[70,110],[130,80],[200,100],[260,70],[310,115],[20,85],[90,95]] as [$h, $ht]): ?>
        <i style="--h:<?= $h ?>;--ht:<?= $ht ?>px"></i>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="login-form">
    <div class="box">
      <h1>Reset password</h1>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['t']) ?>" role="alert"><?= e($f['m']) ?><button class="alert-x" type="button" aria-label="Tutup">×</button></div>
      <?php endforeach; ?>

      <?php if ($valid): ?>
        <p class="muted" style="margin:0 0 1.4rem">Masukkan password baru untuk akun Anda.</p>
        <form method="post" action="<?= url('/reset-password') ?>" class="js-validate" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="field">
            <label for="password">Password baru</label>
            <input type="password" id="password" name="password" required data-minlen="6" autocomplete="new-password" autofocus>
          </div>
          <div class="field">
            <label for="password_ulang">Konfirmasi password</label>
            <input type="password" id="password_ulang" name="password_ulang" required data-match="#password" autocomplete="new-password">
          </div>
          <button class="btn btn-block" type="submit">Simpan password baru</button>
        </form>
      <?php else: ?>
        <div class="alert alert-error" role="alert">Link reset tidak valid atau sudah kedaluwarsa. Silakan minta link reset baru.</div>
        <p style="margin-top:1.2rem"><a class="btn btn-block" href="<?= url('/lupa-password') ?>">Minta link baru</a></p>
      <?php endif; ?>

      <p style="text-align:center;margin-top:1.2rem"><a href="<?= url('/login') ?>">← Kembali ke halaman masuk</a></p>
    </div>
  </section>