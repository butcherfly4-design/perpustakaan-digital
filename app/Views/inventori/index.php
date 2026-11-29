<?php
/** Variabel: $rows, $total, $q, $kategori, $katAktif, $ringkasan, $menipis, $stokMin, $pager */
$cond = static fn($n, $cls = 'b-warn') => (int) $n > 0
    ? '<span class="badge ' . $cls . '">' . (int) $n . '</span>'
    : '<span class="muted">0</span>';
$kpi = [
    ['Total eksemplar', $ringkasan['total']],
    ['Tersedia', $ringkasan['tersedia']],
    ['Dipinjam', $ringkasan['dipinjam']],
    ['Rusak', $ringkasan['rusak']],
    ['Hilang', $ringkasan['hilang']],
    ['Perawatan', $ringkasan['perawatan']],
];
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Inventori</p>
    <h2>Inventori &amp; Kondisi Eksemplar</h2>
    <p class="muted">Pantau total, tersedia, dipinjam, rusak, hilang, dan perawatan. Setiap penyesuaian tercatat di riwayat.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/inventori/riwayat') ?>">Riwayat penyesuaian</a>
  </div>
</section>

<div class="md-kpi-grid md-kpi-center">
  <?php foreach ($kpi as $k): ?>
    <div class="card md-kpi"><span class="muted"><?= e($k[0]) ?></span><strong><?= number_format((int) $k[1]) ?></strong></div>
  <?php endforeach; ?>
</div>

<?php if ($menipis): ?>
<div class="card">
  <div class="card-h"><h2>Stok menipis</h2><span class="muted">Tersedia &le; <?= (int) $stokMin ?></span></div>
  <div class="card-b md-menipis">
    <div style="display:flex;flex-wrap:wrap;gap:.4rem">
      <?php foreach ($menipis as $m): ?>
        <span class="badge b-warn"><?= e($m['judul']) ?> &middot; <?= (int) $m['stok'] ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/inventori') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, kode…">
      <select name="kategori" onchange="this.form.submit()">
        <option value="0">Semua kategori</option>
        <?php foreach ($kategori as $k): ?><option value="<?= (int) $k['id'] ?>" <?= $katAktif === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-ghost" type="submit">Cari</button>
    </form>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Kode</th><th>Buku</th><th>Total</th><th>Tersedia</th><th>Dipinjam</th><th>Rusak</th><th>Hilang</th><th>Perawatan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="mono"><?= e($r['kode_buku']) ?></span></td>
        <td><strong><?= e($r['judul']) ?></strong><br><small><?= e($r['nama_kategori']) ?></small></td>
        <td><?= (int) $r['stok_total'] ?></td>
        <td><span class="badge <?= (int) $r['stok'] > 0 ? 'b-ok' : 'b-bad' ?>"><?= (int) $r['stok'] ?></span></td>
        <td><?= (int) $r['dipinjam'] ?></td>
        <td><?= $cond($r['stok_rusak']) ?></td>
        <td><?= $cond($r['stok_hilang'], 'b-bad') ?></td>
        <td><?= $cond($r['stok_perawatan']) ?></td>
        <td class="actions">
          <button class="btn btn-ghost btn-sm" data-open-modal="invModal" data-json="<?= e(json_encode([
              'buku_id' => (int) $r['id'], 'judul' => $r['judul'],
          ], JSON_UNESCAPED_UNICODE)) ?>">Sesuaikan</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">Tidak ada buku yang cocok.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= $pager ?>
</div>

<div class="modal" id="invModal" role="dialog" aria-modal="true" aria-labelledby="invModalTitle">
  <form class="modal-box book-form js-validate" method="post" action="<?= url('/inventori/sesuaikan') ?>">
    <?= csrf_field() ?><input type="hidden" name="buku_id" value=""><input type="hidden" name="back" value="/inventori">
    <div class="modal-h">
      <div class="modal-ttl">
        <h3 id="invModalTitle">Sesuaikan inventori</h3>
        <p id="invBukuLabel" class="muted"></p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button>
    </div>

    <div class="modal-b">
      <div class="field"><label for="invJenis">Jenis penyesuaian <span class="req" aria-hidden="true">*</span></label>
        <select id="invJenis" name="jenis" required>
          <option value="rusak">Rusak</option>
          <option value="hilang">Hilang</option>
          <option value="perawatan">Perawatan</option>
          <option value="perbaikan">Perbaikan (dari rusak)</option>
          <option value="ditemukan">Ditemukan (dari hilang)</option>
          <option value="penyesuaian">Penyesuaian (opname)</option>
        </select>
      </div>
      <div class="field"><label for="invJumlah">Jumlah <span class="req" aria-hidden="true">*</span></label>
        <input type="number" id="invJumlah" name="jumlah" min="1" max="9999" inputmode="numeric" value="1" required>
        <div class="hint">Untuk <b>Penyesuaian</b>, isi jumlah = total eksemplar hasil opname (bukan selisih).</div>
      </div>
      <div class="field"><label for="invKet">Keterangan</label>
        <input type="text" id="invKet" name="keterangan" maxlength="200" autocomplete="off" placeholder="Alasan / catatan (opsional)">
      </div>
    </div>

    <div class="modal-f">
      <span class="f-note"><span class="req" aria-hidden="true">*</span> wajib diisi</span>
      <div class="f-act"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
    </div>
  </form>
</div>

<script>
  (function () {
    var m = document.getElementById('invModal');
    var lbl = document.getElementById('invBukuLabel');
    if (m && lbl) {
      m.addEventListener('modal:open', function (e) {
        lbl.textContent = (e.detail && e.detail.judul) ? e.detail.judul : '';
      });
    }
  })();
</script>