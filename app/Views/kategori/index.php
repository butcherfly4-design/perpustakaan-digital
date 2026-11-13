<div class="card">
  <div class="card-h"><h2>Daftar Kategori & Rak</h2><button class="btn" data-open-modal="katModal">+ Tambah Kategori</button></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Rak</th><th>Kategori</th><th>Keterangan</th><th>Judul</th><th>Eksemplar</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="badge b-info">Rak <?= e($r['kode_rak']) ?></span></td>
        <td><strong><?= e($r['nama_kategori']) ?></strong></td>
        <td class="muted"><?= e($r['keterangan'] ?: '-') ?></td>
        <td><?= (int) $r['judul'] ?></td>
        <td><?= (int) $r['eks'] ?></td>
        <td class="actions">
          <button class="btn btn-ghost btn-sm" data-open-modal="katModal" data-json="<?= e(json_encode($r)) ?>">Edit</button>
          <form method="post" action="<?= url('/kategori/hapus') ?>" data-confirm="Hapus kategori &quot;<?= e($r['nama_kategori']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada kategori.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="modal" id="katModal" role="dialog" aria-modal="true">
  <form class="modal-box js-validate" method="post" action="<?= url('/kategori/simpan') ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="modal-h"><h3 data-title-new="Tambah Kategori" data-title-edit="Edit Kategori">Tambah Kategori</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <div class="field"><label>Nama Kategori *</label><input type="text" name="nama_kategori" required maxlength="80"></div>
      <div class="field"><label>Kode Rak *</label><input type="text" name="kode_rak" required maxlength="10" data-pattern="^[A-Za-z0-9\-]{1,10}$" data-msg="Huruf/angka, maks. 10 karakter." placeholder="G"></div>
      <div class="field"><label>Keterangan</label><input type="text" name="keterangan" maxlength="200"></div>
    </div>
    <div class="modal-f"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
  </form>
</div>
