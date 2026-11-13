<div class="card">
  <div class="card-h">
    <div>
      <h2 style="margin:0">Moderasi Ulasan</h2>
      <p class="muted" style="margin:.2rem 0 0">Kelola rating &amp; ulasan anggota. Sembunyikan ulasan yang tidak pantas tanpa menghapus riwayat.</p>
    </div>
    <div class="head-actions chips" role="group" aria-label="Filter status ulasan">
      <a class="chip<?= $status === '' ? ' on' : '' ?>" href="<?= url('/ulasan/admin') ?>">Semua</a>
      <a class="chip<?= $status === 'aktif' ? ' on' : '' ?>" href="<?= url('/ulasan/admin?status=aktif') ?>">Aktif</a>
      <a class="chip<?= $status === 'disembunyikan' ? ' on' : '' ?>" href="<?= url('/ulasan/admin?status=disembunyikan') ?>">Disembunyikan</a>
    </div>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Anggota</th><th>Buku</th><th>Rating</th><th>Komentar</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php $back = '/ulasan/admin' . ($status !== '' ? '?status=' . $status : ''); ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['nama']) ?></strong></td>
        <td><?= e($r['judul']) ?></td>
        <td><span class="md-stars-sm" aria-label="<?= (int) $r['rating'] ?> dari 5"><?= str_repeat('&#9733;', (int) $r['rating']) . str_repeat('&#9734;', 5 - (int) $r['rating']) ?></span></td>
        <td><?= $r['komentar'] !== null && $r['komentar'] !== '' ? e($r['komentar']) : '<span class="muted">—</span>' ?></td>
        <td><?= e(tgl($r['created_at'])) ?></td>
        <td><span class="badge <?= $r['status'] === 'aktif' ? 'b-ok' : 'b-gray' ?>"><?= e($r['status']) ?></span></td>
        <td class="actions">
          <?php if ($r['status'] === 'aktif'): ?>
          <form method="post" action="<?= url('/ulasan/moderasi') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="aksi" value="disembunyikan"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Sembunyikan</button>
          </form>
          <?php else: ?>
          <form method="post" action="<?= url('/ulasan/moderasi') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="aksi" value="aktif"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= url('/ulasan/moderasi') ?>" onsubmit="return confirm('Hapus ulasan ini secara permanen?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada ulasan.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= $pager ?>
</div>