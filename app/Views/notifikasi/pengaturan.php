<?php
/** Variabel: $pref, $isSuper, $smtp */
$alamat  = $pref['email_alamat'] ?? '';
$emailOn = (int) ($pref['email'] ?? 1) === 1;
$inappOn = (int) ($pref['inapp'] ?? 1) === 1;
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Notifikasi</p>
    <h2>Pengaturan Notifikasi</h2>
    <p class="muted">Atur cara Anda menerima notifikasi. Email hanya dikirim bila server SMTP dikonfigurasi.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/notifikasi') ?>">Kembali ke notifikasi</a>
  </div>
</section>

<div class="card">
  <form class="card-b book-form js-validate" method="post" action="<?= url('/notifikasi/pengaturan/simpan') ?>">
    <?= csrf_field() ?><input type="hidden" name="back" value="/notifikasi/pengaturan">

    <div class="sec-t">Preferensi Anda</div>
    <div class="field">
      <label for="npAlamat">Alamat email</label>
      <input type="email" id="npAlamat" name="email_alamat" value="<?= e($alamat) ?>" maxlength="120" autocomplete="email" placeholder="nama@contoh.com">
      <div class="hint">Dipakai untuk notifikasi email. Kosongkan bila tidak ingin menerima email.</div>
    </div>
    <div class="field">
      <label class="check"><input type="checkbox" name="inapp" value="1" <?= $inappOn ? 'checked' : '' ?>> Notifikasi dalam aplikasi</label>
    </div>
    <div class="field">
      <label class="check"><input type="checkbox" name="email" value="1" <?= $emailOn ? 'checked' : '' ?>> Kirim juga ke email</label>
    </div>

    <?php if ($isSuper): ?>
      <div class="sec-t">Email (SMTP)</div>
      <p class="hint">Konfigurasi server email untuk seluruh perpustakaan. Kosongkan <b>Host</b> untuk menonaktifkan pengiriman email.</p>
      <div class="grid-2">
        <div class="field"><label for="smtpHost">Host SMTP</label><input type="text" id="smtpHost" name="smtp_host" value="<?= e($smtp['host']) ?>" maxlength="120" autocomplete="off" placeholder="smtp.gmail.com"></div>
        <div class="field"><label for="smtpPort">Port</label><input type="number" id="smtpPort" name="smtp_port" value="<?= e($smtp['port']) ?>" min="1" max="65535" inputmode="numeric" placeholder="587"></div>
      </div>
      <div class="grid-2">
        <div class="field"><label for="smtpUser">Username SMTP</label><input type="text" id="smtpUser" name="smtp_user" value="<?= e($smtp['user']) ?>" maxlength="120" autocomplete="off"></div>
        <div class="field"><label for="smtpPass">Password SMTP</label><input type="password" id="smtpPass" name="smtp_pass" value="" maxlength="120" autocomplete="new-password" placeholder="Kosongkan untuk mempertahankan"><div class="hint">Tidak ditampilkan demi keamanan. Isi hanya bila ingin mengganti.</div></div>
      </div>
      <div class="field"><label for="smtpFrom">Alamat pengirim (From)</label><input type="email" id="smtpFrom" name="smtp_from" value="<?= e($smtp['from']) ?>" maxlength="120" autocomplete="off" placeholder="noreply@sekolah.sch.id"></div>
    <?php endif; ?>

    <div class="f-act" style="margin-top:1.2rem">
      <button class="btn" type="submit">Simpan pengaturan</button>
    </div>
  </form>
</div>