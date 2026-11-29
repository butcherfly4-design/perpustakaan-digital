  <section class="login-art">
    <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
    <div>
      <h2>Lupa password? Tenang.</h2>
      <p>Pulihkan akses ke akun perpustakaan Anda melalui link reset yang dikirim ke email terdaftar.</p>
    </div>
    <div class="shelf" aria-hidden="true">
      <?php foreach ([[20,90],[70,110],[130,80],[200,100],[260,70],[310,115],[20,85],[90,95]] as [$h, $ht]): ?>
        <i style="--h:<?= $h ?>;--ht:<?= $ht ?>px"></i>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="login-form">
    <div class="box">
      <h1>Lupa password</h1>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['t']) ?>" role="alert"><?= e($f['m']) ?><button class="alert-x" type="button" aria-label="Tutup">×</button></div>
      <?php endforeach; ?>

      <?php if ($smtpAktif): ?>
        <p class="muted" style="margin:0 0 1.4rem">Masukkan username Anda. Link reset akan dikirim ke email yang terdaftar di Preferensi Notifikasi dan berlaku selama 1 jam.</p>
        <form method="post" action="<?= url('/lupa-password') ?>" class="js-validate" autocomplete="on">
          <?= csrf_field() ?>
          <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus maxlength="50" autocomplete="username">
          </div>
          <button class="btn btn-block" type="submit">Kirim link reset</button>
        </form>
      <?php else: ?>
        <div class="alert alert-info" role="alert">
          Layanan email belum dikonfigurasi, sehingga reset password dilakukan oleh petugas perpustakaan. Silakan hubungi petugas untuk mengatur ulang password Anda.
        </div>
      <?php endif; ?>

      <p style="text-align:center;margin-top:1.2rem"><a href="<?= url('/login') ?>">← Kembali ke halaman masuk</a></p>
    </div>
  </section>