/* ===== Fluid Glass — interaksi dekoratif (opsional) =====
 * 1. Kilau (specular sheen) mengikuti kursor pada kartu/statistik/buku/filter.
 * 2. Parallax halus pada latar cair (.glass-bg).
 * Tidak mengubah DOM aplikasi, tidak memakai library, dan otomatis nonaktif di
 * layar sentuh serta saat pengguna memilih "kurangi animasi".
 * Tanpa file ini, tampilan kaca tetap berfungsi (hanya tanpa kilau kursor).
 */
(function () {
  'use strict';

  const mq = (q) => !!(window.matchMedia && window.matchMedia(q).matches);
  if (mq('(prefers-reduced-motion: reduce)') || mq('(pointer: coarse)')) return;

  const SURFACES = '.card,.stat,.book,.filters,.member-card';
  const bg = document.querySelector('.glass-bg');
  let raf = 0;
  let evt = null;

  const paint = () => {
    raf = 0;
    if (!evt) return;
    const { clientX: x, clientY: y, target } = evt;

    // 1) kilau pada permukaan kaca di bawah kursor
    const el = target && target.closest ? target.closest(SURFACES) : null;
    if (el) {
      const r = el.getBoundingClientRect();
      el.style.setProperty('--mx', (x - r.left).toFixed(1) + 'px');
      el.style.setProperty('--my', (y - r.top).toFixed(1) + 'px');
    }

    // 2) parallax latar: nilai -1..1 dari pusat layar
    if (bg) {
      bg.style.setProperty('--px', ((x / window.innerWidth) * 2 - 1).toFixed(3));
      bg.style.setProperty('--py', ((y / window.innerHeight) * 2 - 1).toFixed(3));
    }
  };

  document.addEventListener('pointermove', (e) => {
    if (e.pointerType && e.pointerType !== 'mouse' && e.pointerType !== 'pen') return;
    evt = e;
    if (!raf) raf = requestAnimationFrame(paint);
  }, { passive: true });
})();
