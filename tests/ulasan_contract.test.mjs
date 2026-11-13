import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Ulasan.php');
const ctrl = await read('app/Controllers/UlasanController.php');
const detail = await read('app/Views/ulasan/detail.php');
const admin = await read('app/Views/ulasan/admin.php');
const catalog = await read('app/Views/catalog/index.php');
const catalogJs = await read('public/assets/js/catalog.js');

assert.match(routes, /'\/buku\/\{kode\}',\s*'UlasanController@detail'/);
assert.match(routes, /'\/ulasan\/simpan',\s*'UlasanController@simpan',\s*\['role:anggota'\]/);
assert.match(routes, /'\/ulasan\/hapus',\s*'UlasanController@hapus',\s*\['role:anggota'\]/);
assert.match(routes, /'\/ulasan\/admin',\s*'UlasanController@admin',\s*\$staff/);
assert.match(routes, /'\/ulasan\/moderasi',\s*'UlasanController@moderasi',\s*\$staff/);
assert.match(routes, /'\/api\/ulasan\/\{bukuId\}'/);
assert.ok(routes.indexOf("'/buku/qr'") < routes.indexOf("'/buku/{kode}'"), '/buku/qr harus lebih dulu didaftarkan');

assert.match(model, /\$rating < 1 \|\| \$rating > 5/);
assert.match(model, /WHERE buku_id=\? AND status='aktif'/, 'rata-rata hanya ulasan aktif');
assert.match(model, /WHERE id=\? AND anggota_id=\?/, 'hapus hanya milik sendiri');
assert.match(model, /FOR UPDATE/, 'upsert anti-duplikat dalam transaksi');
assert.doesNotMatch(ctrl, /\$_POST\['anggota_id'\]/, 'anggota_id dari sesi');
assert.match(ctrl, /user\(\)\['anggota_id'\]/);
assert.match(ctrl, /preg_match\('\/\^\[A-Z0-9\\-\]\{2,20\}\$\/'/, 'kode buku divalidasi');

assert.match(detail, /id="md-star-form"/);
assert.match(detail, /id="md-ulasan-list"/);
assert.match(detail, /name="rating"/);
assert.match(admin, /Moderasi Ulasan/);
assert.match(catalog, /id="dRating"/, 'wadah rating di modal katalog');
assert.match(catalogJs, /api\/ulasan\//, 'rating dimuat dari API baru');

console.log('Ulasan contract checks passed');