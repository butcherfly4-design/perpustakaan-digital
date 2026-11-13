<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/buku') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, kode…">
      <select name="kat" onchange="this.form.submit()">
        <option value="0">Semua kategori</option>
        <?php foreach ($cats as $k): ?><option value="<?= $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-ghost" type="submit">Cari</button>
    </form>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= url('/buku/qr') ?>">Cetak Label QR</a>
      <button class="btn" data-open-modal="bukuModal">+ Tambah Buku</button>
    </div>
  </div>
  <div class="table-wrap">
  <table class="tbl">
    <thead><tr><th>Buku</th><th>Kategori / Rak</th><th>Tahun</th><th>Stok</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <div class="book-cell">
            <?= cover_thumb($r) ?>
            <div><strong><?= e($r['judul']) ?></strong><br><small><?= e($r['penulis']) ?> · <span class="mono"><?= e($r['kode_buku']) ?></span></small></div>
          </div>
        </td>
        <td><?= e($r['nama_kategori']) ?> <span class="badge b-gray">Rak <?= e($r['kode_rak']) ?></span></td>
        <td><?= e($r['tahun'] ?: '-') ?></td>
        <td><span class="badge <?= $r['stok'] > 0 ? 'b-ok' : 'b-bad' ?>"><?= (int) $r['stok'] ?> / <?= (int) $r['stok_total'] ?></span></td>
        <td class="actions">
          <button class="btn btn-ghost btn-sm" data-open-modal="bukuModal" data-json="<?= e(json_encode($r + ['cover_url' => cover_url($r['cover'] ?? null)])) ?>">Edit</button>
          <form method="post" action="<?= url('/buku/hapus') ?>" data-confirm="Hapus buku &quot;<?= e($r['judul']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada data buku.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?= pager($total, $page, per_page(), ['q' => $q, 'kat' => $kat]) ?>
</div>

<div class="modal" id="bukuModal" role="dialog" aria-modal="true" aria-labelledby="bukuModalTitle">
  <form class="modal-box lg book-form js-validate" method="post" action="<?= url('/buku/simpan') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value=""><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="modal-h">
      <div class="modal-ttl">
        <h3 id="bukuModalTitle" data-title-new="Tambah Buku" data-title-edit="Edit Buku">Tambah Buku</h3>
        <p>Lengkapi data buku dan unggah sampul agar tampil rapi di E-Catalog.</p>
      </div>
      <button type="button" class="icon-btn" data-close-modal aria-label="Tutup">×</button>
    </div>

    <div class="modal-b">
      <div class="bk-layout">

        <aside class="bk-side">
          <div class="sec-t" id="coverLbl">Sampul <em>opsional</em></div>
          <div class="cover-field" id="coverField" data-max="<?= \App\Core\Upload::COVER_MAX_BYTES ?>">
            <div class="cover cover-preview" id="coverPreview" aria-hidden="true">
              <span class="ct" id="coverPvTitle">Judul buku</span>
              <span class="ca" id="coverPvAuthor">Penulis</span>
            </div>
            <p class="pv-cap">Pratinjau di E-Catalog</p>

            <div class="cover-up">
              <input class="sr-only" type="file" id="coverInput" name="cover" accept="image/jpeg,image/png,image/webp" aria-labelledby="coverLbl" aria-describedby="coverHint">
              <label class="dropzone" id="coverDrop" for="coverInput">
                <span class="dz-ico" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg>
                </span>
                <span class="dz-t"><strong id="coverDzMain">Pilih gambar</strong> atau seret ke sini</span>
                <small id="coverHint">JPG, PNG, atau WebP · maks. 2 MB<br>Rasio 3:4 paling pas</small>
              </label>
              <input type="hidden" name="hapus_cover" id="coverRemove" value="0">
              <div class="cover-error hidden" id="coverError" role="alert"></div>
              <div class="cover-meta hidden" id="coverMeta"><span id="coverName"></span><button type="button" class="btn btn-ghost btn-sm" id="coverClear">Hapus cover</button></div>
            </div>
          </div>
        </aside>

        <div class="bk-main">
          <div class="sec-t">Informasi buku</div>
          <div class="grid-2 grid-kat">
            <div class="field"><label for="fKode">Kode buku <span class="req" aria-hidden="true">*</span></label><input type="text" id="fKode" name="kode_buku" required autocomplete="off" data-pattern="^[A-Za-z0-9\-]{2,20}$" data-msg="Huruf/angka/minus, 2-20 karakter." placeholder="BK-019"></div>
            <div class="field"><label for="fKat">Kategori / Rak <span class="req" aria-hidden="true">*</span></label>
              <select id="fKat" name="kategori_id" required><option value="">Pilih kategori…</option>
                <?php foreach ($cats as $k): ?><option value="<?= $k['id'] ?>"><?= e($k['nama_kategori']) ?> (Rak <?= e($k['kode_rak']) ?>)</option><?php endforeach; ?>
              </select></div>
          </div>
          <div class="field"><label for="fJudul">Judul <span class="req" aria-hidden="true">*</span></label><input type="text" id="fJudul" name="judul" required maxlength="200" autocomplete="off" placeholder="Judul lengkap buku"></div>
          <div class="grid-2">
            <div class="field"><label for="fPenulis">Penulis <span class="req" aria-hidden="true">*</span></label><input type="text" id="fPenulis" name="penulis" required maxlength="120" autocomplete="off" placeholder="Nama penulis"></div>
            <div class="field"><label for="fPenerbit">Penerbit</label><input type="text" id="fPenerbit" name="penerbit" maxlength="120" autocomplete="off" placeholder="Nama penerbit"></div>
          </div>

          <div class="sec-t">Terbitan &amp; stok</div>
          <div class="grid-2">
            <div class="field"><label for="fTahun">Tahun terbit</label><input type="number" id="fTahun" name="tahun" min="1900" max="<?= date('Y') + 1 ?>" inputmode="numeric" placeholder="<?= date('Y') ?>"></div>
            <div class="field"><label for="fStok">Jumlah eksemplar <span class="req" aria-hidden="true">*</span></label><input type="number" id="fStok" name="stok_total" required min="0" max="9999" inputmode="numeric" value="1"><div class="hint">Stok tersedia dihitung otomatis dari transaksi.</div></div>
          </div>

          <div class="sec-t">Sinopsis</div>
          <div class="field"><label class="sr-only" for="fDesk">Sinopsis</label><textarea id="fDesk" name="deskripsi" maxlength="1000" rows="4" placeholder="Ringkasan singkat isi buku (opsional)"></textarea><div class="hint hint-count"><span id="descCount">0</span>/1000</div></div>
        </div>

      </div>
    </div>

    <div class="modal-f">
      <span class="f-note"><span class="req" aria-hidden="true">*</span> wajib diisi</span>
      <div class="f-act"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn" type="submit">Simpan</button></div>
    </div>
  </form>
</div>
