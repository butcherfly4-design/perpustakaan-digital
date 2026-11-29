import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const panel = await read('app/Views/layouts/panel.php');
const routes = await read('app/Config/routes.php');
const ctrl = await read('app/Controllers/PengumumanController.php');

/* --- Tahap 2c: item menu Pengumuman di sidebar staf (aditif) --- */
assert.match(
  panel,
  /\/pengumuman',\s*'pengumuman',\s*'Pengumuman',\s*'◍',\s*\['superadmin',\s*'admin'\]/,
  'menu Pengumuman hanya untuk staf (superadmin, admin)'
);
assert.match(panel, /'pengumuman'\s*=>\s*\$svg\(/, 'ikon megaphone untuk Pengumuman');

/* --- Route staf --- */
assert.match(routes, /'\/pengumuman',\s*'PengumumanController@index',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/simpan',\s*'PengumumanController@simpan',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/nonaktifkan',\s*'PengumumanController@nonaktifkan',\s*\$staff/);

/* --- Controller menandai menu aktif agar ter-highlight --- */
assert.match(ctrl, /'active' => 'pengumuman'/, 'kunci active cocok dengan menu');
assert.match(ctrl, /function index\(\)/);
assert.match(ctrl, /function simpan\(\)/);
assert.match(ctrl, /function nonaktifkan\(\)/);

console.log('Pengumuman menu contract checks passed');