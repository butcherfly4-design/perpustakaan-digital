/* ===== JS umum: sidebar, toast, modal, konfirmasi, validasi form, autocomplete, filter tabel ===== */
(function () {
  'use strict';

  const reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

  /* ---------- Sidebar mobile ---------- */
  const sb = document.getElementById('sidebar');
  const bd = document.getElementById('sbBackdrop');
  const tg = document.getElementById('menuToggle');
  if (sb && tg && bd) {
    tg.setAttribute('aria-expanded', 'false');
    tg.setAttribute('aria-controls', 'sidebar');
    const setNav = (open) => {
      sb.classList.toggle('open', open);
      bd.classList.toggle('show', open);
      document.body.classList.toggle('nav-open', open);
      tg.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    tg.addEventListener('click', () => setNav(!sb.classList.contains('open')));
    bd.addEventListener('click', () => setNav(false));
    sb.addEventListener('click', (e) => { if (e.target.closest('a.nav-item')) setNav(false); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sb.classList.contains('open') && !$('.modal.open')) { setNav(false); tg.focus(); }
    });
    window.addEventListener('resize', () => { if (window.innerWidth > 860 && sb.classList.contains('open')) setNav(false); });
  }

  /* ---------- Topbar: bayangan saat halaman di-scroll ---------- */
  const topbar = $('.topbar');
  if (topbar) {
    const onScroll = () => topbar.classList.toggle('scrolled', window.scrollY > 4);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Toast notification ---------- */
  const TOAST_ICON = { success: '✓', error: '!', warn: '!', info: 'i' };
  function toastStack() {
    let s = document.getElementById('toastStack');
    if (!s) {
      s = document.createElement('div');
      s.id = 'toastStack';
      s.className = 'toast-stack';
      s.setAttribute('role', 'region');
      s.setAttribute('aria-live', 'polite');
      s.setAttribute('aria-label', 'Notifikasi');
      document.body.appendChild(s);
    }
    return s;
  }
  function dismissToast(t) {
    if (!t || t.dataset.leaving) return;
    t.dataset.leaving = '1';
    clearTimeout(t._timer);
    const done = () => t.remove();
    if (reduceMotion) { done(); return; }
    t.classList.add('leaving');
    t.addEventListener('animationend', done, { once: true });
    setTimeout(done, 400);
  }
  function armToast(t) {
    const slow = t.classList.contains('toast-error') || t.classList.contains('toast-warn') || t.classList.contains('toast-warning');
    const ms = +t.dataset.timeout || (slow ? 9000 : 5000);
    if (!t.querySelector('.toast-bar')) {
      const bar = document.createElement('i');
      bar.className = 'toast-bar';
      bar.setAttribute('aria-hidden', 'true');
      t.appendChild(bar);
    }
    t.style.setProperty('--dur', ms + 'ms');
    const start = () => { clearTimeout(t._timer); t._timer = setTimeout(() => dismissToast(t), ms); };
    const stop = () => clearTimeout(t._timer);
    t.addEventListener('mouseenter', stop);
    t.addEventListener('mouseleave', start);
    t.addEventListener('focusin', stop);
    t.addEventListener('focusout', start);
    const x = t.querySelector('.toast-x');
    if (x) x.addEventListener('click', () => dismissToast(t));
    start();
  }
  /** window.toast('success'|'error'|'warn'|'info', 'Pesan', {timeout: ms}) */
  window.toast = function (type, msg, opts) {
    type = ({ warning: 'warn', danger: 'error', ok: 'success' })[type] || type;
    if (!TOAST_ICON[type]) type = 'info';
    const stack = toastStack();
    const t = document.createElement('div');
    t.className = 'toast toast-' + type;
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    if (opts && opts.timeout) t.dataset.timeout = opts.timeout;
    const ico = document.createElement('span');
    ico.className = 'toast-ico';
    ico.setAttribute('aria-hidden', 'true');
    ico.textContent = TOAST_ICON[type];
    const m = document.createElement('div');
    m.className = 'toast-msg';
    m.textContent = String(msg);
    const x = document.createElement('button');
    x.type = 'button';
    x.className = 'toast-x';
    x.setAttribute('aria-label', 'Tutup notifikasi');
    x.textContent = '×';
    t.append(ico, m, x);
    stack.appendChild(t);
    $$('.toast', stack).slice(0, -4).forEach(dismissToast);
    armToast(t);
    return t;
  };
  $$('#toastStack .toast').forEach(armToast);

  /* ---------- Alert dismiss (halaman login/register) ---------- */
  function removeAlert(a) {
    if (!a || a.dataset.leaving) return;
    a.dataset.leaving = '1';
    if (reduceMotion) { a.remove(); return; }
    a.classList.add('leaving');
    setTimeout(() => a.remove(), 220);
  }
  document.addEventListener('click', (e) => {
    const x = e.target.closest('.alert-x');
    if (x) removeAlert(x.parentElement);
  });
  setTimeout(() => $$('.alert-success').forEach(removeAlert), 6000);

  /* ---------- Modal ---------- */
  function fillForm(form, data) {
    Object.keys(data).forEach((k) => {
      const f = form.elements[k];
      if (!f || f.type === 'file') return;
      if (f.type === 'checkbox') f.checked = !!+data[k];
      else if (f.type !== 'password') f.value = data[k] === null ? '' : data[k];
    });
  }
  function trapFocus(e, m) {
    if (e.key !== 'Tab') return;
    const nodes = $$(FOCUSABLE, m).filter((n) => n.offsetParent !== null);
    if (!nodes.length) { e.preventDefault(); return; }
    const first = nodes[0];
    const last = nodes[nodes.length - 1];
    const active = document.activeElement;
    if (e.shiftKey && (active === first || !m.contains(active))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && (active === last || !m.contains(active))) { e.preventDefault(); first.focus(); }
  }
  /** Tampilkan modal (tanpa mengisi/reset form). Fokus dikembalikan ke pemicu saat ditutup. */
  window.showModal = function (m) {
    if (typeof m === 'string') m = document.getElementById(m);
    if (!m) return;
    clearTimeout(m._closeTimer);
    m.classList.remove('closing');
    if (!m.classList.contains('open')) m._lastFocused = document.activeElement;
    m.classList.add('open');
    m.setAttribute('aria-hidden', 'false');
    if (!document.body.classList.contains('modal-open')) {
      // Cegah layout bergeser saat scrollbar hilang karena scroll dikunci
      const sw = window.innerWidth - document.documentElement.clientWidth;
      if (sw > 0) document.body.style.paddingRight = sw + 'px';
      document.body.classList.add('modal-open');
    }
    setTimeout(() => {
      const visible = (n) => n.offsetParent !== null;
      const first = $$('input:not([type=hidden]):not([readonly]):not([disabled]),select:not([disabled]),textarea:not([disabled])', m).find(visible);
      const target = first || $('[data-cf-cancel]', m) || $('[data-close-modal]', m) || $('.modal-box', m);
      if (target) { if (target.classList.contains('modal-box')) target.setAttribute('tabindex', '-1'); target.focus(); }
    }, 40);
  };
  function closeModal(m) {
    if (!m || !m.classList.contains('open') || m.classList.contains('closing')) return;
    const finish = () => {
      m.classList.remove('open', 'closing');
      m.setAttribute('aria-hidden', 'true');
      if (!$('.modal.open')) { document.body.classList.remove('modal-open'); document.body.style.paddingRight = ''; }
      const f = m._lastFocused;
      m._lastFocused = null;
      if (f && document.contains(f) && typeof f.focus === 'function') f.focus();
      if (typeof m._onClose === 'function') { const cb = m._onClose; m._onClose = null; cb(); }
    };
    if (reduceMotion) { finish(); return; }
    m.classList.add('closing');
    m._closeTimer = setTimeout(finish, 180);
  }
  window.openModal = function (id, data) {
    const m = document.getElementById(id);
    if (!m) return;
    const form = m.querySelector('form');
    if (form) {
      form.reset();
      clearErrors(form);
      if (form.elements.id) form.elements.id.value = '';
      if (data) fillForm(form, data);
    }
    const t = m.querySelector('[data-title-new]');
    if (t) t.textContent = data && data.id ? t.dataset.titleEdit : t.dataset.titleNew;
    m.querySelectorAll('[data-show-edit]').forEach((el) => el.classList.toggle('hidden', !(data && data.id)));
    m.querySelectorAll('[data-show-new]').forEach((el) => el.classList.toggle('hidden', !!(data && data.id)));
    m.querySelectorAll('[data-req-new]').forEach((el) => { el.required = !(data && data.id); });
    m.dispatchEvent(new CustomEvent('modal:open', { detail: data || null }));
    window.showModal(m);
  };
  window.closeModals = function () { $$('.modal.open').forEach(closeModal); };

  $$('.modal').forEach((m) => m.setAttribute('aria-hidden', 'true'));
  let downOnBackdrop = false;
  document.addEventListener('pointerdown', (e) => { downOnBackdrop = !!(e.target.classList && e.target.classList.contains('modal')); });
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-open-modal]');
    if (b) {
      e.preventDefault();
      let data = null;
      if (b.dataset.json) { try { data = JSON.parse(b.dataset.json); } catch (_) { data = null; } }
      openModal(b.dataset.openModal, data);
      return;
    }
    const c = e.target.closest('[data-close-modal]');
    if (c) { const m = c.closest('.modal'); if (m) closeModal(m); else closeModals(); return; }
    if (e.target.classList.contains('modal') && downOnBackdrop) closeModal(e.target);
  });
  document.addEventListener('keydown', (e) => {
    const open = $$('.modal.open:not(.closing)');
    if (!open.length) return;
    const top = open[open.length - 1];
    if (e.key === 'Escape') { e.preventDefault(); closeModal(top); }
    else trapFocus(e, top);
  });

  /* ---------- Dialog konfirmasi (pengganti window.confirm) ---------- */
  let cfModal = null;
  function confirmDialog(message, okLabel, danger) {
    if (!cfModal) {
      cfModal = document.createElement('div');
      cfModal.className = 'modal modal-confirm';
      cfModal.id = 'confirmModal';
      cfModal.setAttribute('role', 'alertdialog');
      cfModal.setAttribute('aria-modal', 'true');
      cfModal.setAttribute('aria-labelledby', 'cfTitle');
      cfModal.setAttribute('aria-describedby', 'cfMsg');
      cfModal.setAttribute('aria-hidden', 'true');
      cfModal.innerHTML = '<div class="modal-box sm"><div class="modal-b cf-body"><span class="cf-ico" aria-hidden="true">!</span>' +
        '<div><h3 id="cfTitle">Konfirmasi tindakan</h3><p id="cfMsg"></p></div></div>' +
        '<div class="modal-f"><button type="button" class="btn btn-ghost" data-cf-cancel>Batal</button>' +
        '<button type="button" class="btn" data-cf-ok></button></div></div>';
      document.body.appendChild(cfModal);
    }
    const m = cfModal;
    return new Promise((resolve) => {
      let settled = false;
      const settle = (v) => { if (settled) return; settled = true; resolve(v); };
      $('#cfMsg', m).textContent = message;
      const ok = $('[data-cf-ok]', m);
      ok.textContent = okLabel;
      ok.className = 'btn' + (danger ? ' btn-danger' : '');
      m.classList.toggle('is-danger', !!danger);
      ok.onclick = () => { settle(true); closeModal(m); };
      $('[data-cf-cancel]', m).onclick = () => { settle(false); closeModal(m); };
      m._onClose = () => settle(false);
      window.showModal(m);
    });
  }

  /* ---------- Submit global: konfirmasi, cegah double submit, loading ---------- */
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const confirmed = form._confirmed;
    form._confirmed = false;
    if (e.defaultPrevented) return;

    const msg = form.dataset.confirm;
    if (msg && !confirmed) {
      e.preventDefault();
      const submitter = e.submitter || null;
      const dm = /^\s*(hapus|tolak|nonaktifkan|reset)/i.exec(msg);
      const danger = !!dm;
      const label = form.dataset.confirmOk || (danger ? 'Ya, ' + dm[1].toLowerCase() : 'Ya, lanjutkan');
      confirmDialog(msg, label, danger).then((ok) => {
        if (!ok) return;
        form._confirmed = true;
        if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter || undefined);
        else form.submit();
      });
      return;
    }

    if ((form.method || 'get').toLowerCase() === 'get' || form.target === '_blank' || form.hasAttribute('data-no-loading')) return;
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    form.classList.add('is-submitting');
    const btn = e.submitter || form.querySelector('button[type=submit],button:not([type])');
    if (btn) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }
    setTimeout(() => resetSubmitting(form), 20000);
  });
  function resetSubmitting(form) {
    delete form.dataset.submitting;
    form.classList.remove('is-submitting');
    $$('.is-loading', form).forEach((b) => { b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); });
  }
  window.addEventListener('pageshow', (e) => { if (e.persisted) $$('form[data-submitting]').forEach(resetSubmitting); });

  /* ---------- Validasi form sisi client (real-time) ---------- */
  function setError(input, msg) {
    const wrap = input.closest('.field') || input.parentElement;
    let err = wrap.querySelector('.field-error');
    input.classList.toggle('is-invalid', !!msg);
    if (msg) input.classList.remove('is-valid');
    input.setAttribute('aria-invalid', msg ? 'true' : 'false');
    if (!msg) { if (err) err.remove(); input.removeAttribute('aria-describedby'); return; }
    if (!err) {
      err = document.createElement('div');
      err.className = 'field-error';
      err.setAttribute('role', 'alert');
      wrap.appendChild(err);
    }
    if (!err.id) err.id = 'err-' + (input.id || input.name || Math.random().toString(36).slice(2, 8));
    input.setAttribute('aria-describedby', err.id);
    err.textContent = msg;
  }
  function clearErrors(form) {
    form.querySelectorAll('.is-invalid,.is-valid').forEach((i) => { i.classList.remove('is-invalid', 'is-valid'); i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); });
    form.querySelectorAll('.field-error').forEach((i) => i.remove());
    form.querySelectorAll('[data-touched]').forEach((i) => i.removeAttribute('data-touched'));
  }
  function checkField(input) {
    if (input.disabled || input.type === 'hidden' || input.type === 'file') return '';
    const v = input.value.trim();
    if (input.required && v === '') return 'Kolom ini wajib diisi.';
    if (v === '') return '';
    if (input.dataset.minlen && v.length < +input.dataset.minlen) return 'Minimal ' + input.dataset.minlen + ' karakter.';
    if (input.minLength > 0 && v.length < input.minLength) return 'Minimal ' + input.minLength + ' karakter.';
    if (input.dataset.pattern && !new RegExp(input.dataset.pattern).test(v)) return input.dataset.msg || 'Format tidak valid.';
    if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Format email tidak valid.';
    if (input.type === 'number') {
      const n = Number(v);
      if (isNaN(n)) return 'Harus berupa angka.';
      if (input.min !== '' && n < +input.min) return 'Nilai minimal ' + input.min + '.';
      if (input.max !== '' && n > +input.max) return 'Nilai maksimal ' + input.max + '.';
    }
    if (input.dataset.match) {
      const o = input.form.querySelector(input.dataset.match);
      if (o && o.value !== input.value) return 'Konfirmasi tidak sama.';
    }
    return '';
  }
  /** Validasi satu field; tampilkan status valid bila sudah diisi. */
  function validateInput(input) {
    const msg = checkField(input);
    setError(input, msg);
    const ok = !msg && input.value.trim() !== '' && !input.readOnly;
    input.classList.toggle('is-valid', ok);
    return msg;
  }
  $$('form.js-validate').forEach((form) => {
    form.noValidate = true;
    form.addEventListener('submit', (e) => {
      let first = null;
      form.querySelectorAll('input,select,textarea').forEach((inp) => {
        if (inp.classList.contains('ac-input')) return;
        const msg = validateInput(inp);
        if (msg && !first) first = inp;
      });
      form.querySelectorAll('.ac-input').forEach((inp) => {
        const hid = form.elements[inp.dataset.target];
        const bad = inp.required && hid && !hid.value;
        setError(inp, bad ? 'Pilih dari daftar hasil pencarian.' : '');
        if (bad && !first) first = inp;
      });
      if (first) { e.preventDefault(); first.focus(); }
    });
    // Validasi saat meninggalkan field, lalu real-time selama mengetik
    form.addEventListener('focusout', (e) => {
      const t = e.target;
      if (!t.matches || !t.matches('input,select,textarea') || t.classList.contains('ac-input') || t.type === 'submit') return;
      t.dataset.touched = '1';
      validateInput(t);
    });
    const live = (e) => {
      const t = e.target;
      if (!t.matches || !t.matches('input,select,textarea') || t.classList.contains('ac-input')) return;
      if (t.dataset.touched || t.classList.contains('is-invalid')) validateInput(t);
      if (t.id) {
        const dep = form.querySelector('[data-match="#' + t.id + '"]');
        if (dep && (dep.dataset.touched || dep.classList.contains('is-invalid'))) validateInput(dep);
      }
    };
    form.addEventListener('input', live);
    form.addEventListener('change', live);
  });

  /* ---------- Tombol lihat/sembunyikan password ---------- */
  $$('input[type=password]').forEach((inp) => {
    if (inp.dataset.noToggle !== undefined || (inp.parentElement && inp.parentElement.classList.contains('pw-wrap'))) return;
    const wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'pw-toggle';
    b.textContent = 'Lihat';
    b.setAttribute('aria-label', 'Tampilkan password');
    b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', () => {
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? 'Sembunyi' : 'Lihat';
      b.setAttribute('aria-pressed', show ? 'true' : 'false');
      b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
    wrap.appendChild(b);
  });

  /* ---------- Autocomplete AJAX (sirkulasi) ---------- */
  $$('.ac-input').forEach((inp) => {
    const form = inp.form;
    const hid = form.elements[inp.dataset.target];
    const list = document.createElement('div');
    list.className = 'ac-list hidden';
    list.setAttribute('role', 'listbox');
    inp.parentElement.appendChild(list);
    inp.setAttribute('role', 'combobox');
    inp.setAttribute('aria-autocomplete', 'list');
    inp.setAttribute('aria-expanded', 'false');
    let timer, ctrl, hl = -1;
    let choices = [];

    function setOpen(open) {
      list.classList.toggle('hidden', !open);
      inp.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open) hl = -1;
    }
    function highlight(i) {
      const nodes = $$('.ac-item:not(.off)', list);
      nodes.forEach((n) => n.classList.remove('hl'));
      if (!nodes.length) { hl = -1; return; }
      hl = (i + nodes.length) % nodes.length;
      nodes[hl].classList.add('hl');
      nodes[hl].scrollIntoView({ block: 'nearest' });
    }
    function choose(it) {
      hid.value = it.id;
      inp.value = it.label;
      setError(inp, '');
      inp.classList.add('is-valid');
      setOpen(false);
      inp.dispatchEvent(new CustomEvent('ac:select', { detail: it, bubbles: true }));
    }
    function note(text) {
      list.innerHTML = '';
      const d = document.createElement('div');
      d.className = 'ac-item off';
      d.textContent = text;
      list.appendChild(d);
      setOpen(true);
    }
    function render(items) {
      list.innerHTML = '';
      choices = [];
      if (!Array.isArray(items) || !items.length) { note('Tidak ada hasil'); return; }
      items.forEach((it) => {
        const d = document.createElement('div');
        d.className = 'ac-item' + (it.disabled ? ' off' : '');
        d.setAttribute('role', 'option');
        const b = document.createElement('strong'); b.textContent = it.label;
        const s = document.createElement('small'); s.textContent = it.sub;
        d.append(b, s);
        if (!it.disabled) {
          choices.push(it);
          d.addEventListener('mousedown', (ev) => { ev.preventDefault(); choose(it); });
        }
        list.appendChild(d);
      });
      setOpen(true);
      highlight(0);
    }
    function search() {
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      if (list.classList.contains('hidden')) note('Mencari…');
      const u = window.APP.base + '/api/cari?type=' + encodeURIComponent(inp.dataset.type) + '&q=' + encodeURIComponent(inp.value.trim());
      fetch(u, { signal: ctrl.signal, credentials: 'same-origin' })
        .then((r) => { if (!r.ok) throw new Error('http'); return r.json(); })
        .then(render)
        .catch((err) => { if (err.name !== 'AbortError') note('Gagal memuat hasil. Coba lagi.'); });
    }
    inp.addEventListener('input', () => { hid.value = ''; inp.classList.remove('is-valid'); clearTimeout(timer); timer = setTimeout(search, 220); });
    inp.addEventListener('focus', search);
    inp.addEventListener('blur', () => setTimeout(() => setOpen(false), 150));
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (list.classList.contains('hidden')) { search(); return; }
        e.preventDefault();
        highlight(hl + (e.key === 'ArrowDown' ? 1 : -1));
      } else if (e.key === 'Enter' && !list.classList.contains('hidden') && hl >= 0 && choices[hl]) {
        e.preventDefault();
        choose(choices[hl]);
      } else if (e.key === 'Escape' && !list.classList.contains('hidden')) {
        e.stopPropagation();
        setOpen(false);
      }
    });
  });

  /* ---------- Filter tabel client-side (dengan empty state) ---------- */
  $$('[data-filter-table]').forEach((inp) => {
    const apply = () => {
      const table = $(inp.dataset.filterTable);
      if (!table || !table.tBodies[0]) return;
      const q = inp.value.trim().toLowerCase();
      const rows = $$('tbody tr', table).filter((r) => !r.classList.contains('filter-empty') && !r.querySelector('td.empty'));
      let shown = 0;
      rows.forEach((r) => {
        const hit = !q || r.textContent.toLowerCase().includes(q);
        r.classList.toggle('hidden', !hit);
        if (hit) shown++;
      });
      let em = $('tbody tr.filter-empty', table);
      if (q && rows.length && !shown) {
        if (!em) {
          em = document.createElement('tr');
          em.className = 'filter-empty';
          const td = document.createElement('td');
          td.className = 'empty';
          td.colSpan = table.tHead && table.tHead.rows[0] ? table.tHead.rows[0].cells.length : 1;
          em.appendChild(td);
          table.tBodies[0].appendChild(em);
        }
        em.firstChild.textContent = 'Tidak ada data yang cocok dengan “' + inp.value.trim() + '”.';
        em.classList.remove('hidden');
      } else if (em) {
        em.classList.add('hidden');
      }
    };
    inp.addEventListener('input', apply);
  });
})();

