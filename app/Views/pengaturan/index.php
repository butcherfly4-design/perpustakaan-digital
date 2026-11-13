<div class="card" style="max-width:720px">
  <div class="card-h"><h2>Aturan Sirkulasi & Identitas</h2></div>
  <form class="card-b js-validate" method="post" action="<?= url('/pengaturan/simpan') ?>">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div class="field"><label>Nama sekolah *</label><input type="text" name="nama_sekolah" required value="<?= e(setting('nama_sekolah')) ?>"></div>
      <div class="field"><label>Nama perpustakaan *</label><input type="text" name="nama_perpus" required value="<?= e(setting('nama_perpus')) ?>"></div>
    </div>
    <div class="grid-2">
      <div class="field"><label>Denda per hari (Rp) *</label><input type="number" name="denda_per_hari" required min="0" max="1000000" value="<?= e(setting('denda_per_hari')) ?>"><div class="hint">Dikalikan jumlah hari terlambat saat buku dikembalikan.</div></div>
      <div class="field"><label>Lama peminjaman (hari) *</label><input type="number" name="lama_pinjam" required min="1" max="90" value="<?= e(setting('lama_pinjam')) ?>"></div>
    </div>
    <div class="grid-2">
      <div class="field"><label>Maks. buku dipinjam sekaligus *</label><input type="number" name="maks_pinjam" required min="1" max="20" value="<?= e(setting('maks_pinjam')) ?>"></div>
      <div class="field"><label>Maks. perpanjangan (kali) *</label><input type="number" name="maks_perpanjang" required min="0" max="5" value="<?= e(setting('maks_perpanjang')) ?>"></div>
    </div>
    <button class="btn" type="submit">Simpan Pengaturan</button>
  </form>
</div>
