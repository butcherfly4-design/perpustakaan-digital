<?php
/** Variabel: $sections (untuk, populer, rating, mirip, terbaru) */
$judulSection = [
    'untuk'   => 'Direkomendasikan untuk Anda',
    'populer' => 'Populer di Perpustakaan',
    'rating'  => 'Rating Tertinggi',
    'mirip'   => 'Mirip dengan Bacaan Terakhir',
    'terbaru' => 'Baru Ditambahkan',
];
$renderKartu = static function (array $b): void {
    ?>
    <div class="book" style="cursor:default">
      <?= cover_thumb($b, '') ?>
      <h3><a href="<?= url('/?q=' . urlencode($b['judul'])) ?>"><?= e($b['judul']) ?></a></h3>
      <div class="meta"><?= e($b['penulis']) ?> · <?= e($b['nama_kategori']) ?></div>
      <div class="foot">
        <?php if ((int) $b['stok'] > 0): ?><span class="badge b-ok">Tersedia (<?= (int) $b['stok'] ?>)</span>
        <?php else: ?><span class="badge b-warn">sedang dipinjam</span><?php endif; ?>
      </div>
      <p class="md-alasan muted"><?= e($b['alasan']) ?></p>
    </div>
    <?php
};
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Rekomendasi</p>
    <h2>Rekomendasi untuk Anda</h2>
    <p class="muted">Pilihan buku dari riwayat pinjam, wishlist, dan ulasan Anda — murni data perpustakaan, tanpa AI eksternal.</p>
  </div>
  <div class="page-intro-actions"><a class="btn btn-ghost" href="<?= url('/') ?>">Jelajahi E-Catalog</a></div>
</section>

<?php foreach ($judulSection as $key => $label): $rows = $sections[$key] ?? []; ?>
<div class="md-section">
  <div class="card">
    <div class="card-h"><h2><?= e($label) ?></h2><span class="badge b-gray"><?= count($rows) ?> buku</span></div>
    <div class="card-b">
      <?php if ($rows): ?>
        <div class="book-grid"><?php foreach ($rows as $b) { $renderKartu($b); } ?></div>
      <?php else: ?>
        <div class="empty">Belum ada rekomendasi untuk bagian ini.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>