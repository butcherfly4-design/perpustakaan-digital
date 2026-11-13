  <section class="login-art">
    <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
    <div>
      <h2>Mulai jelajahi koleksi perpustakaan.</h2>
      <p>Daftar sebagai anggota untuk mengajukan peminjaman, memantau status, dan melihat riwayat buku Anda.</p>
    </div>
    <div class="shelf" aria-hidden="true">
      <?php foreach ([[20,90],[70,110],[130,80],[200,100],[260,70],[310,115],[20,85],[90,95]] as [$h, $ht]): ?>
        <i style="--h:<?= $h ?>;--ht:<?= $ht ?>px"></i>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="login-form">
    <div class="box">
      <h1>Daftar anggota</h1>
      <p class="muted" style="margin:0 0 1.4rem">Lengkapi data berikut untuk membuat akun anggota.</p>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['t']) ?>" role="alert"><?= e($f['m']) ?><button class="alert-x" type="button" aria-label="Tutup">×</button></div>
      <?php endforeach; ?>

      <form method="post" action="<?= url('/register') ?>" class="js-validate" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
          <label for="nama">Nama lengkap</label>
          <input type="text" id="nama" name="nama" required autofocus maxlength="100" autocomplete="name">
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="nis">NIS</label>
            <input type="text" id="nis" name="nis" required maxlength="20">
          </div>
          <div class="field">
            <label for="kelas">Kelas</label>
            <input type="text" id="kelas" name="kelas" required maxlength="30">
          </div>
        </div>
        <div class="field">
          <label for="telepon">Nomor telepon <small>(opsional)</small></label>
          <input type="text" id="telepon" name="telepon" maxlength="20" inputmode="tel" autocomplete="tel">
        </div>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required minlength="3" maxlength="50" autocomplete="username">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required data-minlen="6" autocomplete="new-password">
        </div>
        <div class="field">
          <label for="password_ulang">Konfirmasi password</label>
          <input type="password" id="password_ulang" name="password_ulang" required data-match="#password" autocomplete="new-password">
        </div>
        <button class="btn btn-block" type="submit">Buat akun anggota</button>
      </form>
      <p style="text-align:center;margin-top:1rem"><a href="<?= url('/') ?>">← Lihat E-Catalog tanpa login</a></p>
      <p style="text-align:center;margin-top:.6rem">Sudah punya akun? <a href="<?= url('/login') ?>">Masuk</a></p>
    </div>
  </section>
