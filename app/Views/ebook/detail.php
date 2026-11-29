<?php
/** Variabel: $e */
$hue = ((int) $e['id'] * 47) % 360;
$uk  = (int) $e['ukuran'];
$ukTxt = $uk >= 1048576 ? number_format($uk / 1048576, 1) . ' MB' : ($uk >= 1024 ? number_format($uk / 1024, 0) . ' KB' : $uk . ' B');
?>
<div class="card">
  <div class="card-h">
    <h2 class="eb-judul"><?= e($e['judul']) ?></h2>
    <a class="btn btn-ghost btn-sm" href="<?= url('/ebook') ?>">← Kembali</a>
  </div>
  <div class="card-b">
    <div class="detail-wrap">
      <div class="cover detail-cover" style="--h:<?= $hue ?>" aria-hidden="true">
        <span class="ct"><?= e($e['judul']) ?></span>
        <span class="ca"><?= e($e['penulis']) ?></span>
      </div>
      <dl class="detail-list">
        <dt>Penulis</dt><dd><?= e($e['penulis']) ?></dd>
        <dt>Penerbit</dt><dd><?= e($e['penerbit'] ?: '-') ?></dd>
        <dt>Tahun</dt><dd><?= e($e['tahun'] ?: '-') ?></dd>
        <dt>Kategori</dt><dd><?= e($e['nama_kategori']) ?></dd>
        <dt>Kode</dt><dd><span class="mono"><?= e($e['kode_ebook']) ?></span></dd>
        <dt>Ukuran</dt><dd><?= e($ukTxt) ?></dd>
        <dt>Dibaca</dt><dd><?= (int) $e['jumlah_baca'] ?> kali</dd>
      </dl>
    </div>
    <?php if (!empty($e['deskripsi'])): ?>
      <div class="sec-t" style="margin-top:1.3rem">Deskripsi</div>
      <p class="muted" style="white-space:pre-line"><?= e($e['deskripsi']) ?></p>
    <?php endif; ?>
    <div class="head-actions" style="margin-top:1.3rem">
      <a class="btn" href="<?= url('/ebook/baca/' . (int) $e['id']) ?>">Baca Sekarang</a>
      <a class="btn btn-ghost" href="<?= url('/ebook') ?>">Kembali ke daftar</a>
    </div>
  </div>
</div>