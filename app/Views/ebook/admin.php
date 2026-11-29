<?php
/** Variabel: $rows, $total, $q, $kategori, $maksMb, $pager */
$fmtUkuran = static function ($b): string {
    $b = (int) $b;
    if ($b >= 1048576) { return number_format($b / 1048576, 1) . ' MB'; }
    if ($b >= 1024) { return number_format($b / 1024, 0) . ' KB'; }
    return $b . ' B';
};
?>
<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/ebook/admin') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, kode…">
      <button class="btn btn-ghost" type="submit">Cari</button>
    </form>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= url('/ebook') ?>">Lihat katalog</a>
      <button class="btn" data-open-modal="ebookModal">+ Tambah E-Book</button>
    </div>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Kode</th><th>Judul / Penulis</th><th>Kategori</th><th>Ukuran</th><th>Dibaca</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="mono"><?= e($r['kode_ebook']) ?></span></td>
        <td><strong><?= e($r['judul']) ?></strong><br><small><?= e($r['penulis']) ?><?= $r['tahun'] ? ' · ' . e($r['tahun']) : '' ?></small></td>
        <td><?= e($r['nama_kategori']) ?></td>
        <td><?= e($fmtUkuran($r['ukuran'])) ?></td>
        <td><span class="badge b-info"><?= (int) $r['jumlah_baca'] ?>×</span></td>
        <td class="actions">
          <button class="btn btn-ghost btn-sm" data-open-modal="ebookModal" data-json="<?= e(json_encode([
              'id' => (int) $r['id'], 'kode' => $r['kode_ebook'], 'judul' => $r['judul'], 'penulis' => $r['penulis'],
              'penerbit' => $r['penerbit'], 'tahun' => $r['tahun'], 'kategori' => (int) $r['kategori_id'], 'deskripsi' => $r['deskripsi'],
          ], JSON_UNESCAPED_UNICODE)) ?>">Edit</button>
          <form method="post" action="<?= url('/ebook/hapus') ?>" data-confirm="Hapus e-book &quot;<?= e($r['judul']) ?>&quot; beserta berkas PDF-nya?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="/ebook/admin">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada e-book. Klik <b>+ Tambah E-Book</b> untuk mengunggah PDF pertama.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= $pager ?>
</div>

