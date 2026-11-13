import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Inventori.php');
const ctrl = await read('app/Controllers/InventoriController.php');
const view = await read('app/Views/inventori/index.php');
const riwayat = await read('app/Views/inventori/riwayat.php');

assert.match(routes, /'\/inventori',\s*'InventoriController@index',\s*\$staff/);
assert.match(routes, /'\/inventori\/sesuaikan',\s*'InventoriController@sesuaikan',\s*\$staff/);
assert.match(routes, /'\/inventori\/riwayat',\s*'InventoriController@riwayat',\s*\$staff/);
assert.match(model, /const JENIS = \['rusak',\s*'hilang',\s*'perawatan',\s*'perbaikan',\s*'ditemukan',\s*'penyesuaian'\]/);
assert.match(model, /FOR UPDATE/);
assert.match(model, /INSERT INTO inventori_log/);
assert.match(model, /pinjamAktif/, 'hilang ditolak bila ada pinjaman aktif');
assert.match(model, /stok_minimum/);
assert.match(model, /function menipis\(/);
assert.match(model, /stok < \$jumlah/, 'rusak/perawatan hanya dari stok tersedia');
assert.doesNotMatch(ctrl, /\$_POST\['user_id'\]/);
assert.match(ctrl, /user\(\)\['id'\]/);
assert.match(view, /name="jenis"/);
assert.match(view, /value="penyesuaian"/);
assert.match(view, /stok_rusak/);
assert.match(riwayat, /inventori_log|riwayat/i);

console.log('Inventori contract checks passed');