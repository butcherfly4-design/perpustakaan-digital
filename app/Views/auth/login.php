  <section class="login-art">
    <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
    <div>
      <h2>Pinjam buku tanpa antre, denda dihitung otomatis.</h2>
      <p>Cek ketersediaan buku lewat E-Catalog, pantau pinjaman, dan kelola sirkulasi perpustakaan sekolah dalam satu aplikasi.</p>
    </div>
    <div class="shelf" aria-hidden="true">
      <?php foreach ([[20,90],[70,110],[130,80],[200,100],[260,70],[310,115],[20,85],[90,95]] as [$h, $ht]): ?>
        <i style="--h:<?= $h ?>;--ht:<?= $ht ?>px"></i>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="login-form">
    <div class="box">
      <h1>Masuk</h1>
      <p class="muted" style="margin:0 0 1.4rem">Gunakan akun yang diberikan petugas perpustakaan.</p>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['t']) ?>" role="alert"><?= e($f['m']) ?><button class="alert-x" type="button" aria-label="Tutup">×</button></div>
      <?php endforeach; ?>

      <form method="post" action="<?= url('/login') ?>" class="js-validate" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autofocus autocomplete="username">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-block" type="submit">Masuk</button>
      </form>
      <p style="text-align:center;margin-top:.8rem"><a href="<?= url('/lupa-password') ?>">Lupa password?</a></p>
      <p style="text-align:center;margin-top:1rem"><a href="<?= url('/') ?>">← Lihat E-Catalog tanpa login</a></p>
      <p style="text-align:center;margin-top:.6rem">Belum punya akun? <a href="<?= url('/register') ?>">Daftar sebagai anggota</a></p>

      <div class="demo">
        <strong>Akun demo</strong> (hapus saat produksi):<br>
        Superadmin <code>superadmin</code> / <code>superadmin123</code><br>
        Admin <code>admin</code> / <code>admin123</code><br>
        Anggota <code>siswa1</code> / <code>siswa123</code>
      </div>
    </div>
  </section>
