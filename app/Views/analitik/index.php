<?php
$dariDefault   = date('Y-m-01', strtotime('-6 months'));
$sampaiDefault = date('Y-m-d');
?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Analitik &amp; statistik</p>
    <h2>Dashboard Analitik</h2>
    <p class="muted">Tren sirkulasi, distribusi kategori, serta buku &amp; anggota teraktif. Semua angka dihitung dari data transaksi asli.</p>
  </div>
</section>

<div class="card">
  <div class="card-h">
    <form class="toolbar" id="md-analytics-filter" method="get" action="<?= url('/analitik') ?>">
      <label class="field-inline"><span class="muted">Periode</span>
        <select name="periode">
          <option value="bulanan" selected>Bulanan</option>
          <option value="mingguan">Mingguan</option>
          <option value="tahunan">Tahunan</option>
        </select>
      </label>
      <label class="field-inline"><span class="muted">Dari</span><input type="date" name="dari" value="<?= e($dariDefault) ?>"></label>
      <label class="field-inline"><span class="muted">Sampai</span><input type="date" name="sampai" value="<?= e($sampaiDefault) ?>"></label>
      <button class="btn" type="submit">Terapkan</button>
    </form>
  </div>
</div>

<p id="md-analytics-loading" class="muted" hidden>Memuat data…</p>

<div id="md-kpi" class="md-kpi-grid"></div>

<div class="card">
  <div class="card-h"><h2>Tren peminjaman &amp; pengembalian</h2></div>
  <div class="card-b" id="md-chart-seri"></div>
</div>

<div class="two-col">
  <div class="card">
    <div class="card-h"><h2>Distribusi kategori</h2></div>
    <div class="card-b" id="md-chart-kategori"></div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Buku terpopuler</h2></div>
    <div class="card-b" id="md-top-buku"></div>
  </div>
</div>

<div class="card">
  <div class="card-h"><h2>Anggota teraktif</h2></div>
  <div class="card-b" id="md-top-anggota"></div>
</div>