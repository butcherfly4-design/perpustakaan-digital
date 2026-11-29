<div class="card no-print" style="margin-bottom:1.2rem">
  <form class="card-b toolbar" method="get" action="<?= url('/laporan') ?>">
    <label style="margin:0">Periode</label>
    <input type="date" name="dari" value="<?= e($dari) ?>" required>
    <span>s/d</span>
    <input type="date" name="sampai" value="<?= e($sampai) ?>" required max="<?= $today ?>">
    <button class="btn" type="submit">Tampilkan</button>
    <button class="btn btn-ghost" type="submit" formaction="<?= url('/laporan/csv') ?>">⬇ Ekspor CSV</button>
    <button class="btn btn-ghost" type="button" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
  </form>
</div>

<div class="print-head">
  <h2><?= e(strtoupper(setting('nama_sekolah'))) ?></h2>
  <div><strong>LAPORAN SIRKULASI <?= e(strtoupper(setting('nama_perpus'))) ?></strong></div>
  <div>Periode: <?= tgl($dari) ?> s/d <?= tgl($sampai) ?></div>
</div>

<div class="stats">
  <div class="stat"><span>Total transaksi</span><strong><?= (int) $ringkasan['total'] ?></strong><small><?= (int) $ringkasan['kembali'] ?> kembali · <?= (int) $ringkasan['aktif'] ?> masih dipinjam</small></div>
  <div class="stat" style="--c:var(--accent)"><span>Total denda tercatat</span><strong><?= rupiah($ringkasan['denda']) ?></strong><small>dari pengembalian terlambat</small></div>
  <div class="stat" style="--c:var(--ok)"><span>Denda lunas</span><strong><?= rupiah($ringkasan['lunas']) ?></strong></div>
  <div class="stat" style="--c:var(--danger)"><span>Denda belum dibayar</span><strong><?= rupiah($ringkasan['belum']) ?></strong></div>
</div>

<h2 class="sec-title">Rekap Bulanan</h2>
<div class="card"><div class="table-wrap">
<table class="tbl">
  <thead><tr><th>Bulan</th><th class="right">Transaksi</th><th class="right">Dikembalikan</th><th class="right">Masih dipinjam</th><th class="right">Terlambat</th><th class="right">Denda</th></tr></thead>
  <tbody>
  <?php foreach ($bulanan as $r): ?>
    <tr><td><strong><?= e(bulan_tahun($r['ym'])) ?></strong></td><td class="right"><?= (int) $r['total'] ?></td><td class="right"><?= (int) $r['kembali'] ?></td>
        <td class="right"><?= (int) $r['aktif'] ?></td><td class="right"><?= (int) $r['telat'] ?></td><td class="right"><?= rupiah($r['denda']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$bulanan): ?><tr><td colspan="6" class="empty">Tidak ada data pada periode ini.</td></tr>
  <?php else: ?>
    <tr style="font-weight:800;background:#f8fafc"><td>Total</td><td class="right"><?= (int) $ringkasan['total'] ?></td><td class="right"><?= (int) $ringkasan['kembali'] ?></td><td class="right"><?= (int) $ringkasan['aktif'] ?></td>
      <td class="right"><?= array_sum(array_column($bulanan, 'telat')) ?></td><td class="right"><?= rupiah($ringkasan['denda']) ?></td></tr>
  <?php endif; ?>
  </tbody>
</table></div></div>

<div class="two-col" style="margin-top:0">
  <div>
    <h2 class="sec-title">Buku Paling Sering Dipinjam</h2>
    <div class="card"><div class="table-wrap"><table class="tbl">
      <thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th class="right">Dipinjam</th></tr></thead><tbody>
      <?php foreach ($top as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['judul']) ?></td><td><?= e($r['nama_kategori']) ?></td><td class="right"><?= (int) $r['n'] ?>×</td></tr><?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="4" class="empty">-</td></tr><?php endif; ?>
    </tbody></table></div></div>
  </div>
  <div>
    <h2 class="sec-title">Anggota dengan Denda Terbanyak</h2>
    <div class="card"><div class="table-wrap"><table class="tbl">
      <thead><tr><th>Anggota</th><th>Kelas</th><th class="right">Denda</th></tr></thead><tbody>
      <?php foreach ($topDenda as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= e($r['kelas']) ?></td><td class="right"><?= rupiah($r['denda']) ?></td></tr><?php endforeach; ?>
      <?php if (!$topDenda): ?><tr><td colspan="3" class="empty">-</td></tr><?php endif; ?>
    </tbody></table></div></div>
  </div>
</div>

<h2 class="sec-title">Rincian Transaksi</h2>
<div class="card"><div class="table-wrap">
<table class="tbl">
  <thead><tr><th>Kode</th><th>Anggota</th><th>Buku</th><th>Pinjam</th><th>Kembali</th><th class="right">Telat</th><th class="right">Denda</th></tr></thead>
  <tbody>
  <?php foreach ($detail as $r): ?>
    <tr><td class="mono"><?= e($r['kode_transaksi']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['judul']) ?></td><td class="nowrap"><?= tgl($r['tgl_pinjam']) ?></td>
        <td class="nowrap"><?= $r['tgl_kembali'] ? tgl($r['tgl_kembali']) : '<em>belum</em>' ?></td>
        <td class="right"><?= $r['hari_telat'] ? (int) $r['hari_telat'] . ' hr' : '-' ?></td><td class="right"><?= $r['denda'] ? rupiah($r['denda']) : '-' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$detail): ?><tr><td colspan="7" class="empty">Tidak ada transaksi.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<p class="muted no-print" style="font-size:12.5px">Catatan: laporan dikelompokkan berdasarkan tanggal peminjaman. Denda hanya mencakup pengembalian yang sudah diproses.</p>

<div class="print-sign"><div>
  <?= tgl($today) ?><br>Petugas Perpustakaan,<br><br><br><br><strong><u><?= e(user()['nama']) ?></u></strong>
</div></div>
