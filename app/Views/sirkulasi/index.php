<div class="two-col" style="grid-template-columns:1fr 1.5fr;align-items:start">
  <div class="card">
    <div class="card-h"><h2>Peminjaman baru</h2></div>
    <form class="card-b js-validate" method="post" action="<?= url('/sirkulasi/pinjam') ?>" id="formPinjam" data-lama="<?= $lama ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="anggota_id" value=""><input type="hidden" name="buku_id" value="">
      <div class="field ac"><label for="anggotaIn">Anggota (nama / NIS) *</label>
        <input type="text" id="anggotaIn" class="ac-input" data-type="anggota" data-target="anggota_id" required autocomplete="off" placeholder="Ketik nama atau NIS…"></div>
      <div class="field ac"><label for="bukuIn">Buku (judul / kode) *</label>
        <input type="text" id="bukuIn" class="ac-input" data-type="buku" data-target="buku_id" required autocomplete="off" placeholder="Ketik judul atau kode buku…"></div>
      <div class="grid-2">
        <div class="field"><label for="tglP">Tanggal pinjam *</label><input type="date" id="tglP" name="tgl_pinjam" required value="<?= $today ?>" max="<?= $today ?>"></div>
        <div class="field"><label for="tglJ">Jatuh tempo (otomatis)</label><input type="text" id="tglJ" readonly></div>
      </div>
      <div class="field"><label for="cat">Catatan</label><input type="text" id="cat" name="catatan" maxlength="200"></div>
      <div class="hint" style="margin-bottom:1rem">Lama pinjam <?= $lama ?> hari · maks. <?= (int) setting('maks_pinjam') ?> buku per anggota · denda <?= rupiah($tarif) ?>/hari. Stok berkurang otomatis.</div>
      <button class="btn btn-block" type="submit">Simpan Peminjaman</button>
    </form>
  </div>

  <div class="card">
    <div class="card-h"><h2>Pinjaman aktif <span class="badge b-warn"><?= count($aktif) ?></span></h2>
      <input type="search" placeholder="Filter cepat…" data-filter-table="#tblAktif" style="max-width:220px"></div>
    <div class="table-wrap">
    <table class="tbl" id="tblAktif">
      <thead><tr><th>Anggota</th><th>Buku</th><th>Jatuh tempo</th><th class="right">Denda</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($aktif as $r):
          $t = hari_telat($r['tgl_jatuh_tempo'], $today);
          $d = $t * $tarif;
          $j = ['id' => $r['id'], 'kode' => $r['kode_transaksi'], 'nama' => $r['nama'], 'judul' => $r['judul'],
                'telat' => $t, 'denda' => rupiah($d), 'ada' => $d > 0 ? 1 : 0]; ?>
        <tr class="<?= $t ? 'row-late' : '' ?>">
          <td><strong><?= e($r['nama']) ?></strong><br><small><?= e($r['nis']) ?> · <?= e($r['kelas']) ?></small></td>
          <td><?= e($r['judul']) ?><br><small class="mono"><?= e($r['kode_transaksi']) ?></small></td>
          <td class="nowrap"><?= tgl($r['tgl_jatuh_tempo']) ?><br><?= $t ? '<span class="badge b-bad">Telat ' . $t . ' hari</span>' : '<span class="badge b-ok">Aman</span>' ?></td>
          <td class="right nowrap"><?= $d ? '<strong>' . rupiah($d) . '</strong>' : '-' ?></td>
          <td class="actions">
            <button class="btn btn-sm" data-open-modal="kembaliModal" data-json="<?= e(json_encode($j)) ?>">Kembalikan</button>
            <?php if (!$t && (int) $r['perpanjangan'] < $maksPerp): ?>
            <form method="post" action="<?= url('/sirkulasi/perpanjang') ?>" data-confirm="Perpanjang peminjaman ini <?= $lama ?> hari?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-ghost btn-sm" type="submit">Perpanjang</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$aktif): ?><tr><td colspan="5" class="empty">Tidak ada pinjaman aktif.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal" id="kembaliModal" role="dialog" aria-modal="true">
  <form class="modal-box" method="post" action="<?= url('/sirkulasi/kembali') ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="modal-h"><h3>Konfirmasi Pengembalian</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <dl class="detail-list">
        <dt>Kode</dt><dd><input type="text" name="kode" readonly style="border:0;padding:0;background:none"></dd>
        <dt>Anggota</dt><dd><input type="text" name="nama" readonly style="border:0;padding:0;background:none"></dd>
        <dt>Buku</dt><dd><input type="text" name="judul" readonly style="border:0;padding:0;background:none"></dd>
        <dt>Terlambat</dt><dd><input type="text" name="telat" readonly style="border:0;padding:0;background:none"> hari</dd>
        <dt>Denda</dt><dd><input type="text" name="denda" readonly style="border:0;padding:0;background:none;font-weight:800;font-size:18px"></dd>
      </dl>
      <label class="check hidden" id="lunasRow" style="margin-top:1rem"><input type="checkbox" name="lunas" value="1" checked> Denda dibayar sekarang (lunas)</label>
    </div>
    <div class="modal-f"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Proses Pengembalian</button></div>
  </form>
</div>

<script>
(function () {
  // Kalkulasi otomatis jatuh tempo
  const f = document.getElementById('formPinjam');
  const p = document.getElementById('tglP'), j = document.getElementById('tglJ');
  const lama = +f.dataset.lama;
  const fmt = (d) => d.toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'});
  function calc() {
    if (!p.value) { j.value = ''; return; }
    const d = new Date(p.value + 'T00:00:00'); d.setDate(d.getDate() + lama);
    j.value = fmt(d);
  }
  p.addEventListener('input', calc); calc();
  // Tampilkan opsi lunas hanya bila ada denda
  const km = document.getElementById('kembaliModal');
  new MutationObserver(() => {
    if (!km.classList.contains('open')) return;
    document.getElementById('lunasRow').classList.toggle('hidden', km.querySelector('[name=telat]').value === '0');
  }).observe(km, {attributes: true, attributeFilter: ['class']});
})();
</script>
