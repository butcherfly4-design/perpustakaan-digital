<div class="card">
  <div class="card-h"><h2>Aktivitas terbaru</h2><small><?= $total ?> catatan</small></div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['waktu']))) ?></td>
        <td class="mono"><?= e($r['username'] ?? '-') ?></td>
        <td><span class="badge <?= $r['aksi'] === 'login_gagal' ? 'b-bad' : 'b-info' ?>"><?= e($r['aksi']) ?></span></td>
        <td><?= e($r['detail']) ?></td>
        <td class="mono muted"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= pager($total, $page, $per) ?>
</div>
