import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (file) => readFile(resolve(root, file), 'utf8');
const QR = createRequire(import.meta.url)(resolve(root, 'public/assets/js/qr.js'));

const routes = await read('app/Config/routes.php');
const schema = await read('database/database.sql');
const model = await read('app/Models/Wishlist.php');
const ctrl = await read('app/Controllers/WishlistController.php');
const panel = await read('app/Views/layouts/panel.php');
const catalog = await read('app/Views/catalog/index.php');
const auth = await read('app/Core/Auth.php');
const login = await read('app/Controllers/AuthController.php');

/* ---------- Route & akses ---------- */
assert.match(routes, /'\/wishlist',\s*'WishlistController@index',\s*\$member/, 'wishlist hanya untuk anggota');
assert.match(routes, /'\/wishlist\/tambah',\s*'WishlistController@tambah',\s*\$member/);
assert.match(routes, /'\/wishlist\/hapus',\s*'WishlistController@hapus',\s*\$member/);
assert.match(routes, /'\/scan',\s*'WishlistController@scanner',\s*\$member/);
assert.match(routes, /'\/scan\/\{kode\}',\s*'WishlistController@scan',\s*\$auth/, 'QR harus bisa dibuka semua yang login');
assert.match(routes, /'\/buku\/qr',\s*'BukuController@qr',\s*\$staff/, 'label QR hanya untuk staf');

/* ---------- Skema ---------- */
assert.match(schema, /CREATE TABLE IF NOT EXISTS wishlist/);
assert.match(schema, /UNIQUE KEY uq_wishlist \(anggota_id, buku_id\)/, 'satu buku hanya sekali per anggota');
assert.match(schema, /INSERT IGNORE INTO pengaturan/, 'impor ulang tidak boleh berhenti di data pengaturan');
assert.ok(schema.indexOf('INSERT IGNORE INTO pengaturan') < schema.indexOf('CREATE TABLE IF NOT EXISTS wishlist'));

/* ---------- Keamanan & aturan bisnis ---------- */
assert.match(ctrl, /user\(\)\['anggota_id'\]/, 'anggota_id harus dari sesi, bukan input browser');
assert.doesNotMatch(ctrl, /\$_POST\['anggota_id'\]|int\('anggota_id'\)/);
assert.match(model, /INSERT IGNORE INTO wishlist/, 'penambahan harus idempotent');
assert.match(model, /const MAKS = \d+/, 'wishlist perlu batas jumlah');
assert.match(ctrl, /preg_match\('\/\^\[A-Z0-9\\-\]\{2,20\}\$\/'/, 'kode dari URL harus divalidasi');
assert.match(ctrl, /\/buku\?q=/, 'staf yang memindai diarahkan ke Data Buku');
assert.match(auth, /Session::set\('intended'/, 'tujuan sebelum login harus diingat');
assert.match(login, /safePath\(Session::get\('intended'/, 'redirect setelah login wajib lewat filter path aman');
assert.doesNotMatch(await read('app/Models/Wishlist.php'), /UPDATE buku/, 'wishlist tidak boleh mengubah stok');

/* ---------- UI ---------- */
assert.match(panel, /'\/wishlist',\s*'wishlist'/, 'menu wishlist');
assert.match(panel, /'\/scan',\s*'scan'/, 'menu scan');
assert.match(catalog, /id="wishForm"/, 'tombol wishlist di detail buku');
assert.match(catalog, /window\.WISHLIST/);
for (const f of ['public/assets/js/scan.js', 'public/assets/js/qr-label.js', 'app/Views/wishlist/index.php',
  'app/Views/wishlist/scan.php', 'app/Views/wishlist/hasil.php', 'app/Views/buku/qr.php']) {
  assert.ok((await read(f)).length > 200, `${f} harus ada dan terisi`);
}
const scanJs = await read('public/assets/js/scan.js');
assert.match(scanJs, /BarcodeDetector/);
assert.match(scanJs, /isSecureContext/, 'kamera butuh konteks aman; pengguna harus diberi tahu');
assert.match(scanJs, /pagehide/, 'kamera harus dimatikan saat halaman ditinggalkan');

/* ---------- Generator QR ---------- */
const q = QR.encode('BK-001', 'M');
assert.equal(q.version, 1);
assert.equal(q.size, 21);
const dark = (x, y) => q.modules[y][x];
for (const [ox, oy] of [[0, 0], [14, 0], [0, 14]]) {            // tiga pola finder 7×7
  for (let d = 0; d < 7; d++) {
    for (const [x, y] of [[ox + d, oy], [ox + d, oy + 6], [ox, oy + d], [ox + 6, oy + d]]) assert.ok(dark(x, y), 'cincin finder gelap');
  }
  assert.ok(!dark(ox + 1, oy + 1) && dark(ox + 3, oy + 3), 'finder: cincin terang lalu inti gelap');
}
for (let i = 8; i <= 12; i++) assert.equal(dark(i, 6), i % 2 === 0, 'pola timing horizontal');
assert.ok(dark(8, q.size - 8), 'modul gelap tetap');
assert.deepEqual(QR.encode('BK-001', 'M').modules, q.modules, 'hasil harus deterministik');
assert.ok(QR.encode('http://192.168.1.5/perpustakaan-mvc/scan/BK-001', 'M').version <= 4, 'URL khas muat di versi kecil');
assert.throws(() => QR.encode('x'.repeat(300), 'L'), /terlalu panjang/);
const svg = QR.svg('BK-001', { label: 'QR buku BK-001' });
assert.match(svg, /^<svg [^>]*viewBox="0 0 25 25"/, 'versi 1 = 21 modul + margin 2 di tiap sisi');
assert.match(svg, /aria-label="QR buku BK-001"/);

console.log('Wishlist + QR contract checks passed');
