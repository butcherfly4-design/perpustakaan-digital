<?php /** Variabel: $rows, $total, $page, $per, $q, $kat, $cats. QR digambar oleh public/assets/js/qr-label.js */ ?>
<div class="card no-print">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/buku/qr') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, kode…">
      <select name="kat" onchange="this.form.submit()">
        <option value="0">Semua kategori</option>
        <?php foreach ($cats as $k): ?><option value="<?= $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-ghost" type="submit">Terapkan</button>
    </form>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= url('/buku') ?>">Kembali</a>
      <button class="btn" type="button" onclick="window.print()">Cetak label</button>
    </div>
  </div>
  <div class="card-b">
    <div class="field" style="margin-bottom:.4rem">
      <label for="qrBase">Alamat server yang dikodekan di QR</label>
      <div class="toolbar">
        <input class="grow" type="text" id="qrBase" inputmode="url" autocomplete="off" spellcheck="false" aria-describedby="qrHint">
        <button class="btn btn-ghost btn-sm" type="button" id="qrBaseReset">Pakai alamat saat ini</button>
      </div>
      <div class="hint" id="qrHint">Isi QR: <span class="mono" id="qrSample">-</span></div>
      <div class="field-error hidden" id="qrWarn" role="alert"></div>
    </div>
    <p class="hint">Menampilkan <?= count($rows) ?> dari <?= (int) $total ?> buku (maks. <?= (int) $per ?> label per halaman). Pastikan alamat di atas bisa dibuka dari HP anggota (jaringan yang sama atau domain publik).</p>
  </div>
</div>

<div class="qr-sheet">
<?php foreach ($rows as $r): ?>
  <figure class="qr-label" data-kode="<?= e($r['kode_buku']) ?>">
    <div class="qr-img"></div>
    <figcaption>
      <strong><?= e($r['judul']) ?></strong>
      <span class="mono"><?= e($r['kode_buku']) ?> · Rak <?= e($r['kode_rak']) ?></span>
    </figcaption>
  </figure>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="empty">Tidak ada buku yang cocok.</p><?php endif; ?>
</div>

<?= pager((int) $total, (int) $page, (int) $per, ['q' => $q, 'kat' => $kat]) ?>
