/* ===== Form Tambah/Edit Buku: unggah cover + pratinjau langsung =====
   Pratinjau memakai komponen .cover yang sama dengan E-Catalog anggota,
   jadi yang terlihat di form = yang akan dilihat anggota. */
(function () {
  'use strict';
  const field = document.getElementById('coverField');
  if (!field) return;
  const form = field.closest('form');
  const modal = field.closest('.modal');
  const $ = (id) => document.getElementById(id);
  const input = $('coverInput'), drop = $('coverDrop'), preview = $('coverPreview');
  const meta = $('coverMeta'), nameEl = $('coverName'), clearBtn = $('coverClear');
  const removeFlag = $('coverRemove'), errBox = $('coverError');
  const pvTitle = $('coverPvTitle'), pvAuthor = $('coverPvAuthor'), dzMain = $('coverDzMain');
  const MAX = +field.dataset.max || 2 * 1024 * 1024;
  const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

  let current = null;   // URL cover yang sudah tersimpan (mode edit)
  let objUrl = null;    // URL sementara untuk file yang baru dipilih

  const fmt = (n) => (n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB');

  function setError(msg) {
    errBox.textContent = msg || '';
    errBox.classList.toggle('hidden', !msg);
    drop.classList.toggle('is-invalid', !!msg);
  }
  function revoke() { if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; } }
  function showImage(src) {
    const old = preview.querySelector('img');
    if (old) old.remove();
    if (!src) { preview.classList.remove('has-img'); return; }
    const img = document.createElement('img');
    img.alt = '';
    img.addEventListener('error', () => { img.remove(); preview.classList.remove('has-img'); });
    img.src = src;
    preview.append(img);
    preview.classList.add('has-img');
  }
  function syncText() {
    pvTitle.textContent = (form.elements.judul.value || '').trim() || 'Judul buku';
    pvAuthor.textContent = (form.elements.penulis.value || '').trim() || 'Penulis';
  }

  /** Satu fungsi menentukan seluruh tampilan dari 3 keadaan: file baru / cover tersimpan / dihapus / kosong. */
  function render() {
    const file = input.files && input.files[0];
    const removed = removeFlag.value === '1';
    if (dzMain) dzMain.textContent = (file || (current && !removed)) ? 'Ganti gambar' : 'Pilih gambar';
    if (file) {
      revoke();
      objUrl = URL.createObjectURL(file);
      showImage(objUrl);
      nameEl.textContent = file.name + ' · ' + fmt(file.size);
      clearBtn.textContent = 'Batal pilih';
      meta.classList.remove('hidden');
    } else if (current && !removed) {
      revoke();
      showImage(current);
      nameEl.textContent = 'Cover saat ini';
      clearBtn.textContent = 'Hapus cover';
      meta.classList.remove('hidden');
    } else if (current && removed) {
      revoke();
      showImage(null);
      nameEl.textContent = 'Cover akan dihapus saat disimpan';
      clearBtn.textContent = 'Batalkan';
      meta.classList.remove('hidden');
    } else {
      revoke();
      showImage(null);
      meta.classList.add('hidden');
    }
  }

  function take(file) {
    setError('');
    if (!file) return;
    if (TYPES.indexOf(file.type) === -1) { input.value = ''; setError('Cover harus berupa gambar JPG, PNG, atau WebP.'); render(); return; }
    if (file.size > MAX) { input.value = ''; setError('Ukuran cover ' + fmt(file.size) + ' melebihi batas 2 MB.'); render(); return; }
    removeFlag.value = '0';
    render();
  }

  input.addEventListener('change', () => take(input.files && input.files[0]));
  clearBtn.addEventListener('click', () => {
    setError('');
    if (input.files && input.files.length) { input.value = ''; }
    else if (removeFlag.value === '1') { removeFlag.value = '0'; }
    else if (current) { removeFlag.value = '1'; }
    render();
  });

  // Seret & lepas
  ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('drag'); }));
  ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.remove('drag'); }));
  drop.addEventListener('drop', (e) => {
    const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (!f) return;
    try {
      const dt = new DataTransfer();
      dt.items.add(f);
      input.files = dt.files;
    } catch (_) { setError('Peramban ini tidak mendukung seret & lepas. Gunakan tombol Pilih gambar.'); return; }
    take(f);
  });

  const desc = form.elements.deskripsi, count = $('descCount');
  const syncCount = () => {
    if (!desc || !count) return;
    count.textContent = desc.value.length;
    count.parentNode.classList.toggle('near', desc.value.length >= 900);
  };
  if (desc) desc.addEventListener('input', syncCount);

  form.elements.judul.addEventListener('input', syncText);
  form.elements.penulis.addEventListener('input', syncText);

  // Setiap modal dibuka (tambah / edit): atur ulang seluruh keadaan dari data baris.
  modal.addEventListener('modal:open', (e) => {
    const d = e.detail;
    input.value = '';
    removeFlag.value = '0';
    current = d && d.cover_url ? d.cover_url : null;
    preview.style.setProperty('--h', d && d.id ? (d.id * 47) % 360 : 180);
    setError('');
    syncText();
    syncCount();
    render();
    // Fokus awal ke kolom isian (bukan ke input file tersembunyi)
    setTimeout(() => { const f = d && d.id ? form.elements.judul : form.elements.kode_buku; if (f) f.focus(); }, 90);
  });
  syncText();
})();
