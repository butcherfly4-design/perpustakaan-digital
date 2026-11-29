<?php if (!empty($impor['sukses'])): ?>
<div class="card" style="margin-bottom:1.2rem">
  <div class="card-h"><h3 style="margin:0">Password awal anggota baru (<?= count($impor['sukses']) ?>)</h3></div>
  <div class="card-b">
    <div class="alert alert-info" role="alert">Simpan password berikut sekarang. Demi keamanan, password tidak ditampilkan lagi setelah halaman dimuat ulang.</div>
    <div class="table-wrap"><table class="tbl">
      <thead><tr><th>Nama</th><th>Username</th><th>Password awal</th></tr></thead>
      <tbody>
      <?php foreach ($impor['sukses'] as $s): ?>
        <tr><td><?= e($s['nama']) ?></td><td class="mono"><?= e($s['username']) ?></td><td class="mono"><strong><?= e($s['password']) ?></strong></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php endif; ?>
<?php if (!empty($impor['gagal'])): ?>
<div class="card" style="margin-bottom:1.2rem">
  <div class="card-h"><h3 style="margin:0">Baris dilewati (<?= count($impor['gagal']) ?>)</h3></div>
  <div class="card-b">
    <div class="table-wrap"><table class="tbl">
      <thead><tr><th>Baris</th><th>Data</th><th>Alasan</th></tr></thead>
      <tbody>
      <?php foreach ($impor['gagal'] as $g): ?>
        <tr><td><?= (int) $g['baris'] ?></td><td><?= e($g['identitas']) ?></td><td><?= e($g['alasan']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/anggota') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, NIS, kelas, username…">
      <button class="btn btn-ghost" type="submit">Cari</button>
    </form>
    <span style="display:flex;gap:.5rem">
      <button class="btn btn-ghost" data-open-modal="imporModal">⬆ Impor CSV</button>
      <button class="btn" data-open-modal="agModal">+ Tambah Anggota</button>
    </span>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Username</th><th>Pinjaman</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $j = $r; unset($j['aktif']); $j['password'] = ''; ?>
      <tr>
        <td class="mono"><?= e($r['nis']) ?></td>
        <td><strong><?= e($r['nama']) ?></strong><br><small><?= e($r['telepon'] ?: '-') ?></small></td>
        <td><?= e($r['kelas']) ?></td>
        <td class="mono"><?= e($r['username']) ?></td>
        <td><?= (int) $r['aktif'] ?> buku</td>
        <td><span class="badge <?= $r['status'] === 'aktif' ? 'b-ok' : 'b-gray' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" target="_blank" href="<?= url('/kartu/' . $r['id']) ?>">Kartu</a>
          <button class="btn btn-ghost btn-sm" data-open-modal="agModal" data-json="<?= e(json_encode($j)) ?>">Edit</button>
          <form method="post" action="<?= url('/anggota/hapus') ?>" data-confirm="Hapus anggota &quot;<?= e($r['nama']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada anggota.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= pager($total, $page, per_page(), ['q' => $q]) ?>
</div>

<div class="modal" id="agModal" role="dialog" aria-modal="true">
  <form class="modal-box lg js-validate" method="post" action="<?= url('/anggota/simpan') ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value=""><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="modal-h"><h3 data-title-new="Tambah Anggota" data-title-edit="Edit Anggota">Tambah Anggota</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <div class="grid-2">
        <div class="field"><label>NIS *</label><input type="text" name="nis" required maxlength="20" data-pattern="^[0-9A-Za-z]{3,20}$" data-msg="NIS 3-20 karakter huruf/angka."></div>
        <div class="field"><label>Nama lengkap *</label><input type="text" name="nama" required maxlength="100"></div>
      </div>
      <div class="grid-2">
        <div class="field"><label>Kelas *</label><input type="text" name="kelas" required maxlength="30" placeholder="XI PPLG 1"></div>
        <div class="field"><label>Telepon</label><input type="text" name="telepon" maxlength="20" data-pattern="^[0-9+\-\s]{6,20}$" data-msg="Nomor telepon tidak valid."></div>
      </div>
      <div class="grid-3">
        <div class="field"><label>Username *</label><input type="text" name="username" required data-pattern="^[A-Za-z0-9_.]{4,30}$" data-msg="4-30 karakter: huruf, angka, titik, underscore."></div>
        <div class="field"><label>Password <span data-show-new>*</span></label><input type="password" name="password" data-req-new required data-minlen="6" autocomplete="new-password"><div class="hint hidden" data-show-edit>Kosongkan bila tidak diganti.</div></div>
        <div class="field"><label>Status</label><select name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
      </div>
    </div>
    <div class="modal-f"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
  </form>
</div>

<div class="modal" id="imporModal" role="dialog" aria-modal="true" aria-labelledby="imporTitle">
  <form class="modal-box lg" method="post" action="<?= url('/anggota/import') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="modal-h"><h3 id="imporTitle">Impor Anggota dari CSV</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <p class="muted" style="margin-top:0">Unggah berkas CSV dengan kolom <strong>nama, nis, kelas, telepon, username</strong>. Baris pertama wajib berisi nama kolom. Ukuran maksimal 1 MB. Password awal dibuat acak untuk tiap anggota dan ditampilkan sekali setelah impor.</p>
      <div class="field">
        <label for="berkasImpor">Berkas CSV *</label>
        <input type="file" id="berkasImpor" name="berkas" accept=".csv,text/csv" required>
      </div>
      <p style="margin:.4rem 0 0"><a class="btn btn-ghost btn-sm" href="<?= url('/anggota/template') ?>">⬇ Unduh contoh template</a></p>
    </div>
    <div class="modal-f"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Impor</button></div>
  </form>
</div>
