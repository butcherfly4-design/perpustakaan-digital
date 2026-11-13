<?php
/** Variabel: $rows, $total, $bukuId, $pager */
$jenisLabel = [
    'rusak' => 'Rusak', 'hilang' => 'Hilang', 'perawatan' => 'Perawatan',
    'perbaikan' => 'Perbaikan', 'ditemukan' => 'Ditemukan', 'penyesuaian' => 'Penyesuaian',
];
$jenisBadge = [
    'rusak' => 'b-bad', 'hilang' => 'b-bad', 'perawatan' => 'b-warn',
    'perbaikan' => 'b-ok', 'ditemukan' => 'b-ok', 'penyesuaian' => 'b-info',
];
$judulBuku = $rows ? $rows[0]['judul'] : ('#' . $bukuId);
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Inventori</p>
    <h2>Riwayat Penyesuaian</h2>
    <p class="muted">Catatan setiap perubahan kondisi eksemplar: rusak, hilang, perawatan, perbaikan, ditemukan, dan opname.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/inventori') ?>">Kembali ke inventori</a>
  </div>
</section>

<div class="card">
  <div class="card-h">
    <h2><?= $bukuId > 0 ? 'Riwayat: ' . e($judulBuku) : 'Semua penyesuaian' ?></h2>
    <?php if ($bukuId > 0): ?><div class="head-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/inventori/riwayat') ?>">Tampilkan semua</a></div><?php endif; ?>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Tanggal</th><th>Buku</th><th>Jenis</th><th>Jumlah</th><th>Keterangan</th><th>Petugas</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $j = (string) $r['jenis']; ?>
      <tr>
        <td><?= e(tgl($r['created_at'])) ?></td>
        <td><strong><?= e($r['judul']) ?></strong><br><small class="mono"><?= e($r['kode_buku']) ?></small></td>
        <td><span class="badge <?= $jenisBadge[$j] ?? 'b-gray' ?>"><?= e($jenisLabel[$j] ?? $j) ?></span></td>
        <td><?= (int) $r['jumlah'] ?></td>
        <td><?= $r['keterangan'] !== null && $r['keterangan'] !== '' ? e($r['keterangan']) : '<span class="muted">—</span>' ?></td>
        <td><?= e($r['petugas']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada penyesuaian inventori.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= $pager ?>
</div>