import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const [sql, upload, ctrl, model, helpers, catalogCtrl, bukuView, catalogView, dashView, riwayatView, appJs, catalogJs, coverJs, css, glass, htaccess, peminjaman] = await Promise.all([
  'database/database.sql', 'app/Core/Upload.php', 'app/Controllers/BukuController.php', 'app/Models/Buku.php',
  'app/Core/helpers.php', 'app/Controllers/CatalogController.php', 'app/Views/buku/index.php',
  'app/Views/catalog/index.php', 'app/Views/dashboard/anggota.php', 'app/Views/riwayat/index.php',
  'public/assets/js/app.js', 'public/assets/js/catalog.js', 'public/assets/js/cover.js',
  'public/assets/css/style.css', 'public/assets/css/glass.css', 'public/uploads/.htaccess', 'app/Models/Peminjaman.php',
].map(read));

// Database
assert.match(sql, /cover\s+VARCHAR\(40\)\s+NULL/, 'tabel buku harus punya kolom cover');
assert.match(sql, /ADD COLUMN IF NOT EXISTS cover/, 'migrasi aman untuk database yang sudah ada');

// Keamanan unggah
assert.match(upload, /FILEINFO_MIME_TYPE/, 'tipe file harus dicek dari isi (finfo)');
assert.match(upload, /getimagesize/, 'file harus benar-benar gambar');
assert.match(upload, /random_bytes/, 'nama file harus acak');
assert.match(upload, /is_uploaded_file/, 'hanya file hasil unggahan HTTP yang diproses');
assert.match(upload, /COVER_MAX_BYTES\s*=\s*2 \* 1024 \* 1024/, 'batas 2 MB');
assert.doesNotMatch(upload, /\$_FILES\[[^\]]+\]\['name'\]/, 'nama file dari pengguna tidak boleh dipakai');
assert.match(htaccess, /php_flag engine off/, 'folder upload tidak boleh menjalankan skrip');
assert.match(htaccess, /Require all denied/, 'file skrip di folder upload ditolak');

// Alur simpan
assert.match(ctrl, /Upload::cover\('cover'\)/, 'controller memproses cover');
assert.match(ctrl, /hapus_cover/, 'cover bisa dihapus');
assert.match(ctrl, /Upload::hapusCover\(\$baru\)/, 'file baru dibersihkan bila simpan gagal');
assert.match(ctrl, /Upload::hapusCover\(\$cover\)/, 'file cover ikut terhapus saat buku dihapus');
assert.match(model, /array_key_exists\('cover', \$d\)/, 'edit tanpa memilih file tidak menghapus cover lama');
assert.match(model, /b\.deskripsi, b\.cover/, 'katalog mengambil kolom cover');
assert.match(peminjaman, /b\.judul, b\.kode_buku, b\.cover/, 'dashboard/pinjaman anggota mengambil cover');

// Tampilan staf
assert.match(bukuView, /enctype="multipart\/form-data"/, 'form buku harus multipart');
assert.match(bukuView, /name="cover"[^>]*accept="image\/jpeg,image\/png,image\/webp"/, 'input file cover');
assert.match(bukuView, /id="coverPreview"/, 'ada pratinjau cover');
assert.match(appJs, /modal:open/, 'modal memberi sinyal ke modul cover');
assert.match(coverJs, /DataTransfer/, 'mendukung seret & lepas');
assert.match(coverJs, /URL\.revokeObjectURL/, 'URL sementara dilepas');

// Tampilan anggota
assert.match(helpers, /function cover_thumb/, 'helper thumbnail');
assert.match(helpers, /\{16\}\\\.\(jpg\|png\|webp\)/, 'cover_url memvalidasi nama file');
assert.match(catalogCtrl, /cover_url/, 'API katalog mengirim cover_url');
assert.match(catalogJs, /cover_url/, 'kartu katalog memakai cover_url');
assert.match(catalogJs, /addEventListener\('error'/, 'fallback bila gambar gagal dimuat');
assert.match(catalogView, /id="dCover"/, 'detail buku menampilkan cover');
assert.match(dashView, /cover_thumb/, 'dashboard anggota menampilkan cover');
assert.match(riwayatView, /cover_thumb/, 'Pinjaman Saya menampilkan cover');
assert.match(css, /\.cover\.has-img/, 'gaya cover bergambar');
assert.match(css, /\.dropzone/, 'gaya area unggah');
assert.match(glass, /body\.glass \.dropzone/, 'area unggah mengikuti lapisan glass');

console.log('Cover contract checks passed');
