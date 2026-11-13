<div class="alert alert-info">Akun <strong>Superadmin</strong> memiliki akses penuh (termasuk pengaturan & log). Akun <strong>Admin</strong> adalah petugas perpustakaan yang mengelola buku, anggota, dan sirkulasi. Akun anggota dikelola di menu Data Anggota.</div>
<div class="card">
  <div class="card-h"><h2>Akun Superadmin & Admin</h2><button class="btn" data-open-modal="userModal">+ Tambah Akun</button></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $j = $r; unset($j['created_at']); $self = (int) $r['id'] === user()['id']; ?>
      <tr>
        <td><strong><?= e($r['nama']) ?></strong> <?= $self ? '<span class="badge b-info">Anda</span>' : '' ?></td>
        <td class="mono"><?= e($r['username']) ?></td>
        <td><span class="role role-<?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span></td>
        <td><span class="badge <?= $r['status'] === 'aktif' ? 'b-ok' : 'b-gray' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td><?= tgl($r['created_at']) ?></td>
        <td class="actions">
          <button class="btn btn-ghost btn-sm" data-open-modal="userModal" data-json="<?= e(json_encode($j)) ?>">Edit</button>
          <?php if (!$self): ?>
          <form method="post" action="<?= url('/users/hapus') ?>" data-confirm="Hapus akun &quot;<?= e($r['username']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="modal" id="userModal" role="dialog" aria-modal="true">
  <form class="modal-box js-validate" method="post" action="<?= url('/users/simpan') ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="modal-h"><h3 data-title-new="Tambah Akun" data-title-edit="Edit Akun">Tambah Akun</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <div class="field"><label>Nama lengkap *</label><input type="text" name="nama" required maxlength="100"></div>
      <div class="grid-2">
        <div class="field"><label>Username *</label><input type="text" name="username" required data-pattern="^[A-Za-z0-9_.]{4,30}$" data-msg="4-30 karakter: huruf, angka, titik, underscore."></div>
        <div class="field"><label>Role *</label><select name="role" required><option value="admin">Admin / Petugas</option><option value="superadmin">Superadmin</option></select></div>
      </div>
      <div class="grid-2">
        <div class="field"><label>Password <span data-show-new>*</span></label><input type="password" name="password" data-req-new required data-minlen="6" autocomplete="new-password"><div class="hint hidden" data-show-edit>Kosongkan bila tidak diganti.</div></div>
        <div class="field"><label>Status</label><select name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
      </div>
    </div>
    <div class="modal-f"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
  </form>
</div>
