import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const ctrl = await read('app/Controllers/LaporanController.php');
const view = await read('app/Views/laporan/index.php');
const routes = await read('app/Config/routes.php');

/* --- Tahap 2f: aksi export() tambahan, index() lama utuh --- */
assert.match(ctrl, /function index\(\)/, 'index lama tidak dihapus');
assert.match(ctrl, /function export\(\): void/, 'aksi ekspor CSV');
assert.match(ctrl, /valid_date\(\$_GET\['dari'\]/, 'tanggal divalidasi');
assert.match(ctrl, /Peminjaman::laporan\(\$dari, \$sampai\)\['detail'\]/, 'pakai data laporan asli');

/* --- Header unduhan --- */
assert.match(ctrl, /Content-Type: text\/csv; charset=utf-8/);
assert.match(ctrl, /Content-Disposition: attachment; filename="laporan-sirkulasi-/, 'nama berkas berperiode');
assert.match(ctrl, /X-Content-Type-Options: nosniff/);
assert.match(ctrl, /Cache-Control: no-store/);

/* --- BOM UTF-8 agar ramah Excel Indonesia --- */
assert.match(ctrl, /fwrite\(\$out, "\\xEF\\xBB\\xBF"\)/, 'BOM UTF-8 di awal berkas');

/* --- fputcsv RFC 4180 (escape '' agar tanpa deprecation PHP 8.4+) --- */
assert.match(ctrl, /fputcsv\(\$out, \['Kode Transaksi'/, 'header kolom Indonesia');
assert.match(ctrl, /\], ',', '"', ''\);/, 'delimiter koma, escape kosong');

/* --- Netralisasi CSV/formula injection pada sel teks --- */
assert.match(ctrl, /function sel\(string \$v\)/);
assert.match(ctrl, /strpos\("=\+-@/, 'deteksi sel berawalan = + - @');
assert.match(ctrl, /"'" \. \$v/, 'prefiks kutip penetral formula');
assert.match(ctrl, /self::sel\(\$r\['nama'\]\)/, 'nama anggota dinetralkan');
assert.match(ctrl, /self::sel\(\$r\['judul'\]\)/, 'judul buku dinetralkan');

/* --- Route & tombol di toolbar (memakai nilai form live, tanpa JS) --- */
assert.match(routes, /'\/laporan\/csv',\s*'LaporanController@export',\s*\$staff/);
assert.match(view, /formaction="[^"]*\/laporan\/csv/, 'tombol ekspor memakai formaction');
assert.match(view, /Ekspor CSV/, 'label tombol ekspor');
assert.match(view, /Cetak \/ Simpan PDF/, 'tombol cetak lama tetap ada');

console.log('CSV export contract checks passed');