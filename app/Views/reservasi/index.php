<?php
$label = [
    'menunggu' => ['Menunggu', 'b-warn'], 'tersedia' => ['Tersedia', 'b-ok'],
    'diambil' => ['Diambil', 'b-info'], 'batal' => ['Dibatalkan', 'b-gray'],
    'kedaluwarsa' => ['Kedaluwarsa', 'b-bad'],
];
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Antrean buku</p>
    <h2>Reservasi Saya</h2>
    <p class="muted">Reservasi buku yang sedang dipinjam semua. Anda masuk antrean dan akan diberi tahu saat buku tersedia.</p>
  </div>
  <div class="page-intro-actions"><a class="btn btn-ghost" href="<?= url('/katalog') ?>">Cari buku</a></div>
</section>

<div class="card">
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Buku</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$bl, $bc] = $label[$r['status']] ?? [$r['status'], 'b-gray']; ?>
      <tr>
        <td>
          <div class="book-cell">
            <?= cover_thumb($r) ?>
            <div><strong><?= e($r['judul']) ?></strong><br><small class="mono"><?= e($r['kode_buku']) ?></small></div>
          </div>
        </td>
        <td>
          <?php if ($r['status'] === 'menunggu'): ?>
            <span class="badge b-warn">Menunggu antrean #<?= (int) $r['di_depan'] + 1 ?></span>
          <?php elseif ($r['status'] === 'tersedia'): ?>
            <span class="badge b-ok">Tersedia</span><br><small>Ambil sebelum <?= e(tgl($r['expires_at'])) ?></small>
          <?php else: ?>
            <span class="badge <?= $bc ?>"><?= e($bl) ?></span>
          <?php endif; ?>
        </td>
        <td><?= e(tgl($r['created_at'])) ?></td>
        <td class="actions">
          <?php if (in_array($r['status'], ['menunggu', 'tersedia'], true)): ?>
          <form method="post" action="<?= url('/reservasi/batal') ?>" onsubmit="return confirm('Batalkan reservasi ini?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="/reservasi">
            <button class="btn btn-ghost btn-sm" type="submit">Batalkan</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="empty">Belum ada reservasi.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>