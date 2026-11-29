<?php /** Variabel: $e */ ?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Pembaca E-Book</p>
    <h2 class="eb-judul"><?= e($e['judul']) ?></h2>
    <p class="muted"><?= e($e['penulis']) ?> · <?= e($e['nama_kategori']) ?></p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/ebook/detail/' . (int) $e['id']) ?>">Detail</a>
    <a class="btn btn-ghost" href="<?= url('/ebook/stream/' . (int) $e['id']) ?>" target="_blank" rel="noopener">Buka di tab baru</a>
  </div>
</section>

<div class="card">
  <div class="card-b" style="padding:.6rem">
    <iframe src="<?= url('/ebook/stream/' . (int) $e['id']) ?>" title="Pembaca PDF: <?= e($e['judul']) ?>" style="width:100%;height:78vh;border:0;border-radius:12px"></iframe>
    <p class="muted" style="margin:.6rem .4rem 0">Jika PDF tidak tampil di sini, <a href="<?= url('/ebook/stream/' . (int) $e['id']) ?>" target="_blank" rel="noopener">buka di tab baru</a>.</p>
  </div>
</div>