<?php $u = user(); ?>
<div class="two-col" style="grid-template-columns:1fr 1fr;align-items:start">
  <div class="card">
    <div class="card-h"><h2>Informasi akun</h2></div>
    <div class="card-b">
      <dl class="detail-list">
        <dt>Nama</dt><dd><?= e($u['nama']) ?></dd>
        <dt>Username</dt><dd class="mono"><?= e($u['username']) ?></dd>
        <dt>Role</dt><dd><span class="role role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></dd>
        <?php if ($extra): ?>
        <dt>NIS</dt><dd><?= e($extra['nis']) ?></dd>
        <dt>Kelas</dt><dd><?= e($extra['kelas']) ?></dd>
        <dt>Telepon</dt><dd><?= e($extra['telepon'] ?: '-') ?></dd>
        <?php endif; ?>
      </dl>
      <?php if ($extra): ?><p style="margin-top:1rem"><a class="btn btn-ghost btn-sm" target="_blank" href="<?= url('/kartu') ?>">Lihat Kartu Anggota Digital</a></p><?php endif; ?>
      <?php if ($extra): ?><form method="post" action="<?= url('/profil/update') ?>" style="margin-top:1rem"><?= csrf_field() ?><div class="field"><label>Telepon</label><input name="telepon" value="<?= e($extra['telepon']) ?>" maxlength="20"></div><button class="btn btn-ghost btn-sm">Simpan profil</button></form><?php endif; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Ganti password</h2></div>
    <form class="card-b js-validate" method="post" action="<?= url('/profil/password') ?>">
      <?= csrf_field() ?>
      <div class="field"><label>Password lama *</label><input type="password" name="password_lama" required autocomplete="current-password"></div>
      <div class="field"><label>Password baru *</label><input type="password" name="password_baru" id="pb" required data-minlen="6" autocomplete="new-password"></div>
      <div class="field"><label>Ulangi password baru *</label><input type="password" name="password_ulang" required data-match="#pb" autocomplete="new-password"></div>
      <button class="btn" type="submit">Simpan Password</button>
    </form>
  </div>
</div>
