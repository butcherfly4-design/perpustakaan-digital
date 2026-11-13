/* ===== Generator QR Code (tanpa library eksternal) =====
 * Mode byte (UTF-8), versi 1–10 dipilih otomatis, koreksi galat L/M/Q/H, pemilihan mask otomatis.
 * Kapasitas maksimum (byte): L 271 · M 213 · Q 151 · H 119 — jauh di atas kebutuhan URL/kode buku.
 *
 *   QR.encode('teks', 'M')  -> { size, modules }   modules[y][x] === true bila modul gelap
 *   QR.svg('teks', { ecc: 'M', border: 2 })        -> string <svg> siap tempel
 */
(function (root) {
  'use strict';

  var MAX_VERSION = 10;
  var ECC_ORD = { L: 0, M: 1, Q: 2, H: 3 };
  var ECC_FMT = { L: 1, M: 0, Q: 3, H: 2 };
  // Indeks = nomor versi (indeks 0 tidak dipakai).
  var ECC_PER_BLOCK = {
    L: [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18],
    M: [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26],
    Q: [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24],
    H: [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28]
  };
  var NUM_BLOCKS = {
    L: [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4],
    M: [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5],
    Q: [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8],
    H: [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8]
  };

  /* ---------- Util ---------- */
  function utf8(str) {
    var out = [];
    var s = unescape(encodeURIComponent(String(str)));
    for (var i = 0; i < s.length; i++) out.push(s.charCodeAt(i));
    return out;
  }
  function bit(x, i) { return ((x >>> i) & 1) !== 0; }

  function rawModules(ver) {
    var r = (16 * ver + 128) * ver + 64;
    if (ver >= 2) {
      var na = Math.floor(ver / 7) + 2;
      r -= (25 * na - 10) * na - 55;
      if (ver >= 7) r -= 36;
    }
    return r;
  }
  function dataCodewords(ver, ecc) {
    return Math.floor(rawModules(ver) / 8) - ECC_PER_BLOCK[ecc][ver] * NUM_BLOCKS[ecc][ver];
  }

  /* ---------- Reed–Solomon di GF(256) ---------- */
  function gfMul(x, y) {
    var z = 0;
    for (var i = 7; i >= 0; i--) {
      z = (z << 1) ^ ((z >>> 7) * 0x11D);
      z ^= ((y >>> i) & 1) * x;
    }
    return z;
  }
  function rsDivisor(degree) {
    var res = [];
    for (var i = 0; i < degree - 1; i++) res.push(0);
    res.push(1);
    var rootv = 1;
    for (var k = 0; k < degree; k++) {
      for (var j = 0; j < res.length; j++) {
        res[j] = gfMul(res[j], rootv);
        if (j + 1 < res.length) res[j] ^= res[j + 1];
      }
      rootv = gfMul(rootv, 0x02);
    }
    return res;
  }
  function rsRemainder(data, div) {
    var res = div.map(function () { return 0; });
    data.forEach(function (b) {
      var factor = b ^ res.shift();
      res.push(0);
      div.forEach(function (coef, i) { res[i] ^= gfMul(coef, factor); });
    });
    return res;
  }

  /* ---------- Data -> codeword (+ ECC, interleave) ---------- */
  function buildCodewords(bytes, ver, ecc) {
    var bits = [];
    function put(val, len) { for (var i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1); }
    put(0x4, 4);                         // mode byte
    put(bytes.length, ver <= 9 ? 8 : 16);
    bytes.forEach(function (b) { put(b, 8); });

    var cap = dataCodewords(ver, ecc) * 8;
    put(0, Math.min(4, cap - bits.length));      // terminator
    while (bits.length % 8) bits.push(0);
    var data = [];
    for (var i = 0; i < bits.length; i += 8) {
      var v = 0;
      for (var j = 0; j < 8; j++) v = (v << 1) | bits[i + j];
      data.push(v);
    }
    for (var pad = 0xEC; data.length < cap / 8; pad ^= 0xEC ^ 0x11) data.push(pad);

    var nb = NUM_BLOCKS[ecc][ver];
    var eccLen = ECC_PER_BLOCK[ecc][ver];
    var raw = Math.floor(rawModules(ver) / 8);
    var nShort = nb - (raw % nb);
    var shortLen = Math.floor(raw / nb);
    var div = rsDivisor(eccLen);
    var blocks = [];
    for (var b = 0, k = 0; b < nb; b++) {
      var dat = data.slice(k, k + shortLen - eccLen + (b < nShort ? 0 : 1));
      k += dat.length;
      var e = rsRemainder(dat, div);
      if (b < nShort) dat.push(0);
      blocks.push(dat.concat(e));
    }
    var out = [];
    for (var x = 0; x < blocks[0].length; x++) {
      for (var y = 0; y < blocks.length; y++) {
        if (x !== shortLen - eccLen || y >= nShort) out.push(blocks[y][x]);
      }
    }
    return out;
  }

  /* ---------- Matriks ---------- */
  function Matrix(ver, ecc) {
    this.ver = ver;
    this.ecc = ecc;
    this.size = ver * 4 + 17;
    this.m = [];
    this.fn = [];
    for (var y = 0; y < this.size; y++) {
      var r = [], f = [];
      for (var x = 0; x < this.size; x++) { r.push(false); f.push(false); }
      this.m.push(r);
      this.fn.push(f);
    }
  }
  Matrix.prototype.setFn = function (x, y, dark) {
    this.m[y][x] = dark;
    this.fn[y][x] = true;
  };
  Matrix.prototype.drawFunctionPatterns = function () {
    var s = this.size, i;
    for (i = 0; i < s; i++) { this.setFn(6, i, i % 2 === 0); this.setFn(i, 6, i % 2 === 0); }
    this.finder(3, 3); this.finder(s - 4, 3); this.finder(3, s - 4);
    var pos = this.alignPositions(), n = pos.length;
    for (i = 0; i < n; i++) {
      for (var j = 0; j < n; j++) {
        if ((i === 0 && j === 0) || (i === 0 && j === n - 1) || (i === n - 1 && j === 0)) continue;
        this.align(pos[i], pos[j]);
      }
    }
    this.formatBits(0);
    this.versionBits();
  };
  Matrix.prototype.finder = function (cx, cy) {
    for (var dy = -4; dy <= 4; dy++) {
      for (var dx = -4; dx <= 4; dx++) {
        var d = Math.max(Math.abs(dx), Math.abs(dy)), x = cx + dx, y = cy + dy;
        if (x >= 0 && x < this.size && y >= 0 && y < this.size) this.setFn(x, y, d !== 2 && d !== 4);
      }
    }
  };
  Matrix.prototype.align = function (cx, cy) {
    for (var dy = -2; dy <= 2; dy++) {
      for (var dx = -2; dx <= 2; dx++) this.setFn(cx + dx, cy + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
    }
  };
  Matrix.prototype.alignPositions = function () {
    var ver = this.ver;
    if (ver === 1) return [];
    var n = Math.floor(ver / 7) + 2;
    var step = Math.ceil((ver * 4 + 4) / (n * 2 - 2)) * 2;
    var res = [6];
    for (var p = this.size - 7; res.length < n; p -= step) res.splice(1, 0, p);
    return res;
  };
  Matrix.prototype.formatBits = function (mask) {
    var data = (ECC_FMT[this.ecc] << 3) | mask, rem = data, i, s = this.size;
    for (i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
    var bits = ((data << 10) | rem) ^ 0x5412;
    for (i = 0; i <= 5; i++) this.setFn(8, i, bit(bits, i));
    this.setFn(8, 7, bit(bits, 6));
    this.setFn(8, 8, bit(bits, 7));
    this.setFn(7, 8, bit(bits, 8));
    for (i = 9; i < 15; i++) this.setFn(14 - i, 8, bit(bits, i));
    for (i = 0; i < 8; i++) this.setFn(s - 1 - i, 8, bit(bits, i));
    for (i = 8; i < 15; i++) this.setFn(8, s - 15 + i, bit(bits, i));
    this.setFn(8, s - 8, true);
  };
  Matrix.prototype.versionBits = function () {
    if (this.ver < 7) return;
    var rem = this.ver, i;
    for (i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1F25);
    var bits = (this.ver << 12) | rem;
    for (i = 0; i < 18; i++) {
      var c = bit(bits, i), a = this.size - 11 + (i % 3), b = Math.floor(i / 3);
      this.setFn(a, b, c);
      this.setFn(b, a, c);
    }
  };
  Matrix.prototype.drawCodewords = function (data) {
    var s = this.size, i = 0;
    for (var right = s - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (var vert = 0; vert < s; vert++) {
        for (var j = 0; j < 2; j++) {
          var x = right - j;
          var up = ((right + 1) & 2) === 0;
          var y = up ? s - 1 - vert : vert;
          if (!this.fn[y][x] && i < data.length * 8) {
            this.m[y][x] = bit(data[i >>> 3], 7 - (i & 7));
            i++;
          }
        }
      }
    }
  };
  Matrix.prototype.applyMask = function (mask) {
    for (var y = 0; y < this.size; y++) {
      for (var x = 0; x < this.size; x++) {
        var inv;
        switch (mask) {
          case 0: inv = (x + y) % 2 === 0; break;
          case 1: inv = y % 2 === 0; break;
          case 2: inv = x % 3 === 0; break;
          case 3: inv = (x + y) % 3 === 0; break;
          case 4: inv = (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; break;
          case 5: inv = (x * y) % 2 + (x * y) % 3 === 0; break;
          case 6: inv = ((x * y) % 2 + (x * y) % 3) % 2 === 0; break;
          default: inv = ((x + y) % 2 + (x * y) % 3) % 2 === 0;
        }
        if (!this.fn[y][x] && inv) this.m[y][x] = !this.m[y][x];
      }
    }
  };

  /* ---------- Penalti mask ---------- */
  Matrix.prototype.penalty = function () {
    var s = this.size, m = this.m, res = 0, x, y, self = this;
    function addHist(run, h) { if (h[0] === 0) run += s; h.pop(); h.unshift(run); }
    function count(h) {
      var n = h[1];
      var core = n > 0 && h[2] === n && h[3] === n * 3 && h[4] === n && h[5] === n;
      return (core && h[0] >= n * 4 && h[6] >= n ? 1 : 0) + (core && h[6] >= n * 4 && h[0] >= n ? 1 : 0);
    }
    function terminate(color, run, h) {
      if (color) { addHist(run, h); run = 0; }
      run += s;
      addHist(run, h);
      return count(h);
    }
    function scan(get) {
      for (var a = 0; a < s; a++) {
        var color = false, run = 0, h = [0, 0, 0, 0, 0, 0, 0];
        for (var b = 0; b < s; b++) {
          var v = get(a, b);
          if (v === color) {
            run++;
            if (run === 5) res += 3; else if (run > 5) res++;
          } else {
            addHist(run, h);
            if (!color) res += count(h) * 40;
            color = v;
            run = 1;
          }
        }
        res += terminate(color, run, h) * 40;
      }
    }
    scan(function (a, b) { return m[a][b]; });
    scan(function (a, b) { return m[b][a]; });
    for (y = 0; y < s - 1; y++) {
      for (x = 0; x < s - 1; x++) {
        var c = m[y][x];
        if (c === m[y][x + 1] && c === m[y + 1][x] && c === m[y + 1][x + 1]) res += 3;
      }
    }
    var dark = 0;
    for (y = 0; y < s; y++) for (x = 0; x < s; x++) if (m[y][x]) dark++;
    var total = s * s;
    res += (Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1) * 10;
    void self;
    return res;
  };

  /* ---------- API ---------- */
  function encode(text, eccLevel) {
    var ecc = ECC_ORD.hasOwnProperty(eccLevel) ? eccLevel : 'M';
    var bytes = utf8(text);
    var ver = 0;
    for (var v = 1; v <= MAX_VERSION; v++) {
      var lenBits = v <= 9 ? 8 : 16;
      if (4 + lenBits + bytes.length * 8 <= dataCodewords(v, ecc) * 8) { ver = v; break; }
    }
    if (!ver) throw new Error('Teks terlalu panjang untuk QR (maks. versi ' + MAX_VERSION + ').');

    var mx = new Matrix(ver, ecc);
    mx.drawFunctionPatterns();
    mx.drawCodewords(buildCodewords(bytes, ver, ecc));

    var best = 0, bestPen = Infinity;
    for (var mask = 0; mask < 8; mask++) {
      mx.applyMask(mask);
      mx.formatBits(mask);
      var p = mx.penalty();
      if (p < bestPen) { bestPen = p; best = mask; }
      mx.applyMask(mask);
    }
    mx.applyMask(best);
    mx.formatBits(best);
    return { size: mx.size, version: ver, modules: mx.m };
  }

  function svg(text, opt) {
    opt = opt || {};
    var q = encode(text, opt.ecc || 'M');
    var border = opt.border === undefined ? 2 : opt.border;
    var dim = q.size + border * 2;
    var d = [];
    for (var y = 0; y < q.size; y++) {
      var x = 0;
      while (x < q.size) {
        if (!q.modules[y][x]) { x++; continue; }
        var start = x;
        while (x < q.size && q.modules[y][x]) x++;
        d.push('M' + (start + border) + ',' + (y + border) + 'h' + (x - start) + 'v1h-' + (x - start) + 'z');
      }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + dim + ' ' + dim + '" shape-rendering="crispEdges" role="img" aria-label="' +
      String(opt.label || 'Kode QR').replace(/[&<>"]/g, '') + '">' +
      '<rect width="100%" height="100%" fill="' + (opt.light || '#fff') + '"/>' +
      '<path d="' + d.join('') + '" fill="' + (opt.dark || '#000') + '"/></svg>';
  }

  var api = { encode: encode, svg: svg };
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else root.QR = api;
})(typeof window !== 'undefined' ? window : this);
