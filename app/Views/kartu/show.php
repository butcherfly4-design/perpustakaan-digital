  <div class="member-card">
    <div class="mc-h"><strong><?= e(setting('nama_perpus')) ?></strong><br><small><?= e(setting('nama_sekolah')) ?></small></div>
    <div class="mc-b">
      <dl>
        <dt>Nama</dt><dd><?= e($a['nama']) ?></dd>
        <dt>NIS</dt><dd><?= e($a['nis']) ?></dd>
        <dt>Kelas</dt><dd><?= e($a['kelas']) ?></dd>
        <dt>Status</dt><dd><?= e(ucfirst($a['status'])) ?></dd>
      </dl>
      <div class="barcode" aria-hidden="true"></div>
      <div class="mono" style="text-align:center;margin-top:.3rem;letter-spacing:.2em"><?= e($a['nis']) ?></div>
    </div>
  </div>
  <button class="btn no-print" onclick="window.print()">Cetak Kartu</button>
