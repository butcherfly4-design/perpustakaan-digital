<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<header class="hero">
  <div class="hero-in">
    <div class="pub-nav" style="padding:0 0 1.6rem">
      <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
      <?php if ($u): ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/dashboard') ?>">Ke Dashboard</a>
      <?php else: ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/login') ?>">Masuk</a>
      <?php endif; ?>
    </div>
    <p class="eyebrow"><a href="<?= url('/katalog') ?>">&larr; Kembali ke katalog</a></p>
    <h1><?= e($buku['judul']) ?></h1>
    <p class="muted"><?= e($buku['penulis']) ?> &middot; <?= e($buku['nama_kategori']) ?> (Rak <?= e($buku['kode_rak']) ?>) &middot;
       Stok: <b><?= (int) $buku['stok'] ?></b> dari <?= (int) $buku['stok_total'] ?></p>
  </div>
</header>
<main class="pub-main">
  <div class="detail-wrap">
    <?= cover_thumb($buku, 'lg') ?>
    <dl class="detail-list">
      <dt>Kode</dt><dd><?= e($buku['kode_buku']) ?></dd>
      <dt>Penerbit</dt><dd><?= e($buku['penerbit'] ?: '-') ?></dd>
      <dt>Tahun</dt><dd><?= e($buku['tahun'] ?: '-') ?></dd>
      <dt>Deskripsi</dt><dd><?= nl2br(e($buku['deskripsi'] ?: '-')) ?></dd>
    </dl>
  </div>
  <section class="card md-ulasan">
    <div class="card-h">
      <h2>Rating &amp; Ulasan</h2>
      <span id="md-rata" class="md-rata">&#9733; <?= e((string) $ringkas['rata']) ?> &middot; <?= (int) $ringkas['jumlah'] ?> ulasan</span>
    </div>
    <?php if ($u && $u['role'] === 'anggota'): ?>
      <form method="post" action="<?= url('/ulasan/simpan') ?>" id="md-star-form">
        <?= csrf_field() ?>
        <input type="hidden" name="buku_id" value="<?= (int) $buku['id'] ?>">
        <input type="hidden" name="back" value="<?= e('/buku/' . $buku['kode_buku']) ?>">
        <div class="md-stars" role="radiogroup" aria-label="Rating Anda">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <button type="button" class="md-star<?= ((int) ($milik['rating'] ?? 0) >= $i) ? ' on' : '' ?>" data-rating="<?= $i ?>" aria-label="<?= $i ?> bintang">&#9733;</button>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="rating" id="md-rating" value="<?= (int) ($milik['rating'] ?? 0) ?>">
        <textarea name="komentar" rows="3" maxlength="1000" placeholder="Tulis ulasan Anda (opsional)…"><?= e($milik['komentar'] ?? '') ?></textarea>
        <div class="md-form-actions">
          <button class="btn" type="submit"><?= $milik ? 'Perbarui Ulasan' : 'Kirim Ulasan' ?></button>
        </div>
      </form>
      <?php if ($milik): ?>
        <form method="post" action="<?= url('/ulasan/hapus') ?>" id="md-hapus-form">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $milik['id'] ?>">
          <input type="hidden" name="back" value="<?= e('/buku/' . $buku['kode_buku']) ?>">
          <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Hapus ulasan Anda?')">Hapus ulasan saya</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <p class="muted"><?= $u ? 'Hanya anggota yang dapat memberi ulasan.' : '<a href="' . url('/login') . '">Masuk</a> sebagai anggota untuk memberi ulasan.' ?></p>
    <?php endif; ?>
    <div class="md-sort chips" role="group" aria-label="Urutkan ulasan">
      <a class="chip<?= $sort === 'terbaru' ? ' on' : '' ?>" href="?sort=terbaru">Terbaru</a>
      <a class="chip<?= $sort === 'rating' ? ' on' : '' ?>" href="?sort=rating">Rating tertinggi</a>
    </div>
    <div id="md-ulasan-list">
      <?php if (!$ulasan): ?><p class="muted">Belum ada ulasan untuk buku ini.</p><?php endif; ?>
      <?php foreach ($ulasan as $ul): ?>
        <article class="md-ulasan-item">
          <div class="md-ulasan-head">
            <span class="md-stars-sm" aria-label="<?= (int) $ul['rating'] ?> dari 5"><?= str_repeat('&#9733;', (int) $ul['rating']) . str_repeat('&#9734;', 5 - (int) $ul['rating']) ?></span>
            <span class="muted"><?= e($ul['nama']) ?> &middot; <?= e($ul['kelas']) ?> &middot; <?= e(tgl($ul['created_at'])) ?></span>
          </div>
          <p><?= nl2br(e($ul['komentar'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>