import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Reservasi.php');
const ctrl = await read('app/Controllers/ReservasiController.php');
const member = await read('app/Views/reservasi/index.php');
const admin = await read('app/Views/reservasi/admin.php');
const catalog = await read('app/Views/catalog/index.php');
const catalogJs = await read('public/assets/js/catalog.js');

assert.match(routes, /'\/reservasi',\s*'ReservasiController@index',\s*\$member/);
assert.match(routes, /'\/reservasi\/buat',\s*'ReservasiController@buat',\s*\$member/);
assert.match(routes, /'\/reservasi\/batal',\s*'ReservasiController@batal',\s*\$member/);
assert.match(routes, /'\/reservasi\/admin',\s*'ReservasiController@admin',\s*\$staff/);
assert.match(routes, /'\/reservasi\/diambil',\s*'ReservasiController@tandaiDiambil',\s*\$staff/);
assert.match(routes, /'\/reservasi\/kedaluwarsa',\s*'ReservasiController@tandaiKedaluwarsa',\s*\$staff/);

assert.match(model, /ORDER BY r\.id ASC/, 'antrean first-come-first-served');
assert.match(model, /status IN \('menunggu','tersedia'\)/, 'anti-reservasi-ganda');
assert.match(model, /belum_bayar/, 'denda belum lunas memblokir reservasi');
assert.match(model, /DATE_ADD\(NOW\(\), INTERVAL \? DAY\)/, 'masa aktif dari pengaturan');
assert.match(model, /reservasi_tersedia/);
assert.match(model, /reservasi_kedaluwarsa/);
assert.match(model, /function sweep\(/);
assert.match(model, /FOR UPDATE/);
assert.doesNotMatch(ctrl, /\$_POST\['anggota_id'\]/);
assert.match(ctrl, /user\(\)\['anggota_id'\]/);
assert.match(member, /di_depan/, 'posisi antrean ditampilkan');
assert.match(admin, /tandaiDiambil|reservasi\/diambil/);
assert.match(catalog, /id="reservForm"/);
assert.match(catalogJs, /reservForm/);

console.log('Reservasi contract checks passed');