<div class="modal" id="ebookModal" role="dialog" aria-modal="true" aria-labelledby="ebookModalTitle">
  <form class="modal-box lg book-form js-validate" method="post" action="<?= url('/ebook/simpan') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value=""><input type="hidden" name="back" value="/ebook/admin">
    <div class="modal-h">
      <div class="modal-ttl">
        <h3 id="ebookModalTitle" data-title-new="Tambah E-Book" data-title-edit="Edit E-Book">Tambah E-Book</h3>
        <p>Unggah berkas PDF asli. Berkas disimpan aman di luar folder publik dan hanya bisa dibaca lewat aplikasi.</p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button>
    </div>

    <div class="modal-b">
      <div class="grid-2 grid-kat">
        <div class="field"><label for="ebKode">Kode e-book <span class="req" aria-hidden="true">*</span></label><input type="text" id="ebKode" name="kode" required autocomplete="off" data-pattern="^[A-Za-z0-9\-]{2,20}$" data-msg="Huruf/angka/minus, 2-20 karakter." placeholder="EB-001"></div>
        <div class="field"><label for="ebKat">Kategori <span class="req" aria-hidden="true">*</span></label>
          <select id="ebKat" name="kategori" required><option value="">Pilih kategori…</option>
            <?php foreach ($kategori as $k): ?><option value="<?= (int) $k['id'] ?>"><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
          </select></div>
      </div>
      <div class="field"><label for="ebJudul">Judul <span class="req" aria-hidden="true">*</span></label><input type="text" id="ebJudul" name="judul" required maxlength="200" autocomplete="off" placeholder="Judul lengkap e-book"></div>
      <div class="grid-2">
        <div class="field"><label for="ebPenulis">Penulis <span class="req" aria-hidden="true">*</span></label><input type="text" id="ebPenulis" name="penulis" required maxlength="120" autocomplete="off" placeholder="Nama penulis"></div>
        <div class="field"><label for="ebPenerbit">Penerbit</label><input type="text" id="ebPenerbit" name="penerbit" maxlength="120" autocomplete="off" placeholder="Nama penerbit"></div>
      </div>
      <div class="grid-2">
        <div class="field"><label for="ebTahun">Tahun terbit</label><input type="number" id="ebTahun" name="tahun" min="1900" max="<?= date('Y') + 1 ?>" inputmode="numeric" placeholder="<?= date('Y') ?>"></div>
        <div class="field"><label for="ebFile">Berkas PDF <span class="req" aria-hidden="true" data-show-new>*</span></label>
          <div class="cover-up">
            <input class="sr-only" type="file" id="ebFile" name="file_pdf" accept="application/pdf" data-req-new aria-describedby="ebFileHint">
            <label class="dropzone" id="ebDrop" for="ebFile">
              <span class="dz-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
              </span>
              <span class="dz-t"><strong id="ebDzMain">Pilih PDF</strong> atau seret ke sini</span>
              <small id="ebFileHint">Maks. <?= (int) $maksMb ?> MB.<span data-show-edit class="hidden"> Kosongkan jika tidak ingin mengganti PDF.</span></small>
            </label>
            <div class="cover-meta hidden" id="ebMeta"><span id="ebName"></span><button type="button" class="btn btn-ghost btn-sm" id="ebClear">Hapus berkas</button></div>
          </div>
        </div>
      </div>
      <div class="field"><label for="ebDesk">Deskripsi</label><textarea id="ebDesk" name="deskripsi" maxlength="1000" rows="4" placeholder="Ringkasan singkat isi e-book (opsional)"></textarea></div>
    </div>

    <div class="modal-f">
      <span class="f-note"><span class="req" aria-hidden="true">*</span> wajib diisi</span>
      <div class="f-act"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
    </div>
  </form>
</div>

<script>
  (function () {
    var modal = document.getElementById('ebookModal');
    var input = document.getElementById('ebFile');
    var drop = document.getElementById('ebDrop');
    var main = document.getElementById('ebDzMain');
    var meta = document.getElementById('ebMeta');
    var name = document.getElementById('ebName');
    var clear = document.getElementById('ebClear');
    if (!modal || !input || !drop || !main || !meta || !name || !clear) { return; }
    function fmt(b) {
      if (b >= 1048576) { return (b / 1048576).toFixed(1) + ' MB'; }
      if (b >= 1024) { return Math.round(b / 1024) + ' KB'; }
      return b + ' B';
    }
    function refresh() {
      var f = input.files && input.files[0];
      if (f) {
        name.textContent = f.name + ' · ' + fmt(f.size);
        meta.classList.remove('hidden');
        main.textContent = 'Ganti PDF';
      } else {
        meta.classList.add('hidden');
        name.textContent = '';
        main.textContent = 'Pilih PDF';
      }
    }
    input.addEventListener('change', refresh);
    ['dragenter', 'dragover'].forEach(function (t) {
      drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('drag'); });
    });
    ['dragleave', 'drop'].forEach(function (t) {
      drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('drag'); });
    });
    drop.addEventListener('drop', function (e) {
      var dt = e.dataTransfer;
      if (dt && dt.files && dt.files.length) {
        var f = dt.files[0];
        if (f.type === 'application/pdf' || /\.pdf$/i.test(f.name)) {
          input.files = dt.files;
          refresh();
        }
      }
    });
    clear.addEventListener('click', function () { input.value = ''; refresh(); });
    modal.addEventListener('modal:open', function () { input.value = ''; refresh(); });
    refresh();
  })();
</script>