<?php
/** Variabel: $rows */
$size = static function ($b) {
    $b = (int) $b;
    if ($b >= 1048576) { return number_format($b / 1048576, 2) . ' MB'; }
    if ($b >= 1024) { return number_format($b / 1024, 1) . ' KB'; }
    return $b . ' B';
};
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Backup</p>
    <h2>Backup &amp; Restore</h2>
    <p class="muted">Cadangkan seluruh database ke berkas .sql, unduh, dan pulihkan bila diperlukan. Khusus superadmin.</p>
  </div>
  <div class="page-intro-actions">
    <form method="post" action="<?= url('/backup/buat') ?>">
      <?= csrf_field() ?><input type="hidden" name="back" value="/backup">
      <button class="btn" type="submit">Buat Backup Sekarang</button>
    </form>
  </div>
</section>

<div class="card">
  <div class="card-h"><h2>Riwayat backup</h2><span class="muted"><?= count($rows) ?> berkas</span></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Nama file</th><th>Ukuran</th><th>Pembuat</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="mono"><?= e($r['nama_file']) ?></span><?php if (!empty($r['keterangan'])): ?><br><small class="muted"><?= e($r['keterangan']) ?></small><?php endif; ?></td>
        <td><?= $size($r['ukuran']) ?></td>
        <td><?= e($r['pembuat']) ?></td>
        <td><?= e(tgl($r['created_at'])) ?></td>
        <td><span class="badge <?= $r['status'] === 'sukses' ? 'b-ok' : 'b-bad' ?>"><?= $r['status'] === 'sukses' ? 'Sukses' : 'Gagal' ?></span></td>
        <td class="actions">
          <?php if ($r['status'] === 'sukses'): ?><a class="btn btn-ghost btn-sm" href="<?= url('/backup/download/' . (int) $r['id']) ?>">Unduh</a><?php endif; ?>
          <form method="post" action="<?= url('/backup/hapus') ?>" data-confirm="Hapus backup &quot;<?= e($r['nama_file']) ?>&quot;? Berkas di server ikut dihapus.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="/backup">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada backup. Klik “Buat Backup Sekarang”.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card">
  <div class="card-h"><h2>Restore database</h2></div>
  <div class="card-b">
    <div class="notice" style="border-left:3px solid var(--danger);margin-bottom:1rem">
      <strong>Restore menimpa seluruh data.</strong>
      <p class="muted" style="margin:.2rem 0 0">Semua tabel diganti sesuai isi berkas backup. Backup pengaman dibuat otomatis sebelum restore. Hanya berkas .sql buatan sistem ini yang diterima (maks. 20 MB).</p>
    </div>
  </div>
  <form class="card-b book-form js-validate" id="restoreForm" method="post" action="<?= url('/backup/restore') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="back" value="/backup">
    <div class="field">
      <label id="mdRestoreLbl">Berkas backup (.sql) <span class="req" aria-hidden="true">*</span></label>
      <div class="cover-up">
        <input class="sr-only" type="file" id="md-restore-berkas" name="berkas" accept=".sql" required aria-labelledby="mdRestoreLbl" aria-describedby="mdRestoreHint">
        <label class="dropzone" id="mdRestoreDrop" for="md-restore-berkas">
          <span class="dz-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
          </span>
          <span class="dz-t"><strong id="mdRestoreMain">Pilih berkas .sql</strong> atau seret ke sini</span>
          <small id="mdRestoreHint">Hanya berkas .sql buatan sistem ini · maks. 20 MB</small>
        </label>
        <div class="cover-meta hidden" id="mdRestoreMeta"><span id="mdRestoreName"></span><button type="button" class="btn btn-ghost btn-sm" id="mdRestoreClear">Hapus berkas</button></div>
      </div>
    </div>
    <div class="field">
      <label class="check"><input type="checkbox" id="md-restore-konfirmasi" required> Saya paham restore menimpa SELURUH data dan tidak dapat dibatalkan.</label>
    </div>
    <div class="field">
      <label for="md-restore-kata">Ketik RESTORE untuk konfirmasi <span class="req" aria-hidden="true">*</span></label>
      <input type="text" id="md-restore-kata" name="kata" required pattern="RESTORE" placeholder="Ketik RESTORE" autocomplete="off">
      <div class="hint">Harus persis <b>RESTORE</b> (huruf besar).</div>
    </div>
    <div class="f-act"><button class="btn btn-danger" type="submit">Restore sekarang</button></div>
  </form>
</div>

<script>
  (function () {
    var f = document.getElementById('restoreForm');
    var kata = document.getElementById('md-restore-kata');
    var konf = document.getElementById('md-restore-konfirmasi');
    if (!f || !kata || !konf) { return; }
    f.addEventListener('submit', function (e) {
      if (kata.value !== 'RESTORE' || !konf.checked) {
        e.preventDefault();
        kata.focus();
        alert('Ketik RESTORE (huruf besar) dan centang konfirmasi untuk melanjutkan.');
      }
    });
  })();
</script>
<script>
  (function () {
    var input = document.getElementById('md-restore-berkas');
    var drop = document.getElementById('mdRestoreDrop');
    var main = document.getElementById('mdRestoreMain');
    var meta = document.getElementById('mdRestoreMeta');
    var name = document.getElementById('mdRestoreName');
    var clear = document.getElementById('mdRestoreClear');
    if (!input || !drop || !main || !meta || !name || !clear) { return; }
    function fmt(b) {
      b = Number(b) || 0;
      if (b >= 1048576) { return (b / 1048576).toFixed(1) + ' MB'; }
      if (b >= 1024) { return Math.round(b / 1024) + ' KB'; }
      return b + ' B';
    }
    function refresh() {
      var f = input.files && input.files[0];
      if (f) {
        name.textContent = f.name + ' · ' + fmt(f.size);
        meta.classList.remove('hidden');
        main.textContent = 'Ganti berkas';
      } else {
        name.textContent = '';
        meta.classList.add('hidden');
        main.textContent = 'Pilih berkas .sql';
      }
    }
    input.addEventListener('change', refresh);
    ['dragenter', 'dragover'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('drag'); });
    });
    drop.addEventListener('drop', function (e) {
      var dt = e.dataTransfer;
      if (!dt || !dt.files || !dt.files.length) { return; }
      if (/\.sql$/i.test(dt.files[0].name)) { input.files = dt.files; refresh(); }
    });
    clear.addEventListener('click', function () { input.value = ''; refresh(); });
    refresh();
  })();
</script>