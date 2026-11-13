/* ===== Scan QR buku (anggota) =====
 * Urutan pemindai yang dipakai:
 *   1) BarcodeDetector bawaan browser (Chrome/Edge, Android & desktop terbaru)
 *   2) jsQR — opsional: taruh file di public/assets/js/vendor/jsQR.js (untuk iOS Safari / Firefox)
 *   3) Tanpa keduanya: ketik kode manual, atau pakai aplikasi kamera bawaan HP (QR berisi tautan /scan/{kode}).
 * Kamera hanya bisa dipakai lewat HTTPS atau localhost (aturan browser).
 */
(function () {
  'use strict';
  const video = document.getElementById('scanVideo');
  const box = document.getElementById('scanBox');
  const msg = document.getElementById('scanMsg');
  const hint = document.getElementById('scanHint');
  const startBtn = document.getElementById('scanStart');
  const stopBtn = document.getElementById('scanStop');
  if (!video || !box || !msg || !startBtn || !stopBtn) return;

  let stream = null, running = false, detector = null, raf = 0, last = 0, busy = false, warnedAt = 0;
  let canvas = null, ctx = null;

  /** Ambil kode buku dari isi QR: tautan .../scan/BK-001 atau kode polos BK-001. */
  function kodeDari(text) {
    text = String(text || '').trim();
    const m = text.match(/\/scan\/([A-Za-z0-9-]{2,20})(?:[/?#]|$)/);
    if (m) return m[1].toUpperCase();
    if (/^[A-Za-z0-9-]{2,20}$/.test(text)) return text.toUpperCase();
    return null;
  }

  const setMsg = (t) => { msg.textContent = t; };
  const setHint = (t) => { hint.textContent = t || ''; };

  function ui(on) {
    box.classList.toggle('on', on);
    startBtn.classList.toggle('hidden', on);
    stopBtn.classList.toggle('hidden', !on);
  }

  function stop(pesan) {
    running = false;
    cancelAnimationFrame(raf);
    if (stream) stream.getTracks().forEach((t) => t.stop());
    stream = null;
    video.srcObject = null;
    ui(false);
    setMsg(pesan || 'Kamera belum aktif.');
  }

  function pergi(kode) {
    stop('Membuka ' + kode + '…');
    location.href = window.APP.base + '/scan/' + encodeURIComponent(kode);
  }

  function bukanQrBuku() {
    const now = Date.now();
    if (now - warnedAt < 2500) return;   // jangan membanjiri pembaca layar
    warnedAt = now;
    setMsg('QR terbaca, tetapi bukan QR buku perpustakaan ini.');
  }

  function tick(ts) {
    if (!running) return;
    raf = requestAnimationFrame(tick);
    if (ts - last < 150 || busy || video.readyState < 2) return;
    last = ts;

    if (detector) {
      busy = true;
      detector.detect(video).then((codes) => {
        for (const c of codes) {
          const k = kodeDari(c.rawValue);
          if (k) { pergi(k); return; }
        }
        if (codes.length) bukanQrBuku();
      }).catch(() => {}).then(() => { busy = false; });
    } else if (window.jsQR) {
      const w = video.videoWidth, h = video.videoHeight;
      if (!w || !h) return;
      if (!canvas) { canvas = document.createElement('canvas'); ctx = canvas.getContext('2d', { willReadFrequently: true }); }
      canvas.width = w; canvas.height = h;
      ctx.drawImage(video, 0, 0, w, h);
      const res = window.jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });
      if (res) {
        const k = kodeDari(res.data);
        if (k) pergi(k); else bukanQrBuku();
      }
    }
  }

  /** BarcodeDetector hanya dipakai bila platform benar-benar mendukung format qr_code. */
  function siapkanDetektor() {
    if (!('BarcodeDetector' in window)) return Promise.resolve(null);
    return window.BarcodeDetector.getSupportedFormats()
      .then((f) => (f.indexOf('qr_code') === -1 ? null : new window.BarcodeDetector({ formats: ['qr_code'] })))
      .catch(() => null);
  }

  function start() {
    setHint('');
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setHint('Kamera di halaman ini hanya bisa dipakai lewat HTTPS atau localhost. Gunakan aplikasi kamera bawaan HP atau ketik kode buku.');
      return;
    }
    startBtn.disabled = true;
    setMsg('Menyiapkan kamera…');
    siapkanDetektor().then((d) => {
      detector = d;
      if (!detector && !window.jsQR) {
        throw Object.assign(new Error('unsupported'), { name: 'Unsupported' });
      }
      return navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
    }).then((s) => {
      stream = s;
      video.srcObject = s;
      return video.play();
    }).then(() => {
      running = true;
      ui(true);
      setMsg('Arahkan kamera ke QR pada label buku.');
      raf = requestAnimationFrame(tick);
    }).catch((err) => {
      stop();
      if (err && err.name === 'Unsupported') {
        setHint('Browser ini belum bisa memindai di dalam halaman. Gunakan aplikasi kamera bawaan HP (ketuk tautan yang muncul) atau ketik kode buku di samping.');
      } else if (err && (err.name === 'NotAllowedError' || err.name === 'SecurityError')) {
        setHint('Izin kamera ditolak. Izinkan akses kamera pada pengaturan browser, lalu coba lagi.');
      } else if (err && (err.name === 'NotFoundError' || err.name === 'OverconstrainedError')) {
        setHint('Kamera tidak ditemukan di perangkat ini. Ketik kode buku sebagai gantinya.');
      } else {
        setHint('Kamera belum bisa dibuka. Coba lagi atau ketik kode buku.');
      }
    }).then(() => { startBtn.disabled = false; });
  }

  startBtn.addEventListener('click', start);
  stopBtn.addEventListener('click', () => stop());
  window.addEventListener('pagehide', () => stop());
  document.addEventListener('visibilitychange', () => { if (document.hidden && running) stop('Kamera dihentikan karena halaman disembunyikan.'); });
})();
