<?php
/** Variabel: $rows, $total, $q, $kategori, $katAktif, $pager */
$chipUrl = static function (int $katId) use ($q): string {
    $p = [];
    if ($katId > 0) { $p['kategori'] = $katId; }
    if ($q !== '') { $p['q'] = $q; }
    return url('/ebook' . ($p ? '?' . http_build_query($p) : ''));
};
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">E-Book</p>
    <h2>Perpustakaan Digital</h2>
    <p class="muted">Baca buku digital (PDF) langsung di browser tanpa mengunduh.<?= (int) $total > 0 ? ' ' . number_format((int) $total) . ' e-book tersedia.' : '' ?></p>
  </div>
  <?php if (is_role('admin', 'superadmin')): ?>
  <div class="page-intro-actions"><a class="btn" href="<?= url('/ebook/admin') ?>">Kelola E-Book</a></div>
  <?php endif; ?>
</section>

<div class="card">
  <div class="card-h">
    <form class="toolbar" method="get" action="<?= url('/ebook') ?>">
      <input class="grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, kode e-book…">
      <?php if ($katAktif > 0): ?><input type="hidden" name="kategori" value="<?= (int) $katAktif ?>"><?php endif; ?>
      <button class="btn btn-ghost" type="submit">Cari</button>
    </form>
  </div>
  <div class="card-b">
    <div class="chips" role="group" aria-label="Filter kategori" style="margin-bottom:1.1rem">
      <a class="chip<?= $katAktif === 0 ? ' on' : '' ?>" style="text-decoration:none" href="<?= e($chipUrl(0)) ?>"<?= $katAktif === 0 ? ' aria-current="true"' : '' ?>>Semua</a>
      <?php foreach ($kategori as $k): $on = $katAktif === (int) $k['id']; ?>
        <a class="chip<?= $on ? ' on' : '' ?>" style="text-decoration:none" href="<?= e($chipUrl((int) $k['id'])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($k['nama_kategori']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="book-grid">
      <?php $i = 0; foreach ($rows as $r): $hue = ((int) $r['id'] * 47) % 360; ?>
        <a class="book" href="<?= url('/ebook/detail/' . (int) $r['id']) ?>" style="text-decoration:none;--i:<?= min($i++, 12) ?>">
          <div class="cover" style="--h:<?= $hue ?>" aria-hidden="true">
            <span class="ct"><?= e($r['judul']) ?></span>
            <span class="ca"><?= e($r['penulis']) ?></span>
          </div>
          <h3><?= e($r['judul']) ?></h3>
          <div class="meta"><?= e($r['nama_kategori']) ?></div>
          <div class="foot">
            <span class="badge b-info"><?= (int) $r['jumlah_baca'] ?>× dibaca</span>
            <span class="muted">Detail →</span>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="empty empty-lg" style="grid-column:1/-1">Belum ada e-book<?= ($q !== '' || $katAktif > 0) ? ' untuk filter ini' : '' ?>.</div><?php endif; ?>
    </div>
    <?= $pager ?>
  </div>
</div>