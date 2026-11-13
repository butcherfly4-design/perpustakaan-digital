<?php
/** Variabel: $rows, $total, $belum, $belumCount, $isStaf, $pager */
$backVal = '/notifikasi' . ($belum ? '?belum=1' : '');
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Notifikasi</p>
    <h2>Notifikasi Anda</h2>
    <p class="muted">Pengingat jatuh tempo, keterlambatan, denda, reservasi, dan pengumuman perpustakaan.</p>
  </div>
  <div class="page-intro-actions">
    <?php if ($isStaf): ?><a class="btn btn-ghost" href="<?= url('/pengumuman') ?>">Buat pengumuman</a><?php endif; ?>
    <a class="btn btn-ghost" href="<?= url('/notifikasi/pengaturan') ?>">Pengaturan</a>
  </div>
</section>

<div class="card">
  <div class="card-h">
    <div class="chips">
      <a class="chip<?= $belum ? '' : ' on' ?>" href="<?= url('/notifikasi') ?>">Semua</a>
      <a class="chip<?= $belum ? ' on' : '' ?>" href="<?= url('/notifikasi?belum=1') ?>">Belum dibaca <small>(<?= (int) $belumCount ?>)</small></a>
    </div>
    <div class="head-actions">
      <form method="post" action="<?= url('/notifikasi/semua-baca') ?>">
        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($backVal) ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Tandai semua dibaca</button>
      </form>
    </div>
  </div>
  <div class="card-b">
    <?php foreach ($rows as $n): ?>
      <div class="notice<?= $n['dibaca_at'] ? '' : ' unread' ?>">
        <div class="md-ulasan-head">
          <strong><?= e($n['judul']) ?></strong>
          <?php if (!$n['dibaca_at']): ?><span class="badge b-info">Baru</span><?php endif; ?>
          <small class="muted"><?= e(tgl($n['created_at'])) ?></small>
        </div>
        <p class="muted" style="margin:.2rem 0 .5rem"><?= e($n['pesan']) ?></p>
        <div class="actions">
          <?php if (!empty($n['url'])): ?><a class="btn btn-ghost btn-sm" href="<?= e(url($n['url'])) ?>">Buka</a><?php endif; ?>
          <?php if (!$n['dibaca_at']): ?>
            <form method="post" action="<?= url('/notifikasi/baca') ?>">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><input type="hidden" name="back" value="<?= e($backVal) ?>">
              <button class="btn btn-ghost btn-sm" type="submit">Tandai dibaca</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= url('/notifikasi/hapus') ?>" data-confirm="Hapus notifikasi &quot;<?= e($n['judul']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><input type="hidden" name="back" value="<?= e($backVal) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="empty"><?= $belum ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' ?></p><?php endif; ?>
  </div>
  <?= $pager ?>
</div>