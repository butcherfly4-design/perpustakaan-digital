<?php
$namaDepan = explode(' ', trim((string) (user()['nama'] ?? '')))[0] ?? '';
$jam  = (int) date('G');
$sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
?>
<section class="page-intro">
  <div>
    <p class="eyebrow"><?= e(tgl($today)) ?></p>
    <h2><?= e($sapa) ?><?= $namaDepan !== '' ? ', ' . e($namaDepan) : '' ?></h2>
    <p class="muted">Pantau pinjaman, status pengajuan, dan denda Anda di sini.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn" href="<?= url('/scan') ?>">Scan QR buku</a>
    <a class="btn btn-ghost" href="<?= url('/') ?>">Cari buku</a>
    <a class="btn btn-ghost" href="<?= url('/wishlist') ?>">Wishlist</a>
    <a class="btn btn-ghost" href="<?= url('/riwayat') ?>">Pinjaman saya</a>
  </div>
</section>

<?php if ($late > 0): ?>
<aside class="priority-card" role="status">
  <span class="priority-ico" aria-hidden="true">!</span>
  <div>
    <strong>Ada pinjaman terlambat</strong>
    <p><b><?= (int) $late ?></b> buku melewati jatuh tempo. Denda berjalan <b><?= e(rupiah($dendaBerjalan)) ?></b> — segera kembalikan ke petugas.</p>
  </div>
</aside>
<?php endif; ?>

<div class="stats">
  <div class="stat"><span>Sedang dipinjam</span><strong><?= count($aktif) ?></strong><small>maks. <?= (int) setting('maks_pinjam') ?> buku</small></div>
  <div class="stat" style="--c:var(--danger)"><span>Terlambat</span><strong><?= $late ?></strong><small>denda berjalan <?= rupiah($dendaBerjalan) ?></small></div>
  <div class="stat" style="--c:var(--accent)"><span>Denda belum dibayar</span><strong><?= rupiah($sum['denda_belum']) ?></strong><small>bayar ke petugas</small></div>
  <div class="stat" style="--c:var(--info)"><span>Total peminjaman</span><strong><?= (int) $sum['total'] ?></strong><small>sepanjang waktu</small></div>
</div>

<div class="two-col">
  <div class="card"><div class="card-h"><h2>Status pengajuan</h2><a href="<?= url('/riwayat') ?>">Riwayat</a></div><div class="card-b">
    <?php foreach ($pengajuan as $r): ?><p class="notice with-cover"><?= cover_thumb($r) ?><span><strong><?= e($r['judul']) ?></strong><br><small><?= e(ucwords(str_replace('_', ' ', $r['status']))) ?></small></span></p><?php endforeach; ?>
    <?php if (!$pengajuan): ?><p class="empty">Tidak ada pengajuan terbaru.</p><?php endif; ?>
  </div></div>
  <div class="card"><div class="card-h"><h2>Notifikasi <?= $notifikasiBelum ? '<span class="badge b-bad">' . $notifikasiBelum . '</span>' : '' ?></h2></div><div class="card-b">
    <?php foreach ($notifikasi as $n): ?><p class="notice<?= $n['dibaca_at'] ? '' : ' unread' ?>"><strong><?= e($n['judul']) ?></strong><br><small><?= e($n['pesan']) ?></small></p><?php endforeach; ?>
    <?php if (!$notifikasi): ?><p class="empty">Belum ada notifikasi.</p><?php endif; ?>
  </div></div>
</div>

<div class="card">
  <div class="card-h"><h2>Buku yang sedang saya pinjam</h2><a class="btn btn-ghost btn-sm" href="<?= url('/') ?>">Cari buku di E-Catalog</a></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Buku</th><th>Tgl pinjam</th><th>Jatuh tempo</th><th>Status</th><th class="right">Denda berjalan</th></tr></thead>
    <tbody>
    <?php foreach ($aktif as $r): $t = hari_telat($r['tgl_jatuh_tempo'], $today); ?>
      <tr class="<?= $t ? 'row-late' : '' ?>">
        <td><div class="book-cell"><?= cover_thumb($r) ?><div><strong><?= e($r['judul']) ?></strong><br><small class="mono"><?= e($r['kode_buku']) ?></small></div></div></td>
        <td><?= tgl($r['tgl_pinjam']) ?></td>
        <td><?= tgl($r['tgl_jatuh_tempo']) ?></td>
        <td><?= $t ? '<span class="badge b-bad">Terlambat ' . $t . ' hari</span>' : '<span class="badge b-ok">Aman · ' . hari_telat($today, $r['tgl_jatuh_tempo']) . ' hari lagi</span>' ?></td>
        <td class="right"><?= $t ? rupiah($t * $tarif) : '-' ?><br><?php if ($r['status'] === 'dipinjam'): ?><form method="post" action="<?= url('/peminjaman/kembali') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit">Ajukan kembali</button></form><?php else: ?><small>Menunggu konfirmasi</small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$aktif): ?><tr><td colspan="5" class="empty">Kamu tidak sedang meminjam buku.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
