import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Ebook.php');
const ctrl = await read('app/Controllers/EbookController.php');
const baca = await read('app/Views/ebook/baca.php');
const admin = await read('app/Views/ebook/admin.php');

assert.match(routes, /'\/ebook',\s*'EbookController@index',\s*\$auth/);
assert.match(routes, /'\/ebook\/detail\/\{id\}',\s*'EbookController@detail',\s*\$auth/);
assert.match(routes, /'\/ebook\/baca\/\{id\}',\s*'EbookController@baca',\s*\$auth/);
assert.match(routes, /'\/ebook\/stream\/\{id\}',\s*'EbookController@stream',\s*\$auth/);
assert.match(routes, /'\/ebook\/admin',\s*'EbookController@admin',\s*\$staff/);
assert.match(routes, /'\/ebook\/simpan',\s*'EbookController@simpan',\s*\$staff/);
assert.match(routes, /'\/ebook\/hapus',\s*'EbookController@hapus',\s*\$staff/);

assert.match(model, /preg_match\('\/\^\[a-f0-9\]\{32\}\\.pdf\$\/'/, 'nama file PDF divalidasi ketat');
assert.match(model, /Content-Type: application\/pdf/);
assert.match(model, /X-Content-Type-Options: nosniff/);
assert.match(model, /readfile\(/);
assert.match(model, /INSERT INTO ebook_baca/);
assert.match(model, /jumlah_baca = jumlah_baca \+ 1/);
assert.match(model, /storage\/ebooks/, 'PDF di luar docroot');
assert.match(model, /Require all denied/);
assert.match(ctrl, /%PDF-/, 'validasi magic bytes PDF');
assert.match(ctrl, /finfo/, 'validasi MIME dari isi file');
assert.match(ctrl, /ebook_maks_mb/);
assert.match(ctrl, /move_uploaded_file/);
assert.doesNotMatch(ctrl, /\$_POST\['user_id'\]/);
assert.match(baca, /iframe|embed/, 'pembaca PDF bawaan browser');
assert.match(baca, /ebook\/stream\//);
assert.match(admin, /type="file"/);
assert.match(admin, /accept="application\/pdf"/);

console.log('E-book contract checks passed');