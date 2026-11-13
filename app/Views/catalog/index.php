<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<header class="hero">
  <div class="hero-in">
    <div class="pub-nav" style="padding:0 0 1.6rem">
      <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
      <?php if ($u): ?>
        <span class="head-actions">
          <?php if ($u['role'] === 'anggota'): ?>
            <a class="btn btn-ghost btn-sm" href="<?= url('/scan') ?>">Scan QR</a>
            <a class="btn btn-ghost btn-sm" href="<?= url('/wishlist') ?>">Wishlist</a>
          <?php endif; ?>
          <a class="btn btn-accent btn-sm" href="<?= url('/dashboard') ?>">Ke Dashboard</a>
        </span>
      <?php else: ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/login') ?>">Masuk</a>
      <?php endif; ?>
    </div>
    <h1>Temukan buku yang kamu cari.</h1>
    <p>Cari berdasarkan judul, penulis, atau kode buku dan lihat langsung ketersediaan stoknya.<?php $totalJudul = array_sum(array_map(static function ($k) { return (int) $k['jml']; }, $kategori)); if ($totalJudul > 0): ?> <span class="hero-count"><?= number_format($totalJudul) ?> judul · <?= count($kategori) ?> kategori</span><?php endif; ?></p>
    <form class="searchbox" id="searchForm" role="search">
      <input type="search" id="q" placeholder="Cari judul, penulis, penerbit…  (tekan / untuk mencari)" autocomplete="off" aria-label="Cari buku">
      <button class="btn" type="submit">Cari</button>
    </form>
  </div>
</header>

<main class="pub-main">
  <div class="filters">
    <div class="chips" role="group" aria-label="Filter kategori">
      <button class="chip on" type="button" data-kat="0" aria-pressed="true">Semua</button>
      <?php foreach ($kategori as $k): ?>
        <button class="chip" type="button" data-kat="<?= (int) $k['id'] ?>" aria-pressed="false"><?= e($k['nama_kategori']) ?> <small>(<?= (int) $k['jml'] ?>)</small></button>
      <?php endforeach; ?>
    </div>
    <label class="check"><input type="checkbox" id="onlyAvail"> Hanya yang tersedia</label>
  </div>
  <p class="result-info" id="resultInfo" aria-live="polite">Memuat…</p>
  <div class="book-grid" id="bookGrid"></div>
  <div class="more"><button class="btn btn-ghost hidden" id="moreBtn" type="button">Tampilkan lebih banyak</button></div>
</main>

<div class="modal" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="dTitle" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-h"><h3 id="dTitle"></h3><button class="icon-btn" type="button" data-close-modal aria-label="Tutup">×</button></div>
    <div class="modal-b">
      <div class="detail-wrap">
        <div class="cover detail-cover" id="dCover" aria-hidden="true"></div>
        <div class="md-modal-rating" id="dRating"></div>
        <dl class="detail-list" id="dList"></dl>
      </div>
    </div>
    <div class="modal-f">
      <?php if ($u && $u['role'] === 'anggota'): ?>
      <form method="post" action="<?= url('/wishlist/tambah') ?>" id="wishForm">
        <?= csrf_field() ?><input type="hidden" name="buku_id" id="wishBukuId"><input type="hidden" name="back" value="/katalog">
        <button class="btn btn-ghost" type="submit" id="wishBtn">Simpan ke Wishlist</button>
      </form>
      <form method="post" action="<?= url('/reservasi/buat') ?>" id="reservForm" class="hidden">
        <?= csrf_field() ?><input type="hidden" name="buku_id" id="reservBukuId"><input type="hidden" name="back" value="/katalog">
        <button class="btn btn-ghost" type="submit" id="reservBtn">Reservasi Buku</button>
      </form>
      <form method="post" action="<?= url('/peminjaman/ajukan') ?>">
        <?= csrf_field() ?><input type="hidden" name="buku_id" id="pinjamBukuId">
        <button class="btn" type="submit" id="pinjamBukuBtn">Ajukan Peminjaman</button>
      </form>
      <?php endif; ?>
      <button class="btn btn-ghost" type="button" data-close-modal>Tutup</button>
    </div>
  </div>
</div>
<script>window.WISHLIST = <?= json_encode(array_values($wishlistIds ?? [])) ?>;</script>