/* ---------- Mode gelap / terang (tombol switch, persisten) ---------- */
(function () {
  'use strict';
  const KEY = 'perpus-mode';
  const body = document.body;
  const read = () => { try { return localStorage.getItem(KEY); } catch (_) { return null; } };
  const write = (v) => { try { localStorage.setItem(KEY, v); } catch (_) { /* penyimpanan dinonaktifkan */ } };

  const ICON_SUN = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
  const ICON_MOON = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';

  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'mode-toggle';

  const topbar = document.querySelector('.topbar');
  const pubnav = document.querySelector('.pub-nav');
  const loginBox = document.querySelector('.login-form .box');
  if (topbar) {
    btn.classList.add('mode-topbar');
    topbar.insertBefore(btn, topbar.querySelector('.who'));
  } else if (pubnav) {
    btn.classList.add('mode-pubnav');
    pubnav.insertBefore(btn, pubnav.querySelector('.head-actions') || pubnav.querySelector('a.btn'));
  } else if (loginBox) {
    btn.classList.add('mode-login');
    loginBox.appendChild(btn);
  } else {
    btn.classList.add('mode-fab');
    body.appendChild(btn);
  }

  let mode = read() === 'light' ? 'light' : 'dark';
  const render = () => {
    const light = mode === 'light';
    body.classList.toggle('mode-light', light);
    btn.innerHTML = light ? ICON_MOON : ICON_SUN;
    const label = light ? 'Ganti ke mode gelap' : 'Ganti ke mode terang';
    btn.setAttribute('aria-label', label);
    btn.setAttribute('title', label);
    btn.setAttribute('aria-pressed', light ? 'true' : 'false');
  };
  render();
  btn.addEventListener('click', () => {
    mode = mode === 'light' ? 'dark' : 'light';
    write(mode);
    render();
  });
})();

