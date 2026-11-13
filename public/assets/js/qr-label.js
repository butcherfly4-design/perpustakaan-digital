/* ===== Label QR buku (halaman Data Buku -> Cetak Label QR) =====
 * Mengisi setiap .qr-label dengan QR berisi <alamat server>/scan/<kode buku>.
 * Alamat bisa diubah (mis. dari localhost ke IP komputer server) dan diingat di browser staf.
 */
(function () {
  'use strict';
  const labels = document.querySelectorAll('.qr-label[data-kode]');
  const input = document.getElementById('qrBase');
  const sample = document.getElementById('qrSample');
  const warn = document.getElementById('qrWarn');
  const reset = document.getElementById('qrBaseReset');
  if (!labels.length || !input || !sample || !warn || !window.QR) return;

  const KEY = 'perpus.qrBase';
  const def = location.origin + (window.APP && window.APP.base ? window.APP.base : '');
  let saved = '';
  try { saved = localStorage.getItem(KEY) || ''; } catch (_) { /* penyimpanan dinonaktifkan */ }
  input.value = saved || def;

  const base = () => input.value.trim().replace(/\/+$/, '');
  const showWarn = (t) => { warn.textContent = t; warn.classList.toggle('hidden', !t); };

  function render() {
    const b = base();
    const valid = /^https?:\/\/[^\s/]+(\/[^\s]*)?$/i.test(b);
    input.setAttribute('aria-invalid', valid ? 'false' : 'true');
    if (!valid) {
      showWarn('Alamat harus diawali http:// atau https:// dan tanpa spasi.');
      return;
    }
    const lokal = /^https?:\/\/(localhost|127\.|\[::1\])/i.test(b);
    showWarn(lokal ? 'Alamat ini hanya bisa dibuka dari komputer ini. Ganti dengan IP/alamat server yang bisa dijangkau HP anggota, mis. http://192.168.1.5' + (window.APP && window.APP.base ? window.APP.base : '') : '');
    try {
      labels.forEach((l) => {
        const k = l.dataset.kode;
        l.querySelector('.qr-img').innerHTML = window.QR.svg(b + '/scan/' + encodeURIComponent(k), { ecc: 'M', border: 1, label: 'QR buku ' + k });
      });
    } catch (e) {
      showWarn('Alamat terlalu panjang untuk dibuat QR. Gunakan alamat yang lebih pendek.');
      return;
    }
    sample.textContent = b + '/scan/' + labels[0].dataset.kode;
    try { localStorage.setItem(KEY, b); } catch (_) { /* abaikan */ }
  }

  let timer;
  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(render, 200); });
  if (reset) reset.addEventListener('click', () => { input.value = def; render(); });
  render();
})();
