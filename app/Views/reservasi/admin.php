<?php
$label = [
    'menunggu' => ['Menunggu', 'b-warn'], 'tersedia' => ['Tersedia', 'b-ok'],
    'diambil' => ['Diambil', 'b-info'], 'batal' => ['Dibatalkan', 'b-gray'],
    'kedaluwarsa' => ['Kedaluwarsa', 'b-bad'],
];
$back = '/reservasi/admin' . ($status !== '' ? '?status=' . $status : '');
?>
<div class="card">
  <div class="card-h">
    <div>
      <h2 style="margin:0">Reservasi Buku</h2>
      <p class="muted" style="margin:.2rem 0 0">Antrean first-come-first-served. Saat stok kembali, pengantri terdepan otomatis menjadi &ldquo;tersedia&rdquo;.</p>
    </div>
    <div class="head-actions chips" role="group" aria-label="Filter status reservasi">
      <a class="chip<?= $status === '' ? ' on' : '' ?>" href="<?= url('/reservasi/admin') ?>">Semua</a>
      <?php foreach (['menunggu', 'tersedia', 'diambil', 'batal', 'kedaluwarsa'] as $s): ?>
        <a class="chip<?= $status === $s ? ' on' : '' ?>" href="<?= url('/reservasi/admin?status=' . $s) ?>"><?= e(ucfirst($s)) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Anggota</th><th>Buku</th><th>Status</th><th>Dibuat</th><th>Ambil s/d</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$bl, $bc] = $label[$r['status']] ?? [$r['status'], 'b-gray']; ?>
      <tr>
        <td><strong><?= e($r['nama']) ?></strong><br><small><?= e($r['kelas']) ?> · <span class="mono"><?= e($r['nis']) ?></span></small></td>
        <td><?= e($r['judul']) ?><br><small class="mono"><?= e($r['kode_buku']) ?></small> · stok <b><?= (int) $r['stok'] ?></b></td>
        <td><span class="badge <?= $bc ?>"><?= e($bl) ?></span></td>
        <td><?= e(tgl($r['created_at'])) ?></td>
        <td><?= $r['expires_at'] ? e(tgl($r['expires_at'])) : '<span class="muted">—</span>' ?></td>
        <td class="actions">
          <?php if ($r['status'] === 'tersedia'): ?>
          <form method="post" action="<?= url('/reservasi/diambil') ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-sm" type="submit">Tandai diambil</button>
          </form>
          <?php endif; ?>
          <?php if (in_array($r['status'], ['menunggu', 'tersedia'], true)): ?>
          <form method="post" action="<?= url('/reservasi/kedaluwarsa') ?>" onsubmit="return confirm('Tandai reservasi ini kedaluwarsa?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Kedaluwarsa</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada reservasi.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>