/* ---------- Auto-hide sidebar (hover reveal, fine-pointer / mouse) ---------- */
(function () {
  'use strict';
  const sb = document.getElementById('sidebar');
  if (!sb) return;
  const body = document.body;
  const mq = window.matchMedia ? window.matchMedia('(pointer: fine)') : null;
  const enabled = () => !!(mq && mq.matches);
  let edge = null;
  let hint = null;
  let hideTimer = 0;

  const setPeek = (on) => {
    body.classList.toggle('sb-peek', on);
    if (hint) hint.setAttribute('aria-expanded', on ? 'true' : 'false');
  };
  const reveal = () => { clearTimeout(hideTimer); hideTimer = 0; setPeek(true); };
  const hideNow = () => { clearTimeout(hideTimer); hideTimer = 0; setPeek(false); };
  const scheduleHide = () => {
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => { hideTimer = 0; setPeek(false); }, 260);
  };

  const ensureEdge = () => {
    if (edge) return;
    edge = document.createElement('div');
    edge.className = 'sb-edge';
    hint = document.createElement('button');
    hint.type = 'button';
    hint.className = 'sb-hint';
    hint.setAttribute('aria-label', 'Buka menu navigasi');
    hint.setAttribute('aria-expanded', 'false');
    hint.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>';
    edge.appendChild(hint);
    body.appendChild(edge);
    edge.addEventListener('mouseenter', reveal);
    edge.addEventListener('mouseleave', scheduleHide);
    hint.addEventListener('click', reveal);
    hint.addEventListener('focus', reveal);
  };

  sb.addEventListener('mouseenter', () => { if (enabled()) reveal(); });
  sb.addEventListener('mouseleave', () => { if (enabled()) scheduleHide(); });
  sb.addEventListener('focusin', () => { if (enabled()) reveal(); });
  sb.addEventListener('focusout', () => { if (enabled()) scheduleHide(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && enabled() && !document.querySelector('.modal.open')) hideNow();
  });

  const sync = () => { if (enabled()) ensureEdge(); else hideNow(); };
  if (mq) {
    if (mq.addEventListener) mq.addEventListener('change', sync);
    else if (mq.addListener) mq.addListener(sync);
  }
  sync();
})();

