import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const ctrl = await read('app/Controllers/AnggotaController.php');
const model = await read('app/Models/Anggota.php');
const view = await read('app/Views/anggota/index.php');
const routes = await read('app/Config/routes.php');

/* --- Tahap 2g: aksi impor + template, aksi lama utuh --- */
assert.match(ctrl, /function index\(\)/, 'index lama tidak dihapus');
assert.match(ctrl, /function save\(\)/, 'save lama tidak dihapus');
assert.match(ctrl, /function import\(\): void/, 'aksi impor CSV');
assert.match(ctrl, /function template\(\): void/, 'aksi unduh template');
assert.match(ctrl, /function parseCsvAnggota\(string \$tmp\)/, 'parser per baris');
assert.match(ctrl, /function acakPassword\(\)/, 'password awal acak');
assert.match(ctrl, /function pesanUpload\(int \$code\)/, 'pesan error unggah jelas');

/* --- Batas & validasi berkas unggahan --- */
assert.match(ctrl, /UPLOAD_ERR_OK/);
assert.match(ctrl, /1048576/, 'batas 1 MB (di bawah upload_max_filesize)');
assert.match(ctrl, /Ukuran berkas melebihi batas 1 MB/);
assert.match(ctrl, /PATHINFO_EXTENSION\)\) !== 'csv'/, 'wajib ekstensi .csv');
assert.match(ctrl, /is_uploaded_file\(/, 'hanya berkas unggahan sah');

/* --- Parser: deteksi delimiter, BOM, header wajib, validasi per baris --- */
assert.match(ctrl, /substr_count\(\$first, ';'\) > substr_count\(\$first, ','\)/, 'auto delimiter ; atau ,');
assert.match(ctrl, /preg_replace\('\/\^\\xEF\\xBB\\xBF\/'/, 'kupas BOM dari header');
assert.match(ctrl, /foreach \(\['nama', 'nis', 'kelas', 'username'\] as \$wajib\)/, 'kolom wajib divalidasi');
assert.match(ctrl, /username 4-30 karakter/, 'validasi format username');
assert.match(ctrl, /NIS sudah terdaftar/, 'duplikat NIS terhadap DB');
assert.match(ctrl, /username sudah terdaftar/, 'duplikat username terhadap DB');
assert.match(ctrl, /duplikat dalam berkas/, 'duplikat dalam satu berkas');
assert.match(ctrl, /'baris'\s*=>\s*\$baris/, 'laporan menyebut nomor baris');
assert.match(ctrl, /'alasan'\s*=>\s*implode\('; ', \$err\)/, 'laporan menyebut alasan');

/* --- Password acak kuat, ditampilkan sekali --- */
assert.match(ctrl, /random_int\(0, \$max\)/, 'acak pakai random_int (CSPRNG)');
assert.match(ctrl, /\$i < 10/, 'password 10 karakter');
assert.match(ctrl, /Session::set\('impor_anggota'/, 'laporan sekali tampil via session');
assert.match(ctrl, /Session::get\('impor_anggota'\)/);
assert.match(ctrl, /Session::forget\('impor_anggota'\)/, 'laporan dihapus setelah dibaca');

/* --- Transaksi & penanganan duplikat DB --- */
assert.match(ctrl, /Anggota::importBatch\(\$valid\)/, 'baris valid masuk satu batch');
assert.match(ctrl, /Anggota::rollback\(\)/, 'rollback bila gagal');
assert.match(ctrl, /1062/, 'kode duplikat MySQL');
assert.match(ctrl, /Impor dibatalkan/, 'duplikat membatalkan impor');

/* --- Template CSV: BOM + header + contoh --- */
assert.match(ctrl, /template-impor-anggota.csv/);
assert.match(ctrl, /fwrite\(\$out, "\\xEF\\xBB\\xBF"\)/, 'template ber-BOM');
assert.match(ctrl, /fputcsv\(\$out, \['nama', 'nis', 'kelas', 'telepon', 'username'\]/, 'header template');

/* --- Model: satu transaksi, insert langsung (bukan create() yang self-commit) --- */
assert.match(model, /function findByNis\(string \$nis\)/, 'cek duplikat NIS');
assert.match(model, /function importBatch\(array \$rows\): void/);
assert.match(model, /SATU transaksi/, 'batch atomik');
assert.match(model, /self::begin\(\)/);
assert.match(model, /self::commit\(\)/);
assert.match(model, /self::rollback\(\)/);
assert.match(model, /User::createAnggotaAccount\(/, 'buat akun login');
assert.match(model, /INSERT INTO anggota \(user_id, nis, nama, kelas, telepon, status\) VALUES \(\?,\?,\?,\?,\?,'aktif'\)/, 'insert langsung dalam transaksi');

/* --- Route staf (POST impor otomatis ber-CSRF via Router) --- */
assert.match(routes, /'\/anggota\/import',\s*'AnggotaController@import',\s*\$staff/);
assert.match(routes, /'\/anggota\/template',\s*'AnggotaController@template',\s*\$staff/);

/* --- View: modal impor + laporan password sekali + laporan baris gagal --- */
assert.match(view, /id="imporModal"/, 'modal impor');
assert.match(view, /enctype="multipart\/form-data"/, 'form unggah berkas');
assert.match(view, /url\('\/anggota\/import'\)/, 'aksi form impor');
assert.match(view, /csrf_field\(\)/, 'token CSRF di form');
assert.match(view, /id="berkasImpor"/);
assert.match(view, /name="berkas"/);
assert.match(view, /accept="\.csv,text\/csv"/, 'hanya terima CSV');
assert.match(view, /url\('\/anggota\/template'\)/, 'tautan unduh template');
assert.match(view, /data-open-modal="imporModal"/, 'tombol pembuka modal');
assert.match(view, /Password awal anggota baru/, 'kartu password awal');
assert.match(view, /password tidak ditampilkan lagi setelah halaman dimuat ulang/, 'peringatan simpan sekali');
assert.match(view, /Baris dilewati/, 'kartu baris gagal');
assert.match(view, /impor\['sukses'\]/);
assert.match(view, /impor\['gagal'\]/);

console.log('CSV import contract checks passed');