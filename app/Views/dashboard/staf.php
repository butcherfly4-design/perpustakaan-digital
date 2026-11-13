<?php
$namaDepan = explode(' ', trim((string) (user()['nama'] ?? '')))[0] ?? '';
$jam  = (int) date('G');
$sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$menunggu = (int) $stat['menunggu'];
$telat    = (int) $stat['telat'];
$statusBadge = [
    'menunggu' => ['Menunggu', 'b-warn'], 'dipinjam' => ['Dipinjam', 'b-warn'],
    'menunggu_pengembalian' => ['Menunggu pengembalian', 'b-info'],
    'dikembalikan' => ['Dikembalikan', 'b-ok'], 'ditolak' => ['Ditolak', 'b-bad'],
];
$persenTersedia = (int) $buku['eks'] > 0 ? (int) round(((int) $buku['tersedia'] / (int) $buku['eks']) * 100) : 0;
?>
<section class="page-intro">
  <div>
    <p class="eyebrow"><?= e(tgl($today)) ?></p>
    <h2><?= e($sapa) ?><?= $namaDepan !== '' ? ', ' . e($namaDepan) : '' ?></h2>
    <p class="muted">Ringkasan aktivitas sirkulasi perpustakaan.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn" href="<?= url('/sirkulasi') ?>">+ Peminjaman baru</a>
    <a class="btn btn-ghost" href="<?= url('/buku') ?>">Kelola buku</a>
  </div>
</section>

<?php if ($menunggu > 0 || $telat > 0): ?>
<aside class="priority-card" role="status">
  <span class="priority-ico" aria-hidden="true">!</span>
  <div>
    <strong>Perlu tindakan</strong>
    <p>
      <?= $menunggu > 0 ? '<b>' . $menunggu . '</b> permintaan anggota menunggu diproses' : '' ?><?= ($menunggu > 0 && $telat > 0) ? ' dan ' : '' ?><?= $telat > 0 ? '<b>' . $telat . '</b> pinjaman terlambat belum dikembalikan' : '' ?>.
    </p>
  </div>
  <a class="btn btn-accent btn-sm" href="<?= url('/sirkulasi') ?>">Buka sirkulasi</a>
</aside>
<?php else: ?>
<aside class="priority-card is-ok" role="status">
  <span class="priority-ico" aria-hidden="true">✓</span>
  <div><strong>Semua terkendali</strong><p>Tidak ada permintaan yang menunggu dan tidak ada pinjaman terlambat.</p></div>
</aside>
<?php endif; ?>

<div class="stats">
  <div class="stat"><span>Judul buku</span><strong><?= number_format($buku['judul']) ?></strong><small><?= number_format($buku['tersedia']) ?> dari <?= number_format($buku['eks']) ?> eksemplar tersedia</small><div class="meter" role="img" aria-label="<?= $persenTersedia ?> persen eksemplar tersedia"><i style="width:<?= $persenTersedia ?>%"></i></div></div>
  <div class="stat" style="--c:var(--info)"><span>Anggota aktif</span><strong><?= $anggota ?></strong><small>siswa terdaftar</small></div>
  <div class="stat" style="--c:var(--accent)"><span>Sedang dipinjam</span><strong><?= $stat['aktif'] ?></strong><small>transaksi aktif</small></div>
  <div class="stat" style="--c:var(--danger)"><span>Terlambat</span><strong><?= $stat['telat'] ?></strong><small>belum dikembalikan</small></div>
  <div class="stat" style="--c:#7c3aed"><span>Denda belum dibayar</span><strong><?= rupiah($stat['unpaid']) ?></strong><small>tarif <?= rupiah($tarif) ?>/hari</small></div>
</div>

<div class="card"><div class="card-h"><h2>Permintaan anggota <span class="badge b-warn"><?= $stat['menunggu'] ?></span></h2><a href="<?= url('/sirkulasi') ?>">Sirkulasi</a></div><div class="table-wrap"><table class="tbl"><tbody>
<?php foreach ($pengajuan as $r): ?><tr><td><strong><?= e($r['nama']) ?></strong><br><small><?= e($r['judul']) ?></small></td><td><span class="badge b-warn"><?= e(ucwords(str_replace('_',' ', $r['status']))) ?></span></td><td class="actions"><?php if ($r['status'] === 'menunggu'): ?><form method="post" action="<?= url('/sirkulasi/setujui') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm">Setujui</button></form><form method="post" action="<?= url('/sirkulasi/tolak') ?>" data-confirm="Tolak pengajuan peminjaman ini?"> <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-ghost btn-sm">Tolak</button></form><?php else: ?><a class="btn btn-sm" href="<?= url('/sirkulasi') ?>">Konfirmasi kembali</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$pengajuan): ?><tr><td class="empty">Tidak ada permintaan yang menunggu.</td></tr><?php endif; ?></tbody></table></div></div>

<div class="two-col">
  <div class="card">
    <div class="card-h"><h2>Peminjaman 6 bulan terakhir</h2><span class="badge b-info"><?= array_sum($trend) ?> transaksi</span></div>
    <div class="card-b">
      <div class="bars" role="img" aria-label="Grafik jumlah peminjaman enam bulan terakhir">
        <?php $bi = 0; foreach ($trend as $ym => $n): ?>
          <div class="bar" style="--i:<?= $bi++ ?>" title="<?= e(bulan_tahun($ym)) ?>: <?= (int) $n ?> peminjaman"><b><?= $n ?></b><i style="height:<?= max(3, round($n / $maxT * 100)) ?>%"></i><span><?= e(substr(BULAN[(int) substr($ym, 5, 2)], 0, 3)) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Perlu ditagih</h2><a href="<?= url('/sirkulasi') ?>">Lihat semua</a></div>
    <div class="table-wrap">
    <table class="tbl">
      <tbody>
      <?php foreach ($overdue as $r): $t = hari_telat($r['tgl_jatuh_tempo'], $today); ?>
        <tr><td><strong><?= e($r['nama']) ?></strong> <small><?= e($r['kelas']) ?></small><br><small><?= e($r['judul']) ?></small></td>
            <td class="right"><span class="badge b-bad"><?= $t ?> hari</span><br><small><?= rupiah($t * $tarif) ?></small></td></tr>
      <?php endforeach; ?>
      <?php if (!$overdue): ?><tr><td class="empty">Tidak ada keterlambatan 🎉</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-h"><h2>Transaksi terbaru</h2><a href="<?= url('/riwayat') ?>">Semua riwayat</a></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Kode</th><th>Anggota</th><th>Buku</th><th>Tgl pinjam</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
      <tr><td class="mono"><?= e($r['kode_transaksi']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['judul']) ?></td><td><?= tgl($r['tgl_pinjam']) ?></td>
          <td><?php [$bl, $bc] = $statusBadge[$r['status']] ?? [ucwords(str_replace('_', ' ', (string) $r['status'])), 'b-gray']; ?><span class="badge <?= $bc ?>"><?= e($bl) ?></span></td></tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty">Belum ada transaksi tercatat.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
