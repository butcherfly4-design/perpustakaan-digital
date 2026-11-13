/* ===== E-Catalog: live search + filter kategori/ketersediaan (AJAX / fetch) ===== */
(function () {
  'use strict';
  const grid = document.getElementById('bookGrid');
  const info = document.getElementById('resultInfo');
  const more = document.getElementById('moreBtn');
  const q = document.getElementById('q');
  const only = document.getElementById('onlyAvail');
  const searchForm = document.getElementById('searchForm');
  const chips = Array.from(document.querySelectorAll('.chip[data-kat]'));
  if (!grid || !info || !more || !q || !only) return;

  let kat = 0, page = 1, pages = 1, ctrl, timer, store = {};

  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  };
  const hue = (id) => (id * 47) % 360;

  /* ---------- State di URL (bisa dibagikan / di-refresh) ---------- */
  function setChip(ch) {
    chips.forEach((c) => { c.classList.toggle('on', c === ch); c.setAttribute('aria-pressed', c === ch ? 'true' : 'false'); });
    kat = +ch.dataset.kat;
  }
  function syncUrl() {
    const p = new URLSearchParams();
    if (q.value.trim()) p.set('q', q.value.trim());
    if (kat) p.set('kategori', kat);
    if (only.checked) p.set('tersedia', 1);
    const s = p.toString();
    try { history.replaceState(null, '', location.pathname + (s ? '?' + s : '')); } catch (_) { /* abaikan */ }
  }
  (function restore() {
    const p = new URLSearchParams(location.search);
    if (p.get('q')) q.value = p.get('q');
    if (p.get('tersedia') === '1') only.checked = true;
    const k = +p.get('kategori') || 0;
    const ch = chips.find((c) => +c.dataset.kat === k) || chips.find((c) => +c.dataset.kat === 0);
    if (ch) setChip(ch);
  })();

  /* ---------- Komponen tampilan ---------- */
  /** Sampul buku: gambar cover bila ada, jika tidak (atau gagal dimuat) sampul gradien berisi judul & penulis. */
  function coverNode(b, extra) {
    const cov = el('div', 'cover' + (extra ? ' ' + extra : ''));
    cov.style.setProperty('--h', hue(b.id));
    cov.append(el('div', 'ct', b.judul), el('div', 'ca', b.penulis));
    if (b.cover_url) {
      const img = document.createElement('img');
      img.alt = '';
      img.loading = 'lazy';
      img.decoding = 'async';
      img.addEventListener('error', () => { img.remove(); cov.classList.remove('has-img'); });
      img.src = b.cover_url;
      cov.classList.add('has-img');
      cov.append(img);
    }
    return cov;
  }
  function card(b, i) {
    store[b.id] = b;
    const c = el('button', 'book');
    c.type = 'button';
    c.dataset.id = b.id;
    c.style.setProperty('--i', Math.min(i, 12));
    const cov = coverNode(b);
    const h = el('h3', '', b.judul);
    const m = el('div', 'meta', b.nama_kategori + ' · Rak ' + b.kode_rak);
    const ok = +b.stok > 0;
    const total = +b.stok_total || 0;
    const mt = el('div', 'meter');
    mt.setAttribute('aria-hidden', 'true');
    const bar = el('i');
    bar.style.width = total ? Math.max(4, Math.round((+b.stok / total) * 100)) + '%' : '0%';
    if (!ok) bar.style.width = '0%';
    mt.append(bar);
    const f = el('div', 'foot');
    f.append(el('span', 'badge ' + (ok ? 'b-ok' : 'b-bad'), ok ? 'Tersedia ' + b.stok + '/' + b.stok_total : 'Sedang dipinjam'),
             el('span', 'muted', b.tahun || ''));
    c.append(cov, h, m, mt, f);
    return c;
  }
  function skeletons() {
    grid.innerHTML = '';
    for (let i = 0; i < 8; i++) grid.append(el('div', 'skeleton'));
  }
  function stateBox(title, text, btnLabel, onClick) {
    const d = el('div', 'empty empty-lg');
    d.style.gridColumn = '1/-1';
    d.append(el('strong', '', title), el('span', '', text));
    if (btnLabel) {
      const b = el('button', 'btn btn-ghost', btnLabel);
      b.type = 'button';
      b.addEventListener('click', onClick);
      d.append(b);
    }
    return d;
  }
  function resetFilters() {
    q.value = '';
    only.checked = false;
    const all = chips.find((c) => +c.dataset.kat === 0);
    if (all) setChip(all);
    load(true);
    q.focus();
  }

  /* ---------- Ambil data ---------- */
  function load(reset) {
    if (reset) {
      page = 1;
      skeletons();
      more.classList.add('hidden');
      info.textContent = 'Memuat…';
    } else {
      more.classList.add('is-loading');
      more.setAttribute('aria-busy', 'true');
      more.disabled = true;
    }
    grid.setAttribute('aria-busy', 'true');
    syncUrl();
    if (ctrl) ctrl.abort();
    const mine = (ctrl = new AbortController());
    const term = q.value.trim();
    const p = new URLSearchParams({ q: term, kategori: kat, tersedia: only.checked ? 1 : 0, page });
    fetch(window.APP.base + '/api/katalog?' + p, { signal: mine.signal, credentials: 'same-origin' })
      .then((r) => { if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
      .then((res) => {
        const data = Array.isArray(res.data) ? res.data : [];
        const total = +res.total || 0;
        if (reset) grid.innerHTML = '';
        pages = +res.pages || 1;
        const offset = grid.querySelectorAll('.book').length;
        data.forEach((b, i) => grid.append(card(b, i)));
        info.textContent = total ? total + ' buku ditemukan' + (term ? ' untuk “' + term + '”' : '') : 'Tidak ada hasil';
        if (!total) {
          grid.append(stateBox('Buku tidak ditemukan', 'Coba kata kunci lain, ganti kategori, atau matikan filter ketersediaan.', 'Reset pencarian', resetFilters));
        } else if (!reset && data.length) {
          const first = grid.querySelectorAll('.book')[offset];
          if (first && first.focus) first.focus({ preventScroll: true });
        }
        more.classList.toggle('hidden', page >= pages);
      })
      .catch((e) => {
        if (e.name === 'AbortError') return;
        if (!reset) page = Math.max(1, page - 1);
        info.textContent = 'Gagal memuat data.';
        if (reset) {
          grid.innerHTML = '';
          grid.append(stateBox('Koneksi bermasalah', 'Daftar buku belum bisa dimuat. Periksa koneksi lalu coba lagi.', 'Coba lagi', () => load(true)));
        } else if (window.toast) {
          window.toast('error', 'Gagal memuat buku berikutnya. Coba lagi.');
        }
      })
      .finally(() => {
        if (mine !== ctrl) return;
        grid.removeAttribute('aria-busy');
        more.classList.remove('is-loading');
        more.removeAttribute('aria-busy');
        more.disabled = false;
      });
  }

  /* ---------- Event ---------- */
  q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(true), 250); });
  only.addEventListener('change', () => load(true));
  chips.forEach((ch) => {
    ch.setAttribute('aria-pressed', ch.classList.contains('on') ? 'true' : 'false');
    ch.addEventListener('click', () => { setChip(ch); load(true); });
  });
  more.addEventListener('click', () => { page++; load(false); });
  if (searchForm) searchForm.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); load(true); });

  // Pintasan: tekan "/" untuk langsung mencari
  document.addEventListener('keydown', (e) => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    if (/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.querySelector('.modal.open')) return;
    e.preventDefault();
    q.focus();
    q.select();
  });

  /* ---------- Modal detail buku ---------- */
  grid.addEventListener('click', (e) => {
    const c = e.target.closest('.book');
    if (!c) return;
    const b = store[c.dataset.id];
    const m = document.getElementById('detailModal');
    if (!b || !m) return;
    m.querySelector('#dTitle').textContent = b.judul;
    const dc = coverNode(b, 'detail-cover');
    dc.id = 'dCover';
    dc.setAttribute('aria-hidden', 'true');
    m.querySelector('#dCover').replaceWith(dc);
    const pinjam = document.getElementById('pinjamBukuId');
    const pinjamBtn = document.getElementById('pinjamBukuBtn');
    if (pinjam) {
      pinjam.value = b.id;
      pinjamBtn.disabled = +b.stok < 1;
      pinjamBtn.textContent = +b.stok > 0 ? 'Ajukan Peminjaman' : 'Stok Habis';
    }
    const wf = document.getElementById('wishForm');
    if (wf) {
      const inWish = (window.WISHLIST || []).indexOf(+b.id) > -1;
      wf.action = window.APP.base + (inWish ? '/wishlist/hapus' : '/wishlist/tambah');
      document.getElementById('wishBukuId').value = b.id;
      document.getElementById('wishBtn').textContent = inWish ? 'Hapus dari Wishlist' : 'Simpan ke Wishlist';
    }
    const reservForm = m.querySelector('#reservForm');
    if (reservForm) {
      reservForm.classList.toggle('hidden', Number(b.stok) > 0);
      m.querySelector('#reservBukuId').value = b.id;
    }
    const ok = +b.stok > 0;
    const dl = m.querySelector('#dList');
    dl.innerHTML = '';
    const avail = el('span', 'badge ' + (ok ? 'b-ok' : 'b-bad'), ok ? b.stok + ' dari ' + b.stok_total + ' eksemplar tersedia' : 'Semua eksemplar sedang dipinjam');
    [['Penulis', b.penulis], ['Penerbit', b.penerbit || '-'], ['Tahun', b.tahun || '-'], ['Kode buku', b.kode_buku],
     ['Kategori', b.nama_kategori], ['Lokasi rak', 'Rak ' + b.kode_rak],
     ['Ketersediaan', avail],
     ['Sinopsis', b.deskripsi || '-']].forEach(([k, v]) => {
      const dd = el('dd');
      if (v instanceof Node) dd.append(v); else dd.textContent = v;
      dl.append(el('dt', '', k), dd);
    });
    const dRating = m.querySelector('#dRating');
    if (dRating) {
      dRating.innerHTML = '';
      fetch(`${window.APP.base}/api/ulasan/${b.id}`, { headers: { Accept: 'application/json' } })
        .then(r => r.json())
        .then(x => {
          const link = `${window.APP.base}/buku/${encodeURIComponent(b.kode_buku)}`;
          if (x.jumlah > 0) {
            const penuh = Math.round(x.rata);
            const stars = '\u2605'.repeat(penuh) + '\u2606'.repeat(5 - penuh);
            dRating.innerHTML = `<span class="md-stars-sm">${stars}</span> <span class="muted">${x.rata} &middot; ${x.jumlah} ulasan</span> &middot; <a href="${link}">Lihat ulasan</a>`;
          } else {
            dRating.innerHTML = `<a href="${link}">Belum ada ulasan &mdash; buka detail buku</a>`;
          }
        })
        .catch(() => {});
    }
    if (typeof window.showModal === 'function') window.showModal(m); else m.classList.add('open');
  });

  load(true);
})();
