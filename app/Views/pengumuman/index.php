<?php
/** Variabel: $rows */
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Notifikasi</p>
    <h2>Pengumuman</h2>
    <p class="muted">Buat pengumuman yang dikirim sebagai notifikasi ke semua pengguna aktif.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/notifikasi') ?>">Lihat notifikasi</a>
  </div>
</section>

<div class="card">
  <div class="card-h"><h2>Buat pengumuman</h2></div>
  <form class="card-b book-form js-validate" method="post" action="<?= url('/pengumuman/simpan') ?>">
    <?= csrf_field() ?><input type="hidden" name="back" value="/pengumuman">
    <div class="field">
      <label for="pgJudul">Judul <span class="req" aria-hidden="true">*</span></label>
      <input type="text" id="pgJudul" name="judul" required maxlength="120" autocomplete="off" placeholder="Judul pengumuman">
    </div>
    <div class="field">
      <label for="pgIsi">Isi <span class="req" aria-hidden="true">*</span></label>
      <textarea id="pgIsi" name="isi" required maxlength="2000" rows="4" placeholder="Tulis isi pengumuman…"></textarea>
      <div class="hint">Maks. 2000 karakter. Pengumuman aktif dikirim otomatis lewat notifikasi.</div>
    </div>
    <div class="f-act"><button class="btn" type="submit">Publikasikan</button></div>
  </form>
</div>

<div class="card">
  <div class="card-h"><h2>Daftar pengumuman</h2></div>
  <div class="card-b">
    <?php foreach ($rows as $p): ?>
      <div class="notice">
        <div class="md-ulasan-head">
          <strong><?= e($p['judul']) ?></strong>
          <span class="badge <?= $p['aktif'] ? 'b-ok' : 'b-gray' ?>"><?= $p['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
          <small class="muted"><?= e(tgl($p['created_at'])) ?> &middot; <?= e($p['pembuat']) ?></small>
        </div>
        <p class="muted" style="margin:.2rem 0 .5rem;white-space:pre-wrap"><?= e($p['isi']) ?></p>
        <?php if ($p['aktif']): ?>
          <div class="actions">
            <form method="post" action="<?= url('/pengumuman/nonaktifkan') ?>" data-confirm="Nonaktifkan pengumuman &quot;<?= e($p['judul']) ?>&quot;?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back" value="/pengumuman">
              <button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="empty">Belum ada pengumuman.</p><?php endif; ?>
  </div>
</div>