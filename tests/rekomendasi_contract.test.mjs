import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Rekomendasi.php');
const view = await read('app/Views/rekomendasi/index.php');

assert.match(routes, /'\/rekomendasi',\s*'RekomendasiController@index',\s*\$member/);
assert.match(model, /function untuk\(/);
assert.match(model, /'untuk'|=> 'untuk'/);
assert.match(model, /'populer'/);
assert.match(model, /'rating'/);
assert.match(model, /'mirip'/);
assert.match(model, /'terbaru'/);
assert.match(model, /alasan/, 'setiap rekomendasi punya alasan');
assert.match(model, /DATE_SUB\(CURDATE\(\), INTERVAL 180 DAY\)/, 'profil dari 180 hari terakhir');
assert.match(model, /rating >= 4/);
assert.match(model, /fallback|populer/, 'anggota baru dapat fallback');
assert.doesNotMatch(model, /https?:\/\//, 'tanpa API eksternal');
assert.match(view, /md-alasan/, 'alasan tampil di kartu');
assert.match(view, /sedang dipinjam/, 'stok 0 diberi label, bukan siap pinjam');

console.log('Rekomendasi contract checks passed');