/* ---------- Efek gerak latar (opt-in, default statis; hormati sentuh/reduced-motion) ---------- */
(function () {
  'use strict';
  const KEY = 'perpus-gerak';
  const body = document.body;
  const read = () => { try { return localStorage.getItem(KEY) === '1'; } catch (_) { return false; } };
  const write = (v) => { try { localStorage.setItem(KEY, v ? '1' : '0'); } catch (_) { /* penyimpanan dinonaktifkan */ } };
  const fine = window.matchMedia ? window.matchMedia('(pointer: fine)') : null;
  const reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  // Gerak hanya mungkin pada fine-pointer & tanpa prefers-reduced-motion.
  const allowed = () => !!(fine && fine.matches) && !(reduce && reduce.matches);
  let on = read();

  const apply = () => {
    const active = on && allowed();
    body.classList.toggle('gerak', active);
    const toggle = document.querySelector('[data-gerak-toggle]');
    const note = document.querySelector('[data-gerak-note]');
    if (toggle) {
      toggle.checked = active;
      toggle.disabled = !allowed();
    }
    if (note) {
      note.textContent = !allowed()
        ? 'Perangkat ini memakai latar statis (layar sentuh atau preferensi kurangi gerak).'
        : (active ? 'Efek gerak aktif — latar bergerak lembut.' : 'Efek gerak nonaktif — latar diam.');
    }
  };
  apply();

  const toggle = document.querySelector('[data-gerak-toggle]');
  if (toggle) {
    toggle.addEventListener('change', () => { on = toggle.checked; write(on); apply(); });
  }
  if (fine && fine.addEventListener) fine.addEventListener('change', apply);
  if (reduce && reduce.addEventListener) reduce.addEventListener('change', apply);
})();
