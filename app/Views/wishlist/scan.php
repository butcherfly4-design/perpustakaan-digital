<?php /** Halaman pemindai QR buku (anggota). Logika kamera ada di public/assets/js/scan.js */ ?>
<section class="page-intro">
  <div>
    <p class="eyebrow">Scan QR</p>
    <h2>Pindai QR di buku</h2>
    <p class="muted">Arahkan kamera ke QR pada label buku untuk melihat detailnya, menyimpannya ke wishlist, atau langsung mengajukan peminjaman.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost" href="<?= url('/wishlist') ?>">Wishlist saya</a>
  </div>
</section>

<div class="two-col">
  <div class="card">
    <div class="card-h"><h2>Kamera</h2></div>
    <div class="card-b">
      <div class="scan-box" id="scanBox">
        <video id="scanVideo" playsinline muted></video>
        <span class="scan-frame" aria-hidden="true"></span>
        <div class="scan-msg" id="scanMsg" role="status" aria-live="polite">Kamera belum aktif.</div>
      </div>
      <div class="scan-actions">
        <button class="btn" type="button" id="scanStart">Mulai scan</button>
        <button class="btn btn-ghost hidden" type="button" id="scanStop">Berhenti</button>
      </div>
      <p class="hint" id="scanHint" aria-live="polite"></p>
    </div>
  </div>

  <div class="card">
    <div class="card-h"><h2>Tanpa kamera di halaman ini</h2></div>
    <div class="card-b">
      <form method="get" action="<?= url('/scan') ?>" data-no-loading>
        <div class="field">
          <label for="manualKode">Ketik kode buku</label>
          <input type="text" id="manualKode" name="kode" placeholder="contoh: BK-001" maxlength="20" autocomplete="off" autocapitalize="characters" required pattern="[A-Za-z0-9-]{2,20}">
          <div class="hint">Kode tercetak di bawah QR pada label buku.</div>
        </div>
        <button class="btn btn-ghost" type="submit">Buka buku</button>
      </form>
      <p class="hint" style="margin-top:1rem">Cara paling mudah: buka <b>aplikasi kamera bawaan HP</b>, arahkan ke QR, lalu ketuk tautan yang muncul. Kalau belum login, Anda akan diminta masuk lalu dibawa kembali ke buku tersebut.</p>
    </div>
  </div>
</div>
