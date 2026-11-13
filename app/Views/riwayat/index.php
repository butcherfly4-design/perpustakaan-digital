<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/riwayat') ?>">
      <input class="grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari <?= $isStaff ? 'anggota, ' : '' ?>judul, kode transaksi…">
      <select name="status">
        <option value="">Semua status</option>
        <option value="menunggu" <?= $f['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu persetujuan</option>
        <option value="dipinjam" <?= $f['status'] === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
        <option value="menunggu_pengembalian" <?= $f['status'] === 'menunggu_pengembalian' ? 'selected' : '' ?>>Menunggu pengembalian</option>
        <option value="ditolak" <?= $f['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
        <option value="dikembalikan" <?= $f['status'] === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
        <option value="denda" <?= $f['status'] === 'denda' ? 'selected' : '' ?>>Denda belum dibayar</option>
      </select>
      <input type="date" name="dari" value="<?= e($f['dari']) ?>" title="Dari tanggal pinjam">
      <input type="date" name="sampai" value="<?= e($f['sampai']) ?>" title="Sampai tanggal pinjam">
      <button class="btn btn-ghost" type="submit">Filter</button>
    </form>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Kode</th><?php if ($isStaff): ?><th>Anggota</th><?php endif; ?><th>Buku</th><th>Pinjam</th><th>Jatuh tempo</th><th>Kembali</th><th>Status</th><th class="right">Denda</th><?php if ($isStaff): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $late = $r['status'] === 'dipinjam' && $r['tgl_jatuh_tempo'] < $today; ?>
      <tr class="<?= $late ? 'row-late' : '' ?>">
        <td class="mono"><?= e($r['kode_transaksi']) ?></td>
        <?php if ($isStaff): ?><td><strong><?= e($r['nama']) ?></strong><br><small><?= e($r['nis']) ?></small></td><?php endif; ?>
        <td><div class="book-cell"><?= cover_thumb($r) ?><span><?= e($r['judul']) ?></span></div></td>
        <td class="nowrap"><?= tgl($r['tgl_pinjam']) ?></td>
        <td class="nowrap"><?= tgl($r['tgl_jatuh_tempo']) ?></td>
        <td class="nowrap"><?= tgl($r['tgl_kembali']) ?></td>
        <td><?php if ($r['status'] === 'menunggu'): ?><span class="badge b-warn">Menunggu persetujuan</span><?php elseif ($r['status'] === 'menunggu_pengembalian'): ?><span class="badge b-warn">Menunggu konfirmasi</span><?php elseif ($r['status'] === 'ditolak'): ?><span class="badge b-bad">Ditolak</span><?php elseif ($r['status'] === 'dipinjam'): ?><?= $late ? '<span class="badge b-bad">Terlambat</span>' : '<span class="badge b-warn">Dipinjam</span>' ?><?php else: ?><span class="badge b-ok">Dikembalikan</span><?php endif; ?></td>
        <td class="right nowrap">
          <?php if ($r['denda'] > 0): ?><?= rupiah($r['denda']) ?><br><?= $r['status_denda'] === 'lunas' ? '<span class="badge b-ok">Lunas</span>' : '<span class="badge b-bad">Belum bayar</span>' ?>
          <?php else: ?>-<?php endif; ?>
        </td>
        <?php if ($isStaff): ?>
        <td class="actions">
          <?php if ($r['status_denda'] === 'belum_bayar'): ?>
          <form method="post" action="<?= url('/sirkulasi/bayar') ?>" data-confirm="Tandai denda <?= e(rupiah($r['denda'])) ?> sebagai lunas?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-sm" type="submit">Bayar</button>
          </form>
          <?php endif; ?>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">Tidak ada transaksi.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= pager($total, $page, per_page(), ['q' => $f['q'], 'status' => $f['status'], 'dari' => $f['dari'], 'sampai' => $f['sampai']]) ?>
</div>
