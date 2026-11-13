/* Chart SVG buatan sendiri untuk analitik. Tanpa library. */
(function () {
  var NS = 'http://www.w3.org/2000/svg';
  var warna = ['#4f7cff', '#22b07d', '#f5b301', '#e5484d', '#8b5cf6', '#0ea5e9'];
  var el = function (id) { return document.getElementById(id); };

  function svg(w, h) {
    var s = document.createElementNS(NS, 'svg');
    s.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    s.setAttribute('role', 'img');
    s.style.width = '100%';
    s.style.height = 'auto';
    return s;
  }
  function node(tag, attrs, text) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function tip(n, label) { n.appendChild(node('title', {}, label)); }

  function drawSeri(host, seri) {
    host.innerHTML = '';
    if (!seri.labels.length) { host.innerHTML = '<p class="muted">Tidak ada transaksi pada rentang ini.</p>'; return; }
    var W = 640, H = 260, pad = 34;
    var max = Math.max(1, Math.max.apply(null, seri.pinjam.concat(seri.kembali)));
    var s = svg(W, H);
    var groupW = (W - pad * 2) / seri.labels.length;
    seri.labels.forEach(function (label, i) {
      var x = pad + i * groupW;
      [['pinjam', '#4f7cff', 0], ['kembali', '#22b07d', 1]].forEach(function (pair) {
        var v = seri[pair[0]][i];
        var h = (H - pad * 2) * v / max;
        var bw = Math.min(22, groupW / 2 - 4);
        var rect = node('rect', { x: x + groupW / 2 - bw + pair[2] * bw, y: H - pad - h, width: bw, height: Math.max(1, h), rx: 3, fill: pair[1] });
        tip(rect, label + ' — ' + pair[0] + ': ' + v);
        s.appendChild(rect);
      });
      var t = node('text', { x: x + groupW / 2, y: H - 10, 'text-anchor': 'middle', 'font-size': 10, fill: '#667' }, label);
      s.appendChild(t);
    });
    s.appendChild(node('line', { x1: pad, y1: H - pad, x2: W - pad, y2: H - pad, stroke: '#dde' }));
    host.appendChild(s);
  }

  function drawDonut(host, rows) {
    host.innerHTML = '';
    var total = rows.reduce(function (a, r) { return a + Number(r.pinjam); }, 0);
    if (!total) { host.innerHTML = '<p class="muted">Belum ada peminjaman pada rentang ini.</p>'; return; }
    var s = svg(220, 220), cx = 110, cy = 110, r = 80, C = 2 * Math.PI * r, off = 0;
    rows.forEach(function (row, i) {
      var v = Number(row.pinjam);
      if (!v) return;
      var frac = v / total;
      var c = node('circle', { cx: cx, cy: cy, r: r, fill: 'none', stroke: warna[i % warna.length], 'stroke-width': 30,
        'stroke-dasharray': (frac * C) + ' ' + C, 'stroke-dashoffset': -off * C, transform: 'rotate(-90 ' + cx + ' ' + cy + ')' });
      tip(c, row.nama_kategori + ': ' + v + ' peminjaman');
      s.appendChild(c);
      off += frac;
    });
    s.appendChild(node('text', { x: cx, y: cy + 5, 'text-anchor': 'middle', 'font-size': 20, 'font-weight': 700, fill: '#223' }, String(total)));
    host.appendChild(s);
    var legend = document.createElement('ul');
    legend.className = 'md-legend';
    rows.forEach(function (row, i) {
      var li = document.createElement('li');
      li.innerHTML = '<i style="background:' + warna[i % warna.length] + '"></i> ' + row.nama_kategori + ' <b>' + row.pinjam + '</b>';
      legend.appendChild(li);
    });
    host.appendChild(legend);
  }

  function drawBars(host, rows, key, labelKey) {
    host.innerHTML = '';
    if (!rows.length) { host.innerHTML = '<p class="muted">Belum ada data pada rentang ini.</p>'; return; }
    var max = Math.max.apply(null, rows.map(function (r) { return Number(r.n); }));
    rows.forEach(function (row) {
      var div = document.createElement('div');
      div.className = 'md-hbar';
      div.innerHTML = '<span class="md-hbar-label" title="' + row[labelKey].replace(/"/g, '&quot;') + '">' + row[labelKey] + '</span>' +
        '<span class="md-hbar-track"><i style="width:' + Math.max(3, Number(row.n) / max * 100) + '%"></i></span>' +
        '<b>' + row.n + '</b>';
      host.appendChild(div);
    });
  }

  function renderKpi(kpi) {
    var kartu = [
      ['Total buku', kpi.buku], ['Anggota aktif', kpi.anggota], ['Tersedia', kpi.tersedia],
      ['Dipinjam', kpi.dipinjam], ['Dikembalikan', kpi.kembali], ['Terlambat', kpi.terlambat],
    ];
    el('md-kpi').innerHTML = kartu.map(function (k) {
      return '<div class="card md-kpi"><span class="muted">' + k[0] + '</span><strong>' + Number(k[1]).toLocaleString('id-ID') + '</strong></div>';
    }).join('');
  }

  function load() {
    var f = document.getElementById('md-analytics-filter');
    var q = new URLSearchParams(new FormData(f));
    el('md-analytics-loading').hidden = false;
    fetch(window.APP.base + '/api/analitik?' + q.toString(), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        el('md-analytics-loading').hidden = true;
        renderKpi(d.kpi);
        drawSeri(el('md-chart-seri'), d.seri);
        drawDonut(el('md-chart-kategori'), d.kategori);
        drawBars(el('md-top-buku'), d.topBuku, 'n', 'judul');
        drawBars(el('md-top-anggota'), d.topAnggota, 'n', 'nama');
      })
      .catch(function () {
        el('md-analytics-loading').hidden = true;
        el('md-kpi').innerHTML = '<p class="muted">Gagal memuat data. Coba lagi.</p>';
      });
  }

  var form = document.getElementById('md-analytics-filter');
  if (form) { form.addEventListener('submit', function (e) { e.preventDefault(); load(); }); load(); }
})();