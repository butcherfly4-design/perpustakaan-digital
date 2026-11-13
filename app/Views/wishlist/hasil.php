<?php
/** Variabel: $buku, $inWishlist, $statusPinjam, $back */
$stok = (int) $buku['stok'];
$statusLabel = [
    'menunggu'              => 'Pengajuan Anda sedang menunggu persetujuan petugas.',
    'dipinjam'              => 'Anda sedang meminjam buku ini.',
    'menunggu_pengembalian' => 'Pengembalian buku ini menunggu konfirmasi petugas.',
];
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Hasil scan</p>
    <h2><?= e($buku['judul']) ?></h2>
    <p class="muted"><?= e($buku['penulis']) ?> · <span class="mono"><?= e($buku['kode_buku']) ?></span></p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/scan') ?>">Scan buku lain</a>
    <a class="btn btn-ghost" href="<?= url('/wishlist') ?>">Wishlist saya</a>
  </div>
</section>

<div class="card">
  <div class="card-b scan-book">
    <?= cover_thumb($buku + ['buku_id' => $buku['id']], 'scan-cover') ?>
    <div class="scan-book-info">
      <dl class="detail-list">
        <dt>Penerbit</dt><dd><?= e($buku['penerbit'] ?: '-') ?></dd>
        <dt>Tahun</dt><dd><?= e($buku['tahun'] ?: '-') ?></dd>
        <dt>Kategori</dt><dd><?= e($buku['nama_kategori']) ?></dd>
        <dt>Lokasi rak</dt><dd>Rak <?= e($buku['kode_rak']) ?></dd>
        <dt>Ketersediaan</dt>
        <dd><span class="badge <?= $stok > 0 ? 'b-ok' : 'b-bad' ?>"><?= $stok > 0 ? $stok . ' dari ' . (int) $buku['stok_total'] . ' eksemplar tersedia' : 'Semua eksemplar sedang dipinjam' ?></span></dd>
        <?php if (!empty($buku['deskripsi'])): ?><dt>Sinopsis</dt><dd><?= e($buku['deskripsi']) ?></dd><?php endif; ?>
      </dl>

      <?php if ($statusPinjam): ?>
        <p class="notice"><?= e($statusLabel[$statusPinjam] ?? '') ?></p>
      <?php endif; ?>

      <div class="scan-cta">
        <?php if (!$statusPinjam): ?>
        <form method="post" action="<?= url('/peminjaman/ajukan') ?>">
          <?= csrf_field() ?><input type="hidden" name="buku_id" value="<?= (int) $buku['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
          <button class="btn" type="submit"<?= $stok < 1 ? ' disabled' : '' ?>><?= $stok > 0 ? 'Ajukan peminjaman' : 'Stok habis' ?></button>
        </form>
        <?php endif; ?>
        <form method="post" action="<?= url($inWishlist ? '/wishlist/hapus' : '/wishlist/tambah') ?>">
          <?= csrf_field() ?><input type="hidden" name="buku_id" value="<?= (int) $buku['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
          <button class="btn btn-ghost" type="submit"><?= $inWishlist ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?></button>
        </form>
      </div>
    </div>
  </div>
</div>
