<?php
/** Variabel: $rows (wishlist anggota), $maks */
$statusLabel = [
    'menunggu'              => 'Menunggu persetujuan',
    'dipinjam'              => 'Sedang dipinjam',
    'menunggu_pengembalian' => 'Menunggu pengembalian',
];
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Wishlist</p>
    <h2>Buku yang ingin saya pinjam</h2>
    <p class="muted">Simpan buku dari E-Catalog atau dengan memindai QR-nya, lalu ajukan peminjaman kapan pun siap. Terisi <?= count($rows) ?> dari <?= (int) $maks ?> buku.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn" href="<?= url('/scan') ?>">Scan QR buku</a>
    <a class="btn btn-ghost" href="<?= url('/') ?>">Cari di E-Catalog</a>
  </div>
</section>

<div class="card">
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Buku</th><th>Kategori / Rak</th><th>Ketersediaan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $stok = (int) $r['stok']; ?>
      <tr>
        <td>
          <div class="book-cell">
            <?= cover_thumb($r) ?>
            <div><strong><?= e($r['judul']) ?></strong><br><small><?= e($r['penulis']) ?> · <span class="mono"><?= e($r['kode_buku']) ?></span></small></div>
          </div>
        </td>
        <td><?= e($r['nama_kategori']) ?> <span class="badge b-gray">Rak <?= e($r['kode_rak']) ?></span></td>
        <td>
          <?php if ($r['status_pinjam']): ?>
            <span class="badge b-warn"><?= e($statusLabel[$r['status_pinjam']] ?? $r['status_pinjam']) ?></span>
          <?php else: ?>
            <span class="badge <?= $stok > 0 ? 'b-ok' : 'b-bad' ?>"><?= $stok > 0 ? 'Tersedia ' . $stok . '/' . (int) $r['stok_total'] : 'Sedang dipinjam orang lain' ?></span>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if (!$r['status_pinjam']): ?>
          <form method="post" action="<?= url('/peminjaman/ajukan') ?>">
            <?= csrf_field() ?><input type="hidden" name="buku_id" value="<?= (int) $r['buku_id'] ?>"><input type="hidden" name="back" value="/wishlist">
            <button class="btn btn-sm" type="submit"<?= $stok < 1 ? ' disabled' : '' ?>>Ajukan peminjaman</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= url('/wishlist/hapus') ?>">
            <?= csrf_field() ?><input type="hidden" name="buku_id" value="<?= (int) $r['buku_id'] ?>"><input type="hidden" name="back" value="/wishlist">
            <button class="btn btn-ghost btn-sm" type="submit" aria-label="Hapus <?= e($r['judul']) ?> dari wishlist">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="4" class="empty">Wishlist masih kosong. Pindai QR di buku atau tekan <b>Simpan ke Wishlist</b> pada detail buku di E-Catalog.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
