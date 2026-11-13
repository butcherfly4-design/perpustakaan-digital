# Rencana Implementasi: 8 Fitur Baru Sistem Perpustakaan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan 8 fitur fungsional (ulasan, analitik, reservasi, e-book, notifikasi otomatis, backup/restore, rekomendasi, inventori) ke sistem perpustakaan PHP MVC tanpa mengubah desain dan kode lama di luar 4 file yang diizinkan.

**Architecture:** Modul mandiri per fitur (Model + Controller + View + JS + contract test), mengikuti pola existing (wishlist). CSS baru `modules.css`, penyimpanan aman di `storage/` luar docroot, otomasi via `NotifikasiService::sweep()` yang dipanggil dari `panel.php`. Nol dependensi eksternal.

**Tech Stack:** PHP 8 native (MVC custom), MariaDB/MySQL (XAMPP), PDO prepared statements, JavaScript tanpa library, Node.js (contract test), PHP CLI (integration test).

**Spec:** `docs/superpowers/specs/2026-11-13-8-fitur-perpustakaan-design.md`

## Global Constraints

- Kerja HANYA di `C:\Users\butch\Documents\random\perpus\perpus_mvc_plus`.
- File lama yang BOLEH diubah (izin user): `app/Config/routes.php`, `app/Views/layouts/panel.php`, `database/database.sql`, `app/Views/catalog/index.php`, `public/assets/js/catalog.js`. SELAIN ITU: jangan sentuh (termasuk `style.css`, `glass.css`, `app.js`, `public.php`, semua `app/Core/*`, semua controller/model/view lama lainnya).
- Tanpa dependensi eksternal baru (tanpa CDN, tanpa Composer, tanpa library chart/PDF/mail).
- SQL idempotent: `CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS` (sintaks MariaDB — XAMPP memakai MariaDB).
- Semua POST otomatis diverifikasi CSRF oleh Router. ID identitas (anggota_id, user_id) SELALU dari sesi `user()`, bukan input browser. Semua query prepared statement.
- Aturan bisnis di Model; pelanggaran melempar `RuntimeException` (pesan ditampilkan ke user via `attempt()`).
- UI Bahasa Indonesia; reuse class CSS existing (`card`, `btn`, `chip`, `badge`, `muted`, `eyebrow`, `cover`, `pager`); class baru berprefix `md-` hanya di `modules.css`.
- Nama menu/view/rute mengikuti bahasa existing (buku, sirkulasi, anggota, riwayat).
- Setiap task diakhiri commit git (repo diinisialisasi di Task 1). Bila user menolak git, lewati langkah commit tanpa mengubah langkah lain.

## Peta File

| Modul | Model | Controller | View | JS | Test |
|---|---|---|---|---|---|
| Migrasi DB | — | — | — | — | `tests/migrasi_8fitur_contract.test.mjs` |
| F1 Ulasan | `Ulasan.php` | `UlasanController.php` | `ulasan/detail.php`, `ulasan/admin.php` | `ulasan.js` | `ulasan_contract.test.mjs` |
| F2 Analitik | `Analitik.php` | `AnalitikController.php` | `analitik/index.php` | `analytics.js` | `analitik_contract.test.mjs` |
| F3 Reservasi | `Reservasi.php` | `ReservasiController.php` | `reservasi/index.php`, `reservasi/admin.php` | — | `reservasi_contract.test.mjs` |
| F4 E-Book | `Ebook.php` | `EbookController.php` | `ebook/index.php`, `detail.php`, `baca.php`, `admin.php` | — | `ebook_contract.test.mjs` |
| F7 Rekomendasi | `Rekomendasi.php` | `RekomendasiController.php` | `rekomendasi/index.php` | — | `rekomendasi_contract.test.mjs` |
| F8 Inventori | `Inventori.php` | `InventoriController.php` | `inventori/index.php`, `inventori/riwayat.php` | — | `inventori_contract.test.mjs` |
| F5 Notifikasi | `NotifikasiService.php`, `Mailer.php`, `Pengumuman.php` | `NotifikasiBaruController.php`, `PengumumanController.php` | `notifikasi/index.php`, `notifikasi/pengaturan.php`, `pengumuman/index.php` | `notifikasi-badge.js` | `notifikasi_contract.test.mjs` |
| F6 Backup | `Backup.php`, `BackupService.php` | `BackupController.php` | `backup/index.php` | — | `backup_contract.test.mjs` |
| Integrasi | — | — | `panel.php` (ubah) | — | regresi semua test |
| Verifikasi | — | — | — | — | `FiturBaruWorkflowTest.php` + E2E |

**Interfaces kunci yang dipakai lintas task (harus konsisten):**

```php
Ulasan::simpan(int $anggotaId, int $bukuId, int $rating, string $komentar): array
Ulasan::hapus(int $id, int $anggotaId): void
Ulasan::ringkas(int $bukuId): array          // ['rata' => float, 'jumlah' => int]
Ulasan::milik(int $bukuId, int $anggotaId): ?array
Ulasan::daftar(int $bukuId, string $sort): array
Ulasan::admin(string $status, int $page, int $per): array   // [$rows, $total]
Ulasan::moderasi(int $id, string $aksi): void               // aksi: aktif|disembunyikan|hapus

Analitik::rentang(string $dari, string $sampai): array      // [$dari, $sampai] valid
Analitik::kpi(string $dari, string $sampai): array
Analitik::seri(string $dari, string $sampai, string $periode): array // ['labels','pinjam','kembali']
Analitik::kategori(string $dari, string $sampai): array
Analitik::topBuku(string $dari, string $sampai, int $limit): array
Analitik::topAnggota(string $dari, string $sampai, int $limit): array

Reservasi::aktif(int $anggotaId, int $bukuId): bool
Reservasi::buat(int $anggotaId, int $bukuId): array
Reservasi::batal(int $id, int $anggotaId): void
Reservasi::daftarAnggota(int $anggotaId): array             // + field 'di_depan' (posisi antrean)
Reservasi::admin(string $status): array
Reservasi::tandaiDiambil(int $id): void
Reservasi::tandaiKedaluwarsa(int $id): void
Reservasi::sweep(): void                                    // dipanggil NotifikasiService::sweep()

Ebook::paginate(string $q, int $kat, int $page, int $per): array  // [$rows, $total]
Ebook::find(int $id): ?array
Ebook::kodeDipakai(string $kode, int $exceptId): bool
Ebook::create(array $d): int
Ebook::update(int $id, array $d): void
Ebook::delete(int $id): void
Ebook::catatBaca(int $ebookId, int $userId): void
Ebook::stream(int $id): void                                // kirim PDF + exit
Ebook::storageDir(): string                                 // storage/ebooks + .htaccess

Rekomendasi::untuk(int $anggotaId): array                   // ['untuk','populer','rating','mirip','terbaru']
Inventori::daftar(string $q, int $kat, int $page, int $per): array
Inventori::ringkasan(): array
Inventori::menipis(int $limit): array
Inventori::sesuaikan(int $bukuId, string $jenis, int $jumlah, string $keterangan, int $userId): void
Inventori::riwayat(int $bukuId, int $page, int $per): array

NotifikasiService::sweep(): void                            // dipanggil panel.php; anti-duplikat
Mailer::kirim(string $ke, string $subjek, string $isi): bool // best-effort
BackupService::buat(int $userId): array                     // ['nama_file','ukuran']
BackupService::validasi(string $isi): array                 // daftar pesan error (kosong = valid)
BackupService::restore(string $isi, int $userId): array     // ['ok' => bool, 'pesan' => string]
Backup::daftar(): array
Backup::get(int $id): ?array
Backup::tambah(array $d): void
Backup::hapus(int $id): void
```

---

### Task 1: Setup & baseline

**Files:**
- Create: `.gitignore`, `tests/bootstrap.php`
- Modify: — (hanya inisialisasi & verifikasi)

**Interfaces:**
- Consumes: —
- Produces: repo git dengan snapshot awal; database uji `perpustakaan_test`; `tests/bootstrap.php` dipakai semua integration smoke test berikutnya.

- [ ] **Step 1: Inisialisasi git + .gitignore**

```bash
cd "C:\Users\butch\Documents\random\perpus\perpus_mvc_plus"
git init
```

`.gitignore`:
```
storage/ebooks/*
storage/backups/*
!storage/ebooks/.gitkeep
!storage/backups/.gitkeep
```

Buat folder penyimpanan (isi file `.gitkeep` kosong):
```bash
mkdir -p storage/ebooks storage/backups
touch storage/ebooks/.gitkeep storage/backups/.gitkeep
```

- [ ] **Step 2: Snapshot awal (kode lama utuh)**

```bash
git add -A
git commit -m "chore: snapshot awal perpus_mvc_plus (basis 8 fitur baru)"
```

- [ ] **Step 3: Buat database uji & impor skema**

Verifikasi MySQL XAMPP hidup. Bila tidak hidup, jalankan `C:\xampp\mysql_start.bat` (atau minta user menyalakan MySQL dari XAMPP Control Panel). Kredensial default: root tanpa password (sama seperti `app/Config/database.php`).

```bash
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS perpustakaan_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
"C:\xampp\mysql\bin\mysql.exe" -u root perpustakaan_test < database/database.sql
```

Bila mysql menolak koneksi, cek kredensial di `app/Config/database.php` dan sesuaikan perintah (`-p`).

- [ ] **Step 4: Buat `tests/bootstrap.php`**

```php
<?php
/** Bootstrap integration test CLI: tanpa sesi, tanpa HTTP. */
define('APP_PATH', dirname(__DIR__) . '/app');
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', '');
require APP_PATH . '/Core/Config.php';
require APP_PATH . '/Core/Database.php';
require APP_PATH . '/Core/HttpException.php';
require APP_PATH . '/Core/Model.php';
require APP_PATH . '/Models/Pengaturan.php';
require APP_PATH . '/Models/LogAktivitas.php';
require APP_PATH . '/Core/helpers.php';
```

- [ ] **Step 5: Jalankan baseline — semua test lama harus lulus**

```bash
node tests/ui_contract.test.mjs
node tests/glass_contract.test.mjs
node tests/cover_contract.test.mjs
node tests/wishlist_qr_contract.test.mjs
php tests/MemberWorkflowContractTest.php
find app public tests -name "*.php" -exec php -l {} \; | grep -v "No syntax errors" || echo "SINTAKS OK"
```

Expected: semua PASS. Bila ada yang gagal sebelum perubahan apa pun, STOP dan laporkan (bukan tanggung jawab implementasi baru).

- [ ] **Step 6: Commit**

```bash
git add .gitignore tests/bootstrap.php
git commit -m "chore: bootstrap uji + database uji perpustakaan_test"
```

---

### Task 2: Migrasi database 8 fitur

**Files:**
- Modify: `database/database.sql` (append di akhir file)
- Create: `tests/migrasi_8fitur_contract.test.mjs`

**Interfaces:**
- Consumes: skema lama (users, anggota, buku, kategori, peminjaman, notifikasi, pengaturan)
- Produces: tabel `ulasan`, `reservasi`, `ebook`, `ebook_baca`, `pengumuman`, `notifikasi_pref`, `notifikasi_log`, `backup`, `inventori_log`; kolom `buku.stok_rusak/stok_hilang/stok_perawatan`; enum `notifikasi.jenis` +4 nilai; pengaturan baru. Semua task fitur berikutnya bergantung pada skema ini.

- [ ] **Step 1: Tulis failing test `tests/migrasi_8fitur_contract.test.mjs`**

```js
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const schema = await readFile(resolve(root, 'database/database.sql'), 'utf8');

assert.match(schema, /CREATE TABLE IF NOT EXISTS ulasan/);
assert.match(schema, /UNIQUE KEY uq_ulasan \(anggota_id, buku_id\)/, 'satu ulasan per anggota per buku');
assert.match(schema, /CREATE TABLE IF NOT EXISTS reservasi/);
assert.match(schema, /'menunggu','tersedia','diambil','batal','kedaluwarsa'/, 'status reservasi lengkap');
assert.match(schema, /CREATE TABLE IF NOT EXISTS ebook/);
assert.match(schema, /file_pdf\s+VARCHAR\(64\)/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS ebook_baca/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS pengumuman/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS notifikasi_pref/);
assert.match(schema, /email_alamat VARCHAR\(120\)/, 'alamat email preferensi per user');
assert.match(schema, /CREATE TABLE IF NOT EXISTS notifikasi_log/);
assert.match(schema, /kunci\s+VARCHAR\(120\) NOT NULL UNIQUE/, 'anti-duplikat sweep');
assert.match(schema, /CREATE TABLE IF NOT EXISTS backup/);
assert.match(schema, /CREATE TABLE IF NOT EXISTS inventori_log/);
assert.match(schema, /'rusak','hilang','perawatan','perbaikan','ditemukan','penyesuaian'/, 'jenis inventori lengkap');
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_rusak/);
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_hilang/);
assert.match(schema, /ADD COLUMN IF NOT EXISTS stok_perawatan/);
assert.match(schema, /'denda_diperbarui'/);
assert.match(schema, /'reservasi_tersedia'/);
assert.match(schema, /'reservasi_kedaluwarsa'/);
assert.match(schema, /'pengumuman'/);
assert.match(schema, /INSERT IGNORE INTO pengaturan/);
assert.match(schema, /stok_minimum/);
assert.match(schema, /reservasi_masa_aktif/);
assert.match(schema, /smtp_host/);
assert.match(schema, /ebook_maks_mb/);
assert.ok(schema.indexOf('MIGRASI AMAN: 8 FITUR BARU') > schema.indexOf('CREATE TABLE IF NOT EXISTS wishlist'),
  'bagian migrasi baru di akhir, setelah wishlist');

console.log('Migrasi 8 fitur contract checks passed');
```

- [ ] **Step 2: Jalankan test — pastikan GAGAL**

```bash
node tests/migrasi_8fitur_contract.test.mjs
```
Expected: FAIL (tabel belum ada).

- [ ] **Step 3: Append bagian migrasi ke `database/database.sql`**

Tambahkan persis di akhir file (setelah bagian wishlist):

```sql
-- =====================================================================
-- MIGRASI AMAN: 8 FITUR BARU
-- (rating, analitik, reservasi, e-book, notifikasi lanjutan, backup,
--  rekomendasi, inventori)
-- Hanya membuat tabel/kolom baru + menambah nilai enum; data lama aman.
-- =====================================================================

CREATE TABLE IF NOT EXISTS ulasan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  anggota_id  INT UNSIGNED NOT NULL,
  buku_id     INT UNSIGNED NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  komentar    TEXT NULL,
  status      ENUM('aktif','disembunyikan') NOT NULL DEFAULT 'aktif',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ulasan (anggota_id, buku_id),
  CONSTRAINT fk_ulasan_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_buku    FOREIGN KEY (buku_id)    REFERENCES buku(id)    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_ulasan_buku_status (buku_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservasi (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  anggota_id    INT UNSIGNED NOT NULL,
  buku_id       INT UNSIGNED NOT NULL,
  status        ENUM('menunggu','tersedia','diambil','batal','kedaluwarsa') NOT NULL DEFAULT 'menunggu',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tersedia_at   DATETIME NULL,
  expires_at    DATETIME NULL,
  diambil_at    DATETIME NULL,
  dibatalkan_at DATETIME NULL,
  CONSTRAINT fk_reservasi_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_reservasi_buku    FOREIGN KEY (buku_id)    REFERENCES buku(id)    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_reservasi_buku_status (buku_id, status),
  INDEX idx_reservasi_anggota_status (anggota_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ebook (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_ebook  VARCHAR(20) NOT NULL UNIQUE,
  judul       VARCHAR(200) NOT NULL,
  penulis     VARCHAR(120) NOT NULL,
  penerbit    VARCHAR(120) NULL,
  tahun       SMALLINT UNSIGNED NULL,
  kategori_id INT UNSIGNED NOT NULL,
  deskripsi   TEXT NULL,
  cover       VARCHAR(40) NULL,
  file_pdf    VARCHAR(64) NOT NULL,
  ukuran      INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_baca INT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ebook_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ebook_baca (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ebook_id  INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  dibaca_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ebookbaca_ebook FOREIGN KEY (ebook_id) REFERENCES ebook(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ebookbaca_user  FOREIGN KEY (user_id)  REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_ebookbaca_ebook (ebook_id),
  INDEX idx_ebookbaca_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengumuman (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul      VARCHAR(120) NOT NULL,
  isi        TEXT NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  aktif      TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengumuman_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi_pref (
  user_id      INT UNSIGNED PRIMARY KEY,
  email_alamat VARCHAR(120) NULL,
  email        TINYINT(1) NOT NULL DEFAULT 1,
  inapp        TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_notifpref_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kunci      VARCHAR(120) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS backup (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_file   VARCHAR(80) NOT NULL,
  ukuran      INT UNSIGNED NOT NULL DEFAULT 0,
  dibuat_oleh INT UNSIGNED NOT NULL,
  status      ENUM('sukses','gagal') NOT NULL DEFAULT 'sukses',
  keterangan  VARCHAR(200) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_backup_user FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventori_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buku_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  jenis      ENUM('rusak','hilang','perawatan','perbaikan','ditemukan','penyesuaian') NOT NULL,
  jumlah     INT UNSIGNED NOT NULL,
  keterangan VARCHAR(200) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventorilog_buku FOREIGN KEY (buku_id) REFERENCES buku(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_inventorilog_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_inventorilog_buku (buku_id, created_at)
) ENGINE=InnoDB;

ALTER TABLE buku
  ADD COLUMN IF NOT EXISTS stok_rusak INT UNSIGNED NOT NULL DEFAULT 0 AFTER stok,
  ADD COLUMN IF NOT EXISTS stok_hilang INT UNSIGNED NOT NULL DEFAULT 0 AFTER stok_rusak,
  ADD COLUMN IF NOT EXISTS stok_perawatan INT UNSIGNED NOT NULL DEFAULT 0 AFTER stok_hilang;

ALTER TABLE notifikasi
  MODIFY jenis ENUM('pengajuan_peminjaman','peminjaman_disetujui','peminjaman_ditolak','pengingat_jatuh_tempo','keterlambatan','pengajuan_pengembalian','pengembalian_dikonfirmasi','denda_diperbarui','reservasi_tersedia','reservasi_kedaluwarsa','pengumuman') NOT NULL;

INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
 ('stok_minimum', '2'),
 ('reservasi_masa_aktif', '3'),
 ('smtp_host', ''),
 ('smtp_port', '587'),
 ('smtp_user', ''),
 ('smtp_pass', ''),
 ('smtp_from', ''),
 ('ebook_maks_mb', '20');
```

- [ ] **Step 4: Verifikasi idempotensi — impor DUA kali ke DB uji**

```bash
"C:\xampp\mysql\bin\mysql.exe" -u root perpustakaan_test < database/database.sql
"C:\xampp\mysql\bin\mysql.exe" -u root perpustakaan_test < database/database.sql
```
Expected: keduanya sukses tanpa error. (Impor ulang tidak boleh berhenti.)

- [ ] **Step 5: Jalankan test — PASS**

```bash
node tests/migrasi_8fitur_contract.test.mjs
```
Expected: `Migrasi 8 fitur contract checks passed`

- [ ] **Step 6: Commit**

```bash
git add database/database.sql tests/migrasi_8fitur_contract.test.mjs
git commit -m "feat: skema database 8 fitur baru (migrasi aman idempotent)"
```

---

### Task 3: F1 — Rating & Review buku

**Files:**
- Create: `app/Models/Ulasan.php`, `app/Controllers/UlasanController.php`, `app/Views/ulasan/detail.php`, `app/Views/ulasan/admin.php`, `public/assets/js/ulasan.js`, `public/assets/css/modules.css`, `tests/ulasan_contract.test.mjs`
- Modify: `app/Config/routes.php` (append), `app/Views/catalog/index.php`, `public/assets/js/catalog.js`

**Interfaces:**
- Consumes: `Buku::findByKode(string): ?array` (existing), `cover_thumb()`, `setting()`, `log_aktivitas()`, skema Task 2.
- Produces: seluruh interface `Ulasan::*` di peta file; endpoint `/api/ulasan/{bukuId}` dipakai modal katalog; halaman `/buku/{kode}`.

- [ ] **Step 1: Tulis failing test `tests/ulasan_contract.test.mjs`**

```js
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

assert.match(model, /rating < 1 \|\| rating > 5/);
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
```

- [ ] **Step 2: Jalankan — FAIL (file belum ada)**

```bash
node tests/ulasan_contract.test.mjs
```
Expected: error file not found.

- [ ] **Step 3: Tulis `app/Models/Ulasan.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Ulasan & rating buku anggota + moderasi staf. */
class Ulasan extends Model
{
    public static function simpan(int $anggotaId, int $bukuId, int $rating, string $komentar): array
    {
        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Rating harus antara 1 sampai 5 bintang.');
        }
        $komentar = trim($komentar);
        if ($komentar !== '' && mb_strlen($komentar) > 1000) {
            throw new RuntimeException('Ulasan maksimal 1000 karakter.');
        }
        if ((int) self::value('SELECT COUNT(*) FROM anggota WHERE id=?', [$anggotaId]) < 1) {
            throw new RuntimeException('Akun anggota tidak ditemukan.');
        }
        if ((int) self::value('SELECT COUNT(*) FROM buku WHERE id=?', [$bukuId]) < 1) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        self::begin();
        $ada = self::one('SELECT id FROM ulasan WHERE anggota_id=? AND buku_id=? FOR UPDATE', [$anggotaId, $bukuId]);
        if ($ada) {
            self::run("UPDATE ulasan SET rating=?, komentar=?, status='aktif', updated_at=NOW() WHERE id=?",
                [$rating, $komentar !== '' ? $komentar : null, $ada['id']]);
        } else {
            self::run('INSERT INTO ulasan (anggota_id, buku_id, rating, komentar) VALUES (?,?,?,?)',
                [$anggotaId, $bukuId, $rating, $komentar !== '' ? $komentar : null]);
        }
        self::commit();
        return ['buku_id' => $bukuId, 'rating' => $rating];
    }

    public static function hapus(int $id, int $anggotaId): void
    {
        $st = self::run('DELETE FROM ulasan WHERE id=? AND anggota_id=?', [$id, $anggotaId]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Ulasan tidak ditemukan atau bukan milik Anda.');
        }
    }

    public static function ringkas(int $bukuId): array
    {
        $r = self::one("SELECT COALESCE(ROUND(AVG(rating),1),0) AS rata, COUNT(*) AS jumlah
                        FROM ulasan WHERE buku_id=? AND status='aktif'", [$bukuId]);
        return ['rata' => (float) $r['rata'], 'jumlah' => (int) $r['jumlah']];
    }

    public static function milik(int $bukuId, int $anggotaId): ?array
    {
        return self::one('SELECT * FROM ulasan WHERE buku_id=? AND anggota_id=?', [$bukuId, $anggotaId]);
    }

    public static function daftar(int $bukuId, string $sort = 'terbaru'): array
    {
        $order = $sort === 'rating' ? 'u.rating DESC, u.created_at DESC, u.id DESC' : 'u.created_at DESC, u.id DESC';
        return self::all("SELECT u.id, u.rating, u.komentar, u.created_at, u.updated_at, a.nama, a.kelas
                          FROM ulasan u JOIN anggota a ON a.id = u.anggota_id
                          WHERE u.buku_id=? AND u.status='aktif' ORDER BY $order", [$bukuId]);
    }

    public static function admin(string $status, int $page, int $per): array
    {
        $w   = in_array($status, ['aktif', 'disembunyikan'], true) ? 'WHERE u.status=?' : '';
        $par = $w ? [$status] : [];
        $total = (int) self::value("SELECT COUNT(*) FROM ulasan u $w", $par);
        $rows  = self::all("SELECT u.*, a.nama, b.judul FROM ulasan u
                            JOIN anggota a ON a.id=u.anggota_id JOIN buku b ON b.id=u.buku_id
                            $w ORDER BY u.created_at DESC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $par);
        return [$rows, $total];
    }

    public static function moderasi(int $id, string $aksi): void
    {
        if ($aksi === 'hapus') {
            self::run('DELETE FROM ulasan WHERE id=?', [$id]);
            return;
        }
        if (!in_array($aksi, ['aktif', 'disembunyikan'], true)) {
            throw new RuntimeException('Aksi moderasi tidak dikenal.');
        }
        self::run('UPDATE ulasan SET status=? WHERE id=?', [$aksi, $id]);
    }
}
```

- [ ] **Step 4: Tulis `app/Controllers/UlasanController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Buku;
use App\Models\Ulasan;

/** Rating & review: halaman detail buku publik + kelola ulasan. */
class UlasanController extends Controller
{
    public function detail(string $kode): void
    {
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
            $this->flash('error', 'Kode buku tidak valid.');
            $this->redirect('/');
        }
        $buku = Buku::findByKode($kode);
        if (!$buku) {
            $this->flash('error', 'Buku tidak ditemukan.');
            $this->redirect('/');
        }
        $sort = $this->query('sort') === 'rating' ? 'rating' : 'terbaru';
        $u = user();
        $milik = ($u && $u['role'] === 'anggota') ? Ulasan::milik((int) $buku['id'], (int) $u['anggota_id']) : null;
        $this->view('ulasan/detail', [
            'pageTitle' => $buku['judul'], 'active' => 'katalog',
            'buku' => $buku, 'u' => $u, 'milik' => $milik, 'sort' => $sort,
            'ulasan' => Ulasan::daftar((int) $buku['id'], $sort),
            'ringkas' => Ulasan::ringkas((int) $buku['id']),
            'extraJs' => ['js/ulasan.js'],
        ], 'public');
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            Ulasan::simpan((int) user()['anggota_id'], $this->int('buku_id'), $this->int('rating'), $this->str('komentar'));
            log_aktivitas('ulasan_simpan', 'buku #' . $this->int('buku_id'));
            $this->flash('success', 'Ulasan Anda tersimpan.');
        }, $this->back('/'));
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            Ulasan::hapus($this->int('id'), (int) user()['anggota_id']);
            log_aktivitas('ulasan_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'Ulasan dihapus.');
        }, $this->back('/'));
    }

    public function admin(): void
    {
        $status = $this->query('status', '');
        [$rows, $total] = Ulasan::admin($status, page_param(), per_page());
        $this->view('ulasan/admin', [
            'pageTitle' => 'Moderasi Ulasan', 'active' => 'ulasan',
            'rows' => $rows, 'total' => $total, 'status' => $status,
            'pager' => pager($total, page_param(), per_page(), ['status' => $status]),
        ]);
    }

    public function moderasi(): void
    {
        $this->attempt(function () {
            Ulasan::moderasi($this->int('id'), $this->str('aksi'));
            log_aktivitas('ulasan_moderasi', $this->str('aksi') . ' ID ' . $this->int('id'));
            $this->flash('success', 'Ulasan diperbarui.');
        }, $this->back('/ulasan/admin'));
    }

    public function api(int $bukuId): void
    {
        $this->json(Ulasan::ringkas($bukuId));
    }
}
```

- [ ] **Step 5: Append routes ke `app/Config/routes.php`**

Tambahkan di akhir file (setelah route `/log`):

```php
/* ---------- 8 FITUR BARU ---------- */
$r->get('/buku/{kode}',        'UlasanController@detail');
$r->get('/api/ulasan/{bukuId}','UlasanController@api');
$r->post('/ulasan/simpan',     'UlasanController@simpan',   ['role:anggota']);
$r->post('/ulasan/hapus',      'UlasanController@hapus',    ['role:anggota']);
$r->get('/ulasan/admin',       'UlasanController@admin',    $staff);
$r->post('/ulasan/moderasi',   'UlasanController@moderasi', $staff);
```

- [ ] **Step 6: Tulis `app/Views/ulasan/detail.php`** (layout `public`, pola hero/pub-nav disalin dari `catalog/index.php`)

Struktur wajib (isi detail mengikuti pola view existing):

```php
<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
<header class="hero">
  <div class="hero-in">
    <div class="pub-nav" style="padding:0 0 1.6rem">
      <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">P</span><span><strong><?= e(setting('nama_perpus')) ?></strong><small><?= e(setting('nama_sekolah')) ?></small></span></a>
      <?php if ($u): ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/dashboard') ?>">Ke Dashboard</a>
      <?php else: ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/login') ?>">Masuk</a>
      <?php endif; ?>
    </div>
    <p class="eyebrow"><a href="<?= url('/katalog') ?>">&larr; Kembali ke katalog</a></p>
    <h1><?= e($buku['judul']) ?></h1>
    <p class="muted"><?= e($buku['penulis']) ?> &middot; <?= e($buku['nama_kategori']) ?> (Rak <?= e($buku['kode_rak']) ?>) &middot;
       Stok: <b><?= (int) $buku['stok'] ?></b> dari <?= (int) $buku['stok_total'] ?></p>
  </div>
</header>
<main class="pub-main">
  <div class="detail-wrap">
    <?= cover_thumb($buku, 'lg') ?>
    <dl class="detail-list">
      <dt>Kode</dt><dd><?= e($buku['kode_buku']) ?></dd>
      <dt>Penerbit</dt><dd><?= e($buku['penerbit'] ?: '-') ?></dd>
      <dt>Tahun</dt><dd><?= e($buku['tahun'] ?: '-') ?></dd>
      <dt>Deskripsi</dt><dd><?= nl2br(e($buku['deskripsi'] ?: '-')) ?></dd>
    </dl>
  </div>
  <section class="card md-ulasan">
    <div class="card-h">
      <h2>Rating &amp; Ulasan</h2>
      <span id="md-rata" class="md-rata">&#9733; <?= e((string) $ringkas['rata']) ?> &middot; <?= (int) $ringkas['jumlah'] ?> ulasan</span>
    </div>
    <?php if ($u && $u['role'] === 'anggota'): ?>
      <form method="post" action="<?= url('/ulasan/simpan') ?>" id="md-star-form">
        <?= csrf_field() ?>
        <input type="hidden" name="buku_id" value="<?= (int) $buku['id'] ?>">
        <input type="hidden" name="back" value="<?= e('/buku/' . $buku['kode_buku']) ?>">
        <div class="md-stars" role="radiogroup" aria-label="Rating Anda">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <button type="button" class="md-star<?= ((int) ($milik['rating'] ?? 0) >= $i) ? ' on' : '' ?>" data-rating="<?= $i ?>" aria-label="<?= $i ?> bintang">&#9733;</button>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="rating" id="md-rating" value="<?= (int) ($milik['rating'] ?? 0) ?>">
        <textarea name="komentar" rows="3" maxlength="1000" placeholder="Tulis ulasan Anda (opsional)…"><?= e($milik['komentar'] ?? '') ?></textarea>
        <div class="md-form-actions">
          <button class="btn" type="submit"><?= $milik ? 'Perbarui Ulasan' : 'Kirim Ulasan' ?></button>
        </div>
      </form>
      <?php if ($milik): ?>
        <form method="post" action="<?= url('/ulasan/hapus') ?>" id="md-hapus-form">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $milik['id'] ?>">
          <input type="hidden" name="back" value="<?= e('/buku/' . $buku['kode_buku']) ?>">
          <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Hapus ulasan Anda?')">Hapus ulasan saya</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <p class="muted"><?= $u ? 'Hanya anggota yang dapat memberi ulasan.' : '<a href="' . url('/login') . '">Masuk</a> sebagai anggota untuk memberi ulasan.' ?></p>
    <?php endif; ?>
    <div class="md-sort chips" role="group" aria-label="Urutkan ulasan">
      <a class="chip<?= $sort === 'terbaru' ? ' on' : '' ?>" href="?sort=terbaru">Terbaru</a>
      <a class="chip<?= $sort === 'rating' ? ' on' : '' ?>" href="?sort=rating">Rating tertinggi</a>
    </div>
    <div id="md-ulasan-list">
      <?php if (!$ulasan): ?><p class="muted">Belum ada ulasan untuk buku ini.</p><?php endif; ?>
      <?php foreach ($ulasan as $ul): ?>
        <article class="md-ulasan-item">
          <div class="md-ulasan-head">
            <span class="md-stars-sm" aria-label="<?= (int) $ul['rating'] ?> dari 5"><?= str_repeat('&#9733;', (int) $ul['rating']) . str_repeat('&#9734;', 5 - (int) $ul['rating']) ?></span>
            <span class="muted"><?= e($ul['nama']) ?> &middot; <?= e($ul['kelas']) ?> &middot; <?= e(tgl($ul['created_at'])) ?></span>
          </div>
          <p><?= nl2br(e($ul['komentar'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
```

- [ ] **Step 7: Tulis `app/Views/ulasan/admin.php`** (layout panel)

Wajib memuat judul "Moderasi Ulasan", filter chip status (`?status=aktif|disembunyikan|semua`), tabel ulasan (nama anggota, judul buku, rating bintang, komentar, tanggal, status badge), dan per baris 3 tombol form POST `/ulasan/moderasi` dengan `aksi` = `disembunyikan` / `aktif` / `hapus` (hapus pakai `onclick="return confirm(...)"`), serta `<?= $pager ?>`. Pola tabel & form disalin dari `app/Views/buku/index.php`.

- [ ] **Step 8: Tulis `public/assets/js/ulasan.js`**

```js
/* Widget bintang form ulasan + validasi rating wajib. */
(function () {
  var form = document.getElementById('md-star-form');
  if (!form) return;
  var input = document.getElementById('md-rating');
  var stars = form.querySelectorAll('.md-star');
  function paint(n) {
    stars.forEach(function (s) { s.classList.toggle('on', Number(s.dataset.rating) <= n); });
  }
  stars.forEach(function (s) {
    s.addEventListener('click', function () {
      input.value = s.dataset.rating;
      paint(Number(s.dataset.rating));
    });
  });
  form.addEventListener('submit', function (ev) {
    if (Number(input.value) < 1) {
      ev.preventDefault();
      alert('Pilih rating 1-5 bintang terlebih dahulu.');
    }
  });
})();
```

- [ ] **Step 9: Buat `public/assets/css/modules.css` (lapisan baru, class `md-`)**

```css
/* Lapisan modul 8 fitur baru — tidak mengubah style.css/glass.css. */
.md-rata { font-size: 13px; color: var(--muted, #667); }
.md-stars { display: flex; gap: 4px; margin: .4rem 0; }
.md-star { background: none; border: 0; font-size: 26px; line-height: 1; cursor: pointer; color: #c9cdd4; padding: 2px; transition: transform .12s ease, color .12s ease; }
.md-star.on { color: #f5b301; }
.md-star:hover { transform: scale(1.15); }
.md-stars-sm { color: #f5b301; letter-spacing: 2px; }
.md-modal-rating { margin: 0 0 .6rem; font-size: 13px; }
.md-modal-rating a { font-weight: 600; }
.md-ulasan { margin-top: 1.2rem; }
.md-ulasan textarea { width: 100%; border-radius: 10px; border: 1px solid var(--line, #dde); padding: .6rem .8rem; font: inherit; background: var(--card, #fff); }
.md-form-actions { display: flex; gap: .6rem; align-items: center; margin-top: .5rem; }
.md-sort { margin: .9rem 0 .4rem; }
.md-ulasan-item { padding: .7rem 0; border-top: 1px solid var(--line, #eef); }
.md-ulasan-head { display: flex; gap: .7rem; align-items: center; flex-wrap: wrap; margin-bottom: .25rem; }
.md-badge { display: inline-block; min-width: 18px; padding: 0 5px; border-radius: 9px; background: #e5484d; color: #fff; font-size: 11px; font-weight: 700; text-align: center; margin-left: auto; }
```

- [ ] **Step 10: Integrasi katalog (2 file yang diizinkan)**

`app/Views/catalog/index.php`:
1. Baris pertama file: `<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">`
2. Di dalam `.detail-wrap` modal, TEPAT SEBELUM `<dl class="detail-list" id="dList"></dl>` tambahkan:
   `<div class="md-modal-rating" id="dRating"></div>`

`public/assets/js/catalog.js` — di fungsi render modal di dalam `load()` (sekitar baris 190-215, tempat `#dList` diisi), setelah `dl` terisi, tambahkan:

```js
const dRating = m.querySelector('#dRating');
if (dRating) {
  dRating.innerHTML = '';
  fetch(`${window.APP.base}/api/ulasan/${b.id}`, { headers: { Accept: 'application/json' } })
    .then(r => r.json())
    .then(x => {
      const link = `${window.APP.base}/buku/${encodeURIComponent(b.kode_buku)}`;
      if (x.jumlah > 0) {
        const penuh = Math.round(x.rata);
        const stars = '\u2605'.repeat(penuh) + '\u2606'.repeat(5 - penuh);
        dRating.innerHTML = `<span class="md-stars-sm">${stars}</span> <span class="muted">${x.rata} &middot; ${x.jumlah} ulasan</span> &middot; <a href="${link}">Lihat ulasan</a>`;
      } else {
        dRating.innerHTML = `<a href="${link}">Belum ada ulasan &mdash; buka detail buku</a>`;
      }
    })
    .catch(() => {});
}
```

- [ ] **Step 11: php -l + contract test + smoke DB**

```bash
php -l app/Models/Ulasan.php && php -l app/Controllers/UlasanController.php
php -l app/Views/ulasan/detail.php && php -l app/Views/ulasan/admin.php
node tests/ulasan_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Ulasan.php'; Ulasan::simpan(1, 2, 5, 'Bagus sekali'); var_export(Ulasan::ringkas(2)); Ulasan::simpan(1, 2, 4, 'Cukup bagus'); var_export(Ulasan::ringkas(2));"
```
Expected: test PASS; smoke mencetak `['rata' => 5.0, 'jumlah' => 1]` lalu `['rata' => 4.0, 'jumlah' => 1]` (upsert, bukan duplikat).

- [ ] **Step 12: Commit**

```bash
git add app/Models/Ulasan.php app/Controllers/UlasanController.php app/Views/ulasan public/assets/js/ulasan.js public/assets/css/modules.css app/Config/routes.php app/Views/catalog/index.php public/assets/js/catalog.js tests/ulasan_contract.test.mjs
git commit -m "feat: rating & review buku (F1) + bintang di modal katalog"
```

---

### Task 4: F2 — Dashboard Analitik

**Files:**
- Create: `app/Models/Analitik.php`, `app/Controllers/AnalitikController.php`, `app/Views/analitik/index.php`, `public/assets/js/analytics.js`, `tests/analitik_contract.test.mjs`
- Modify: `app/Config/routes.php` (append), `public/assets/css/modules.css` (append)

**Interfaces:**
- Consumes: skema lama (peminjaman, buku, anggota, kategori), helper `valid_date()`.
- Produces: interface `Analitik::*`; endpoint `/api/analitik` dipakai analytics.js.

- [ ] **Step 1: Tulis failing test `tests/analitik_contract.test.mjs`**

```js
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const model = await read('app/Models/Analitik.php');
const view = await read('app/Views/analitik/index.php');
const js = await read('public/assets/js/analytics.js');

assert.match(routes, /'\/analitik',\s*'AnalitikController@index',\s*\$staff/);
assert.match(routes, /'\/api\/analitik',\s*'AnalitikController@api',\s*\$staff/);
assert.match(model, /const PERIODE = \['bulanan' => '%Y-%m', 'mingguan' => '%x-W%v', 'tahunan' => '%Y'\]/);
assert.match(model, /BETWEEN \? AND \?/, 'filter rentang pakai prepared statement');
assert.doesNotMatch(model, /\$_GET/, 'input tidak boleh masuk SQL langsung');
assert.match(model, /DATE_FORMAT/);
assert.match(view, /id="md-kpi"/);
assert.match(view, /id="md-chart-seri"/);
assert.match(view, /id="md-chart-kategori"/);
assert.match(view, /id="md-top-buku"/);
assert.match(view, /id="md-top-anggota"/);
assert.match(view, /name="periode"/);
assert.match(view, /value="mingguan"/);
assert.match(view, /value="tahunan"/);
assert.match(js, /function drawSeri\(/);
assert.match(js, /function drawDonut\(/);
assert.match(js, /api\/analitik/);
assert.match(js, /createElementNS\('http:\/\/www\.w3\.org\/2000\/svg'/, 'chart SVG buatan sendiri');

console.log('Analitik contract checks passed');
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/analitik_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Analitik.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;

/** Query agregat dashboard analitik staf. Semua angka dari data asli. */
class Analitik extends Model
{
    public const PERIODE = ['bulanan' => '%Y-%m', 'mingguan' => '%x-W%v', 'tahunan' => '%Y'];

    public static function rentang(string $dari, string $sampai): array
    {
        if (!valid_date($dari))   $dari   = date('Y-m-01', strtotime('-6 months'));
        if (!valid_date($sampai)) $sampai = date('Y-m-d');
        if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }
        return [$dari, $sampai];
    }

    public static function kpi(string $dari, string $sampai): array
    {
        return self::one("SELECT
            (SELECT COUNT(*) FROM buku) AS buku,
            (SELECT COUNT(*) FROM anggota WHERE status='aktif') AS anggota,
            (SELECT COALESCE(SUM(stok),0) FROM buku) AS tersedia,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam') AS dipinjam,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dikembalikan' AND tgl_kembali BETWEEN ? AND ?) AS kembali,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < ?) AS terlambat",
            [$dari, $sampai, $sampai]);
    }

    public static function seri(string $dari, string $sampai, string $periode): array
    {
        $fmt = self::PERIODE[$periode] ?? self::PERIODE['bulanan'];
        $pinjam = self::all("SELECT DATE_FORMAT(tgl_pinjam, '$fmt') AS k, COUNT(*) AS n
                             FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ? GROUP BY k ORDER BY k", [$dari, $sampai]);
        $kembali = self::all("SELECT DATE_FORMAT(tgl_kembali, '$fmt') AS k, COUNT(*) AS n
                              FROM peminjaman WHERE tgl_kembali BETWEEN ? AND ? GROUP BY k ORDER BY k", [$dari, $sampai]);
        $labels = [];
        foreach (array_merge($pinjam, $kembali) as $r) { $labels[$r['k']] = true; }
        ksort($labels);
        $pMap = array_column($pinjam, 'n', 'k');
        $kMap = array_column($kembali, 'n', 'k');
        return [
            'labels'  => array_keys($labels),
            'pinjam'  => array_map(static fn ($l) => (int) ($pMap[$l] ?? 0), array_keys($labels)),
            'kembali' => array_map(static fn ($l) => (int) ($kMap[$l] ?? 0), array_keys($labels)),
        ];
    }

    public static function kategori(string $dari, string $sampai): array
    {
        return self::all("SELECT k.nama_kategori, COUNT(DISTINCT b.id) AS judul, COUNT(p.id) AS pinjam
                          FROM kategori k
                          LEFT JOIN buku b ON b.kategori_id = k.id
                          LEFT JOIN peminjaman p ON p.buku_id = b.id AND p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY k.id, k.nama_kategori ORDER BY pinjam DESC, k.nama_kategori", [$dari, $sampai]);
    }

    public static function topBuku(string $dari, string $sampai, int $limit): array
    {
        return self::all("SELECT b.judul, b.kode_buku, COUNT(p.id) AS n
                          FROM peminjaman p JOIN buku b ON b.id = p.buku_id
                          WHERE p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY b.id, b.judul, b.kode_buku ORDER BY n DESC, b.judul LIMIT " . (int) $limit, [$dari, $sampai]);
    }

    public static function topAnggota(string $dari, string $sampai, int $limit): array
    {
        return self::all("SELECT a.nama, a.kelas, COUNT(p.id) AS n
                          FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id
                          WHERE p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY a.id, a.nama, a.kelas ORDER BY n DESC, a.nama LIMIT " . (int) $limit, [$dari, $sampai]);
    }
}
```

- [ ] **Step 4: Tulis `app/Controllers/AnalitikController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Analitik;

/** Halaman analitik (staf) + API JSON untuk chart interaktif. */
class AnalitikController extends Controller
{
    public function index(): void
    {
        $this->view('analitik/index', [
            'pageTitle' => 'Analitik', 'active' => 'analitik',
            'extraJs' => ['js/analytics.js'],
        ]);
    }

    public function api(): void
    {
        [$dari, $sampai] = Analitik::rentang($this->query('dari'), $this->query('sampai'));
        $periode = $this->query('periode');
        if (!isset(Analitik::PERIODE[$periode])) { $periode = 'bulanan'; }
        $this->json([
            'dari' => $dari, 'sampai' => $sampai, 'periode' => $periode,
            'kpi' => Analitik::kpi($dari, $sampai),
            'seri' => Analitik::seri($dari, $sampai, $periode),
            'kategori' => Analitik::kategori($dari, $sampai),
            'topBuku' => Analitik::topBuku($dari, $sampai, 5),
            'topAnggota' => Analitik::topAnggota($dari, $sampai, 5),
        ]);
    }
}
```

- [ ] **Step 5: Append routes**

```php
$r->get('/analitik',     'AnalitikController@index', $staff);
$r->get('/api/analitik', 'AnalitikController@api',   $staff);
```

- [ ] **Step 6: Tulis `app/Views/analitik/index.php`** (layout panel)

Wajib: form filter `method="get"` berisi `<select name="periode">` (option `bulanan`/`mingguan`/`tahunan`), `<input type="date" name="dari">`, `<input type="date" name="sampai">`, tombol "Terapkan"; kontainer `<div id="md-kpi" class="md-kpi-grid">`, `<div id="md-chart-seri" class="card">`, `<div id="md-chart-kategori" class="card">`, `<div id="md-top-buku" class="card">`, `<div id="md-top-anggota" class="card">`; status loading `<p id="md-analytics-loading">Memuat data…</p>`; empty state ditangani JS. Pola `page-intro` + `card` disalin dari dashboard/staf.php.

- [ ] **Step 7: Tulis `public/assets/js/analytics.js`**

```js
/* Chart SVG buatan sendiri untuk analitik. Tanpa library. */
(function () {
  var NS = 'http://www.w3.org/2000/svg';
  var warna = ['#4f7cff', '#22b07d', '#f5b301', '#e5484d', '#8b5cf6', '#0ea5e9'];
  var el = function (id) { return document.getElementById(id); };

  function svg(w, h) {
    var s = document.createElementNS(NS, 'svg');
    s.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    s.setAttribute('role', 'img');
    s.style.width = '100%';
    s.style.height = 'auto';
    return s;
  }
  function node(tag, attrs, text) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function tip(n, label) { n.appendChild(node('title', {}, label)); }

  function drawSeri(host, seri) {
    host.innerHTML = '';
    if (!seri.labels.length) { host.innerHTML = '<p class="muted">Tidak ada transaksi pada rentang ini.</p>'; return; }
    var W = 640, H = 260, pad = 34;
    var max = Math.max(1, Math.max.apply(null, seri.pinjam.concat(seri.kembali)));
    var s = svg(W, H);
    var groupW = (W - pad * 2) / seri.labels.length;
    seri.labels.forEach(function (label, i) {
      var x = pad + i * groupW;
      [['pinjam', '#4f7cff', 0], ['kembali', '#22b07d', 1]].forEach(function (pair) {
        var v = seri[pair[0]][i];
        var h = (H - pad * 2) * v / max;
        var bw = Math.min(22, groupW / 2 - 4);
        var rect = node('rect', { x: x + groupW / 2 - bw + pair[2] * bw, y: H - pad - h, width: bw, height: Math.max(1, h), rx: 3, fill: pair[1] });
        tip(rect, label + ' — ' + pair[0] + ': ' + v);
        s.appendChild(rect);
      });
      var t = node('text', { x: x + groupW / 2, y: H - 10, 'text-anchor': 'middle', 'font-size': 10, fill: '#667' }, label);
      s.appendChild(t);
    });
    s.appendChild(node('line', { x1: pad, y1: H - pad, x2: W - pad, y2: H - pad, stroke: '#dde' }));
    host.appendChild(s);
  }

  function drawDonut(host, rows) {
    host.innerHTML = '';
    var total = rows.reduce(function (a, r) { return a + Number(r.pinjam); }, 0);
    if (!total) { host.innerHTML = '<p class="muted">Belum ada peminjaman pada rentang ini.</p>'; return; }
    var s = svg(220, 220), cx = 110, cy = 110, r = 80, C = 2 * Math.PI * r, off = 0;
    rows.forEach(function (row, i) {
      var v = Number(row.pinjam);
      if (!v) return;
      var frac = v / total;
      var c = node('circle', { cx: cx, cy: cy, r: r, fill: 'none', stroke: warna[i % warna.length], 'stroke-width': 30,
        'stroke-dasharray': (frac * C) + ' ' + C, 'stroke-dashoffset': -off * C, transform: 'rotate(-90 ' + cx + ' ' + cy + ')' });
      tip(c, row.nama_kategori + ': ' + v + ' peminjaman');
      s.appendChild(c);
      off += frac;
    });
    s.appendChild(node('text', { x: cx, y: cy + 5, 'text-anchor': 'middle', 'font-size': 20, 'font-weight': 700, fill: '#223' }, String(total)));
    host.appendChild(s);
    var legend = document.createElement('ul');
    legend.className = 'md-legend';
    rows.forEach(function (row, i) {
      var li = document.createElement('li');
      li.innerHTML = '<i style="background:' + warna[i % warna.length] + '"></i> ' + row.nama_kategori + ' <b>' + row.pinjam + '</b>';
      legend.appendChild(li);
    });
    host.appendChild(legend);
  }

  function drawBars(host, rows, key, labelKey) {
    host.innerHTML = '';
    if (!rows.length) { host.innerHTML = '<p class="muted">Belum ada data pada rentang ini.</p>'; return; }
    var max = Math.max.apply(null, rows.map(function (r) { return Number(r.n); }));
    rows.forEach(function (row) {
      var div = document.createElement('div');
      div.className = 'md-hbar';
      div.innerHTML = '<span class="md-hbar-label" title="' + row[labelKey].replace(/"/g, '&quot;') + '">' + row[labelKey] + '</span>' +
        '<span class="md-hbar-track"><i style="width:' + Math.max(3, Number(row.n) / max * 100) + '%"></i></span>' +
        '<b>' + row.n + '</b>';
      host.appendChild(div);
    });
  }

  function renderKpi(kpi) {
    var kartu = [
      ['Total buku', kpi.buku], ['Anggota aktif', kpi.anggota], ['Tersedia', kpi.tersedia],
      ['Dipinjam', kpi.dipinjam], ['Dikembalikan', kpi.kembali], ['Terlambat', kpi.terlambat],
    ];
    el('md-kpi').innerHTML = kartu.map(function (k) {
      return '<div class="card md-kpi"><span class="muted">' + k[0] + '</span><strong>' + Number(k[1]).toLocaleString('id-ID') + '</strong></div>';
    }).join('');
  }

  function load() {
    var f = document.getElementById('md-analytics-filter');
    var q = new URLSearchParams(new FormData(f));
    el('md-analytics-loading').hidden = false;
    fetch(window.APP.base + '/api/analitik?' + q.toString(), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        el('md-analytics-loading').hidden = true;
        renderKpi(d.kpi);
        drawSeri(el('md-chart-seri'), d.seri);
        drawDonut(el('md-chart-kategori'), d.kategori);
        drawBars(el('md-top-buku'), d.topBuku, 'n', 'judul');
        drawBars(el('md-top-anggota'), d.topAnggota, 'n', 'nama');
      })
      .catch(function () {
        el('md-analytics-loading').hidden = true;
        el('md-kpi').innerHTML = '<p class="muted">Gagal memuat data. Coba lagi.</p>';
      });
  }

  var form = document.getElementById('md-analytics-filter');
  if (form) { form.addEventListener('submit', function (e) { e.preventDefault(); load(); }); load(); }
})();
```

- [ ] **Step 8: Append CSS ke `modules.css`**

```css
/* F2 Analitik */
.md-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .8rem; margin-bottom: 1rem; }
.md-kpi strong { display: block; font-size: 26px; margin-top: .2rem; }
.md-legend { list-style: none; padding: 0; margin: .8rem 0 0; display: grid; gap: .3rem; font-size: 13px; }
.md-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }
.md-hbar { display: grid; grid-template-columns: minmax(90px, 1fr) 2fr auto; gap: .6rem; align-items: center; padding: .35rem 0; font-size: 13px; }
.md-hbar-label { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.md-hbar-track { background: var(--line, #eef); border-radius: 6px; height: 10px; overflow: hidden; }
.md-hbar-track i { display: block; height: 100%; background: #4f7cff; border-radius: 6px; }
```

- [ ] **Step 9: php -l + test + smoke DB**

```bash
php -l app/Models/Analitik.php && php -l app/Controllers/AnalitikController.php && php -l app/Views/analitik/index.php
node tests/analitik_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Analitik.php'; var_export(Analitik::kpi('2026-01-01','2026-12-31')); var_export(Analitik::seri('2026-01-01','2026-12-31','bulanan'));"
```
Expected: PASS; KPI berisi angka (buku=18, anggota=6 dari data sampel); seri berisi labels/pinjam/kembali.

- [ ] **Step 10: Commit**

```bash
git add app/Models/Analitik.php app/Controllers/AnalitikController.php app/Views/analitik public/assets/js/analytics.js public/assets/css/modules.css app/Config/routes.php tests/analitik_contract.test.mjs
git commit -m "feat: dashboard analitik interaktif (F2)"
```

---

### Task 5: F3 — Reservasi buku

**Files:**
- Create: `app/Models/Reservasi.php`, `app/Controllers/ReservasiController.php`, `app/Views/reservasi/index.php`, `app/Views/reservasi/admin.php`, `tests/reservasi_contract.test.mjs`
- Modify: `app/Config/routes.php` (append), `app/Views/catalog/index.php`, `public/assets/js/catalog.js`

**Interfaces:**
- Consumes: `Notifikasi::buat()` (model lama), `setting('reservasi_masa_aktif')`, skema Task 2.
- Produces: interface `Reservasi::*`; `Reservasi::sweep()` dipanggil oleh `NotifikasiService::sweep()` (Task 9).

- [ ] **Step 1: Tulis failing test `tests/reservasi_contract.test.mjs`**

```js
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
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/reservasi_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Reservasi.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Reservasi buku stok habis: antrean FCFS + sweep otomatis. */
class Reservasi extends Model
{
    public static function aktif(int $anggotaId, int $bukuId): bool
    {
        return (int) self::value("SELECT COUNT(*) FROM reservasi
                                  WHERE anggota_id=? AND buku_id=? AND status IN ('menunggu','tersedia')",
            [$anggotaId, $bukuId]) > 0;
    }

    public static function buat(int $anggotaId, int $bukuId): array
    {
        self::begin();
        $buku = self::one('SELECT id, judul, stok FROM buku WHERE id=? FOR UPDATE', [$bukuId]);
        if (!$buku) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        if ((int) $buku['stok'] > 0) {
            throw new RuntimeException('Buku masih tersedia — langsung ajukan peminjaman saja.');
        }
        $ang = self::one("SELECT id FROM anggota WHERE id=? AND status='aktif' FOR UPDATE", [$anggotaId]);
        if (!$ang) {
            throw new RuntimeException('Akun anggota tidak aktif.');
        }
        $unpaid = (int) self::value("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE anggota_id=? AND status_denda='belum_bayar'", [$anggotaId]);
        if ($unpaid > 0) {
            throw new RuntimeException('Lunasi denda terlebih dahulu sebelum reservasi.');
        }
        if (self::aktif($anggotaId, $bukuId)) {
            throw new RuntimeException('Anda sudah punya reservasi aktif untuk buku ini.');
        }
        self::run("INSERT INTO reservasi (anggota_id, buku_id, status) VALUES (?,?,'menunggu')", [$anggotaId, $bukuId]);
        self::commit();
        return ['judul' => $buku['judul'], 'buku_id' => $bukuId];
    }

    public static function batal(int $id, int $anggotaId): void
    {
        $st = self::run("UPDATE reservasi SET status='batal', dibatalkan_at=NOW()
                         WHERE id=? AND anggota_id=? AND status IN ('menunggu','tersedia')", [$id, $anggotaId]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Reservasi tidak ditemukan atau tidak bisa dibatalkan.');
        }
    }

    /** Daftar milik anggota + posisi antrean (di_depan = jumlah reservasi aktif lebih dulu). */
    public static function daftarAnggota(int $anggotaId): array
    {
        return self::all("SELECT r.*, b.judul, b.kode_buku, b.cover,
            (SELECT COUNT(*) FROM reservasi x
             WHERE x.buku_id=r.buku_id AND x.status IN ('menunggu','tersedia') AND x.id < r.id) AS di_depan
            FROM reservasi r JOIN buku b ON b.id=r.buku_id
            WHERE r.anggota_id=? ORDER BY r.id DESC", [$anggotaId]);
    }

    public static function admin(string $status = ''): array
    {
        $w   = in_array($status, ['menunggu', 'tersedia', 'diambil', 'batal', 'kedaluwarsa'], true) ? 'WHERE r.status=?' : '';
        $par = $w ? [$status] : [];
        return self::all("SELECT r.*, a.nama, a.nis, a.kelas, b.judul, b.kode_buku, b.stok
                          FROM reservasi r JOIN anggota a ON a.id=r.anggota_id JOIN buku b ON b.id=r.buku_id
                          $w ORDER BY r.id", $par);
    }

    public static function tandaiDiambil(int $id): void
    {
        $st = self::run("UPDATE reservasi SET status='diambil', diambil_at=NOW() WHERE id=? AND status='tersedia'", [$id]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Reservasi tidak ditemukan atau belum berstatus tersedia.');
        }
    }

    public static function tandaiKedaluwarsa(int $id): void
    {
        $st = self::run("UPDATE reservasi SET status='kedaluwarsa' WHERE id=? AND status IN ('menunggu','tersedia')", [$id]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Reservasi tidak ditemukan.');
        }
    }

    /**
     * Otomasi (dipanggil NotifikasiService::sweep):
     * 1) 'tersedia' lewat expires_at -> 'kedaluwarsa' + notifikasi.
     * 2) buku stok>0 dengan antrean 'menunggu' -> terdepan jadi 'tersedia' + notifikasi.
     */
    public static function sweep(): void
    {
        $masa = max(1, (int) setting('reservasi_masa_aktif', 3));

        $expired = self::all("SELECT r.id, a.user_id, b.judul FROM reservasi r
                              JOIN anggota a ON a.id=r.anggota_id JOIN buku b ON b.id=r.buku_id
                              WHERE r.status='tersedia' AND r.expires_at IS NOT NULL AND r.expires_at < NOW()");
        foreach ($expired as $r) {
            $st = self::run("UPDATE reservasi SET status='kedaluwarsa' WHERE id=? AND status='tersedia'", [$r['id']]);
            if ($st->rowCount() > 0) {
                Notifikasi::buat((int) $r['user_id'], 'reservasi_kedaluwarsa', 'Reservasi kedaluwarsa',
                    'Masa ambil reservasi "' . $r['judul'] . '" telah lewat. Reservasi dibatalkan otomatis.', '/reservasi');
            }
        }

        $bukuIds = self::all("SELECT DISTINCT r.buku_id FROM reservasi r JOIN buku b ON b.id=r.buku_id
                              WHERE r.status='menunggu' AND b.stok > 0");
        foreach ($bukuIds as $row) {
            self::begin();
            $pertama = self::one("SELECT r.id, a.user_id, b.judul FROM reservasi r
                                  JOIN anggota a ON a.id=r.anggota_id JOIN buku b ON b.id=r.buku_id
                                  WHERE r.buku_id=? AND r.status='menunggu' ORDER BY r.id ASC LIMIT 1 FOR UPDATE", [$row['buku_id']]);
            if ($pertama) {
                self::run("UPDATE reservasi SET status='tersedia', tersedia_at=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL ? DAY) WHERE id=?",
                    [$masa, $pertama['id']]);
                Notifikasi::buat((int) $pertama['user_id'], 'reservasi_tersedia', 'Reservasi tersedia',
                    'Buku "' . $pertama['judul'] . '" tersedia untuk Anda. Ambil dalam ' . $masa . ' hari.', '/reservasi');
            }
            self::commit();
        }
    }
}
```

- [ ] **Step 4: Tulis `app/Controllers/ReservasiController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Reservasi;

/** Reservasi buku: anggota (antrean sendiri) & staf (kelola antrean). */
class ReservasiController extends Controller
{
    public function index(): void
    {
        $this->view('reservasi/index', [
            'pageTitle' => 'Reservasi Saya', 'active' => 'reservasi',
            'rows' => Reservasi::daftarAnggota((int) user()['anggota_id']),
        ]);
    }

    public function buat(): void
    {
        $this->attempt(function () {
            $r = Reservasi::buat((int) user()['anggota_id'], $this->int('buku_id'));
            log_aktivitas('reservasi_buat', $r['judul']);
            $this->flash('success', 'Reservasi "' . $r['judul'] . '" masuk antrean.');
        }, $this->back('/'));
    }

    public function batal(): void
    {
        $this->attempt(function () {
            Reservasi::batal($this->int('id'), (int) user()['anggota_id']);
            log_aktivitas('reservasi_batal', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi dibatalkan.');
        }, $this->back('/reservasi'));
    }

    public function admin(): void
    {
        $this->view('reservasi/admin', [
            'pageTitle' => 'Reservasi Buku', 'active' => 'reservasi',
            'status' => $this->query('status', ''),
            'rows' => Reservasi::admin($this->query('status', '')),
        ]);
    }

    public function tandaiDiambil(): void
    {
        $this->attempt(function () {
            Reservasi::tandaiDiambil($this->int('id'));
            log_aktivitas('reservasi_diambil', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi ditandai diambil.');
        }, $this->back('/reservasi/admin'));
    }

    public function tandaiKedaluwarsa(): void
    {
        $this->attempt(function () {
            Reservasi::tandaiKedaluwarsa($this->int('id'));
            log_aktivitas('reservasi_kedaluwarsa', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi ditandai kedaluwarsa.');
        }, $this->back('/reservasi/admin'));
    }
}
```

- [ ] **Step 5: Append routes**

```php
$r->get('/reservasi',             'ReservasiController@index',            $member);
$r->post('/reservasi/buat',       'ReservasiController@buat',             $member);
$r->post('/reservasi/batal',      'ReservasiController@batal',            $member);
$r->get('/reservasi/admin',       'ReservasiController@admin',            $staff);
$r->post('/reservasi/diambil',    'ReservasiController@tandaiDiambil',    $staff);
$r->post('/reservasi/kedaluwarsa','ReservasiController@tandaiKedaluwarsa',$staff);
```

- [ ] **Step 6: Views**

`app/Views/reservasi/index.php` (panel): judul "Reservasi Saya"; empty state "Belum ada reservasi."; tabel/kartu per reservasi: `cover_thumb`, judul, status badge (`menunggu`→b-warn "Menunggu antrean #<?= (int)$r['di_depan'] + 1 ?>", `tersedia`→b-ok + "Ambil sebelum <?= e(tgl($r['expires_at'])) ?>", lainnya label sesuai), tombol form POST `/reservasi/batal` hanya untuk status menunggu/tersedia (dengan confirm).

`app/Views/reservasi/admin.php` (panel): judul "Reservasi Buku"; chip filter status (semua/menunggu/tersedia/diambil/batal/kedaluwarsa via `?status=`); tabel: anggota (nama, kelas), buku, status, dibuat, tersedia s/d; aksi: form POST `/reservasi/diambil` (untuk tersedia), `/reservasi/kedaluwarsa` (untuk menunggu/tersedia). Pola tabel dari `sirkulasi/index.php`.

- [ ] **Step 7: Integrasi katalog**

`app/Views/catalog/index.php` — di `.modal-f`, setelah form wishlist, tambahkan:
```html
<form method="post" action="<?= url('/reservasi/buat') ?>" id="reservForm" class="hidden">
  <?= csrf_field() ?><input type="hidden" name="buku_id" id="reservBukuId"><input type="hidden" name="back" value="/katalog">
  <button class="btn btn-ghost" type="submit" id="reservBtn">Reservasi Buku</button>
</form>
```

`public/assets/js/catalog.js` — di render modal yang sama dengan Task 3, tambahkan:
```js
const reservForm = m.querySelector('#reservForm');
if (reservForm) {
  reservForm.classList.toggle('hidden', Number(b.stok) > 0);
  m.querySelector('#reservBukuId').value = b.id;
}
```

- [ ] **Step 8: php -l + test + smoke DB**

```bash
php -l app/Models/Reservasi.php && php -l app/Controllers/ReservasiController.php
php -l app/Views/reservasi/index.php && php -l app/Views/reservasi/admin.php
node tests/reservasi_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Notifikasi.php'; require 'app/Models/Reservasi.php'; App\Models\Reservasi::buat(1, 1); try { App\Models\Reservasi::buat(1, 1); echo 'DUP-OK?'; } catch (RuntimeException \$e) { echo 'anti-duplikat OK: ' . \$e->getMessage() . PHP_EOL; }"
```
Expected: PASS; smoke: reservasi pertama sukses (buku 1 stok 5 — CATATAN: untuk smoke ini set dulu `UPDATE buku SET stok=0 WHERE id=1` lewat mysql, lalu kembalikan setelah uji), reservasi kedua ditolak.

- [ ] **Step 9: Commit**

```bash
git add app/Models/Reservasi.php app/Controllers/ReservasiController.php app/Views/reservasi app/Config/routes.php app/Views/catalog/index.php public/assets/js/catalog.js tests/reservasi_contract.test.mjs
git commit -m "feat: reservasi buku antrean FCFS + sweep otomatis (F3)"
```

---

### Task 6: F4 — E-Book digital (PDF)

**Files:**
- Create: `app/Models/Ebook.php`, `app/Controllers/EbookController.php`, `app/Views/ebook/index.php`, `app/Views/ebook/detail.php`, `app/Views/ebook/baca.php`, `app/Views/ebook/admin.php`, `tests/ebook_contract.test.mjs`
- Modify: `app/Config/routes.php` (append)

**Interfaces:**
- Consumes: skema Task 2, `setting('ebook_maks_mb')`, pola `App\Core\Upload` (referensi validasi, bukan dipakai langsung karena khusus gambar).
- Produces: interface `Ebook::*`; `storage/ebooks/` + `.htaccess` dibuat otomatis oleh `Ebook::storageDir()`.

- [ ] **Step 1: Tulis failing test `tests/ebook_contract.test.mjs`**

```js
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
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/ebook_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Ebook.php`**

```php
<?php
namespace App\Models;

use App\Core\HttpException;
use App\Core\Model;
use RuntimeException;

/** E-book PDF: metadata + penyimpanan aman di luar docroot + streaming guarded. */
class Ebook extends Model
{
    public static function storageDir(): string
    {
        $dir = ROOT_PATH . '/storage/ebooks';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
            file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    public static function paginate(string $q, int $kat, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(e.judul LIKE ? OR e.penulis LIKE ? OR e.kode_ebook LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) { $c[] = 'e.kategori_id=?'; $p[] = $kat; }
        $w = $c ? 'WHERE ' . implode(' AND ', $c) : '';
        $total = (int) self::value("SELECT COUNT(*) FROM ebook e $w", $p);
        $rows = self::all("SELECT e.id, e.kode_ebook, e.judul, e.penulis, e.penerbit, e.tahun, e.deskripsi, e.jumlah_baca, k.nama_kategori
                           FROM ebook e JOIN kategori k ON k.id=e.kategori_id
                           $w ORDER BY e.judul LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    public static function find(int $id): ?array
    {
        return self::one('SELECT e.*, k.nama_kategori FROM ebook e JOIN kategori k ON k.id=e.kategori_id WHERE e.id=?', [$id]);
    }

    public static function kodeDipakai(string $kode, int $exceptId): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM ebook WHERE kode_ebook=? AND id<>?', [$kode, $exceptId]) > 0;
    }

    public static function create(array $d): int
    {
        self::run('INSERT INTO ebook (kode_ebook, judul, penulis, penerbit, tahun, kategori_id, deskripsi, file_pdf, ukuran) VALUES (?,?,?,?,?,?,?,?,?)',
            [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['deskripsi'], $d['file'], $d['ukuran']]);
        return (int) self::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $set = 'kode_ebook=?, judul=?, penulis=?, penerbit=?, tahun=?, kategori_id=?, deskripsi=?';
        $par = [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['deskripsi']];
        if (array_key_exists('file', $d)) {
            $set .= ', file_pdf=?, ukuran=?';
            $par[] = $d['file'];
            $par[] = $d['ukuran'];
        }
        $par[] = $id;
        self::run("UPDATE ebook SET $set WHERE id=?", $par);
    }

    public static function delete(int $id): void
    {
        $e = self::find($id);
        if ($e && preg_match('/^[a-f0-9]{32}\.pdf$/', (string) $e['file_pdf'])) {
            @unlink(self::storageDir() . '/' . $e['file_pdf']);
        }
        self::run('DELETE FROM ebook WHERE id=?', [$id]);
    }

    public static function fileLama(int $id): ?string
    {
        $f = self::value('SELECT file_pdf FROM ebook WHERE id=?', [$id]);
        return $f ? (string) $f : null;
    }

    public static function catatBaca(int $ebookId, int $userId): void
    {
        self::run('INSERT INTO ebook_baca (ebook_id, user_id) VALUES (?,?)', [$ebookId, $userId]);
        self::run('UPDATE ebook SET jumlah_baca = jumlah_baca + 1 WHERE id=?', [$ebookId]);
    }

    /** Stream PDF dengan header aman. Dipanggil hanya lewat route ber-middleware auth. */
    public static function stream(int $id): void
    {
        $e = self::find($id);
        if (!$e) {
            throw new HttpException(404, 'E-book tidak ditemukan.');
        }
        $f = (string) $e['file_pdf'];
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $f)) {
            throw new HttpException(403, 'Akses berkas ditolak.');
        }
        $path = self::storageDir() . '/' . $f;
        if (!is_file($path)) {
            throw new HttpException(404, 'Berkas PDF tidak ditemukan di server.');
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $e['kode_ebook'] . '.pdf"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }
}
```

- [ ] **Step 4: Tulis `app/Controllers/EbookController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Ebook;
use App\Models\Kategori;
use RuntimeException;

/** Katalog e-book (semua login), pembaca PDF, dan kelola e-book (staf). */
class EbookController extends Controller
{
    public function index(): void
    {
        [$rows, $total] = Ebook::paginate($this->query('q'), (int) ($this->query('kategori') ?: 0), page_param(), per_page());
        $this->view('ebook/index', [
            'pageTitle' => 'E-Book', 'active' => 'ebook',
            'rows' => $rows, 'total' => $total,
            'q' => $this->query('q'), 'kategori' => Kategori::withCount(),
            'katAktif' => (int) ($this->query('kategori') ?: 0),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q'), 'kategori' => (int) ($this->query('kategori') ?: 0)]),
        ]);
    }

    public function detail(int $id): void
    {
        $e = Ebook::find($id);
        if (!$e) { $this->flash('error', 'E-book tidak ditemukan.'); $this->redirect('/ebook'); }
        $this->view('ebook/detail', ['pageTitle' => $e['judul'], 'active' => 'ebook', 'e' => $e]);
    }

    public function baca(int $id): void
    {
        $e = Ebook::find($id);
        if (!$e) { $this->flash('error', 'E-book tidak ditemukan.'); $this->redirect('/ebook'); }
        $this->view('ebook/baca', ['pageTitle' => 'Baca: ' . $e['judul'], 'active' => 'ebook', 'e' => $e]);
    }

    public function stream(int $id): void
    {
        Ebook::catatBaca($id, (int) user()['id']);
        Ebook::stream($id);
    }

    public function admin(): void
    {
        [$rows, $total] = Ebook::paginate($this->query('q'), 0, page_param(), per_page());
        $this->view('ebook/admin', [
            'pageTitle' => 'Kelola E-Book', 'active' => 'ebook',
            'rows' => $rows, 'total' => $total, 'q' => $this->query('q'),
            'kategori' => Kategori::withCount(),
            'maksMb' => (int) setting('ebook_maks_mb', 20),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q')]),
        ]);
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            $id     = $this->int('id');
            $kode   = strtoupper($this->str('kode'));
            $judul  = $this->str('judul');
            $penulis = $this->str('penulis');
            if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
                throw new RuntimeException('Kode e-book tidak valid (huruf besar/angka/strip, 2-20 karakter).');
            }
            if ($judul === '' || $penulis === '') {
                throw new RuntimeException('Judul dan penulis wajib diisi.');
            }
            if (Ebook::kodeDipakai($kode, $id)) {
                throw new RuntimeException('Kode e-book sudah dipakai.');
            }
            $d = [
                'kode' => $kode, 'judul' => $judul, 'penulis' => $penulis,
                'penerbit' => $this->str('penerbit'), 'tahun' => (int) ($this->str('tahun') ?: 0) ?: null,
                'kategori' => $this->int('kategori'), 'deskripsi' => $this->str('deskripsi'),
            ];
            if ($this->int('kategori') < 1) {
                throw new RuntimeException('Pilih kategori e-book.');
            }

            $fileBaru = null;
            if (!empty($_FILES['file_pdf']['tmp_name']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
                $maks = max(1, (int) setting('ebook_maks_mb', 20)) * 1024 * 1024;
                if ($_FILES['file_pdf']['size'] > $maks) {
                    throw new RuntimeException('Ukuran PDF melebihi batas ' . setting('ebook_maks_mb', 20) . ' MB.');
                }
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($_FILES['file_pdf']['tmp_name']) !== 'application/pdf') {
                    throw new RuntimeException('Berkas harus berupa PDF asli.');
                }
                if (substr(file_get_contents($_FILES['file_pdf']['tmp_name'], false, null, 0, 5), 0, 5) !== '%PDF-') {
                    throw new RuntimeException('Berkas bukan PDF yang valid.');
                }
                $fileBaru = bin2hex(random_bytes(16)) . '.pdf';
                if (!move_uploaded_file($_FILES['file_pdf']['tmp_name'], Ebook::storageDir() . '/' . $fileBaru)) {
                    throw new RuntimeException('Gagal menyimpan berkas PDF.');
                }
                $d['file'] = $fileBaru;
                $d['ukuran'] = (int) $_FILES['file_pdf']['size'];
            } elseif ($id === 0) {
                throw new RuntimeException('Unggah berkas PDF untuk e-book baru.');
            }

            if ($id > 0) {
                $lama = Ebook::fileLama($id);
                Ebook::update($id, $d);
                if ($fileBaru && $lama && preg_match('/^[a-f0-9]{32}\.pdf$/', $lama)) {
                    @unlink(Ebook::storageDir() . '/' . $lama);
                }
            } else {
                Ebook::create($d);
            }
            log_aktivitas($id > 0 ? 'ebook_ubah' : 'ebook_tambah', $kode . ': ' . $judul);
            $this->flash('success', 'E-book tersimpan.');
        }, $this->back('/ebook/admin'));
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            Ebook::delete($this->int('id'));
            log_aktivitas('ebook_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'E-book dihapus.');
        }, $this->back('/ebook/admin'));
    }
}
```

- [ ] **Step 5: Append routes**

```php
$r->get('/ebook',             'EbookController@index',  $auth);
$r->get('/ebook/detail/{id}', 'EbookController@detail', $auth);
$r->get('/ebook/baca/{id}',   'EbookController@baca',   $auth);
$r->get('/ebook/stream/{id}', 'EbookController@stream', $auth);
$r->get('/ebook/admin',       'EbookController@admin',  $staff);
$r->post('/ebook/simpan',     'EbookController@simpan', $staff);
$r->post('/ebook/hapus',      'EbookController@hapus',  $staff);
```

- [ ] **Step 6: Views (panel)**

- `ebook/index.php`: judul "E-Book", form GET pencarian `q`, chip kategori (pola katalog), grid kartu: judul, penulis, kategori badge, jumlah baca, tombol "Detail" (`/ebook/detail/{id}`). Empty state + `<?= $pager ?>`.
- `ebook/detail.php`: info lengkap (dl detail-list), tombol "Baca Sekarang" → `/ebook/baca/{id}`, tombol kembali.
- `ebook/baca.php`: `<iframe src="<?= url('/ebook/stream/' . (int) $e['id']) ?>" title="Pembaca PDF" style="width:100%;height:78vh;border:0;border-radius:12px"></iframe>` + catatan fallback link "Buka di tab baru" (`target="_blank"`).
- `ebook/admin.php`: tabel e-book (kode, judul, penulis, kategori, ukuran, jumlah baca, aksi edit/hapus) + form tambah/edit (`method="post" enctype="multipart/form-data" action="/ebook/simpan"`) berisi field kode/judul/penulis/penerbit/tahun/kategori/deskripsi + `<input type="file" name="file_pdf" accept="application/pdf">` + info batas `<?= (int) $maksMb ?> MB`. Edit mengisi form via JS inline kecil (data-* pada tombol edit) atau halaman sama dengan `?edit={id}` — pilih pola yang dipakai `buku/index.php` (modal form).

- [ ] **Step 7: php -l + test + smoke DB**

```bash
php -l app/Models/Ebook.php && php -l app/Controllers/EbookController.php
php -l app/Views/ebook/index.php && php -l app/Views/ebook/detail.php && php -l app/Views/ebook/baca.php && php -l app/Views/ebook/admin.php
node tests/ebook_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Ebook.php'; \$dir = App\Models\Ebook::storageDir(); file_put_contents(\$dir . '/' . str_repeat('a',32) . '.pdf', \"%PDF-1.4\nuji\"); \$id = App\Models\Ebook::create(['kode'=>'EB-TEST','judul'=>'Uji','penulis'=>'QA','penerbit'=>null,'tahun'=>2026,'kategori'=>1,'deskripsi'=>null,'file'=>str_repeat('a',32).'.pdf','ukuran'=>20]); App\Models\Ebook::catatBaca(\$id, 1); var_export(App\Models\Ebook::find(\$id)['jumlah_baca']); App\Models\Ebook::delete(\$id); echo PHP_EOL . 'cleanup OK' . PHP_EOL;"
```
Expected: PASS; smoke: `jumlah_baca` = 1, file terhapus saat delete, folder `storage/ebooks` berisi `.htaccess`.

- [ ] **Step 8: Commit**

```bash
git add app/Models/Ebook.php app/Controllers/EbookController.php app/Views/ebook app/Config/routes.php tests/ebook_contract.test.mjs
git commit -m "feat: e-book PDF dengan streaming aman (F4)"
```

---

### Task 7: F7 — Rekomendasi personal

**Files:**
- Create: `app/Models/Rekomendasi.php`, `app/Controllers/RekomendasiController.php`, `app/Views/rekomendasi/index.php`, `tests/rekomendasi_contract.test.mjs`
- Modify: `app/Config/routes.php` (append), `public/assets/css/modules.css` (append)

**Interfaces:**
- Consumes: tabel peminjaman, wishlist, ulasan, buku, kategori (Task 2+3), helper `cover_thumb()`.
- Produces: `Rekomendasi::untuk(int $anggotaId): array` dengan 5 section; tiap item punya kunci `id, judul, penulis, cover, nama_kategori, stok, rata, alasan`.

- [ ] **Step 1: Tulis failing test `tests/rekomendasi_contract.test.mjs`**

```js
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
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/rekomendasi_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Rekomendasi.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;

/** Rekomendasi ringan berbasis data asli: kategori favorit, populer, rating, mirip, terbaru. */
class Rekomendasi extends Model
{
    private const BOBOT_PINJAM = 3;
    private const BOBOT_WISHLIST = 2;
    private const BOBOT_ULASAN = 2;

    private static function kartu(array $b, string $alasan): array
    {
        $b['alasan'] = $alasan;
        $b['rata'] = isset($b['rata']) ? (float) $b['rata'] : 0.0;
        return $b;
    }

    /** Kategori favorit anggota: bobot pinjam(3) + wishlist(2) + ulasan>=4(2), 180 hari. */
    private static function kategoriFavorit(int $anggotaId): array
    {
        return self::all("SELECT b.kategori_id AS kid, k.nama_kategori, SUM(x.w) AS bobot
            FROM (
                SELECT p.buku_id AS bid, " . self::BOBOT_PINJAM . " AS w FROM peminjaman p
                  WHERE p.anggota_id=? AND p.tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
                UNION ALL
                SELECT w.buku_id, " . self::BOBOT_WISHLIST . " FROM wishlist w WHERE w.anggota_id=?
                UNION ALL
                SELECT u.buku_id, " . self::BOBOT_ULASAN . " FROM ulasan u
                  WHERE u.anggota_id=? AND u.rating >= 4 AND u.status='aktif'
            ) x JOIN buku b ON b.id=x.bid JOIN kategori k ON k.id=b.kategori_id
            GROUP BY b.kategori_id, k.nama_kategori ORDER BY bobot DESC LIMIT 3",
            [$anggotaId, $anggotaId, $anggotaId]);
    }

    private static function pilih(string $where, array $par, int $limit): array
    {
        return self::all("SELECT b.id, b.judul, b.penulis, b.cover, b.stok, k.nama_kategori,
                                 COALESCE(ur.rata, 0) AS rata
                          FROM buku b JOIN kategori k ON k.id=b.kategori_id
                          LEFT JOIN (SELECT buku_id, ROUND(AVG(rating),1) AS rata FROM ulasan WHERE status='aktif' GROUP BY buku_id) ur ON ur.buku_id=b.id
                          WHERE $where ORDER BY b.stok DESC, b.judul LIMIT " . (int) $limit, $par);
    }

    public static function untuk(int $anggotaId): array
    {
        $sudah = self::all("SELECT buku_id FROM peminjaman WHERE anggota_id=?
                            UNION SELECT buku_id FROM wishlist WHERE anggota_id=?
                            UNION SELECT buku_id FROM ulasan WHERE anggota_id=?", [$anggotaId, $anggotaId, $anggotaId]);
        $exclude = array_map('intval', array_column($sudah, 'buku_id'));
        $notIn = $exclude ? 'b.id NOT IN (' . implode(',', $exclude) . ') AND ' : '';

        $fav = self::kategoriFavorit($anggotaId);
        $untuk = [];
        if ($fav) {
            $kids = array_map('intval', array_column($fav, 'kid'));
            $nama = (string) $fav[0]['nama_kategori'];
            $rows = self::pilih($notIn . 'b.kategori_id IN (' . implode(',', $kids) . ')', [], 6);
            foreach ($rows as $b) { $untuk[] = self::kartu($b, 'Karena kamu menyukai kategori ' . $nama); }
        }

        $populer = [];
        foreach (self::all("SELECT b.id, b.judul, b.penulis, b.cover, b.stok, k.nama_kategori, COUNT(p.id) AS n,
                                   COALESCE(ur.rata,0) AS rata
                            FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN kategori k ON k.id=b.kategori_id
                            LEFT JOIN (SELECT buku_id, ROUND(AVG(rating),1) AS rata FROM ulasan WHERE status='aktif' GROUP BY buku_id) ur ON ur.buku_id=b.id
                            WHERE p.tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                            GROUP BY b.id, b.judul, b.penulis, b.cover, b.stok, k.nama_kategori, ur.rata
                            ORDER BY n DESC, b.judul LIMIT 6") as $b) {
            $populer[] = self::kartu($b, 'Populer di perpustakaan');
        }

        $rating = [];
        foreach (self::all("SELECT b.id, b.judul, b.penulis, b.cover, b.stok, k.nama_kategori, ur.rata, ur.jumlah
                            FROM buku b JOIN kategori k ON k.id=b.kategori_id
                            JOIN (SELECT buku_id, ROUND(AVG(rating),1) AS rata, COUNT(*) AS jumlah FROM ulasan WHERE status='aktif' GROUP BY buku_id) ur ON ur.buku_id=b.id
                            WHERE ur.rata >= 4 ORDER BY ur.rata DESC, ur.jumlah DESC LIMIT 6") as $b) {
            $rating[] = self::kartu($b, 'Disukai pembaca (' . number_format((float) $b['rata'], 1) . ' bintang)');
        }

        $mirip = [];
        $terakhir = self::one("SELECT b.id, b.judul, b.kategori_id FROM peminjaman p JOIN buku b ON b.id=p.buku_id
                               WHERE p.anggota_id=? ORDER BY p.id DESC LIMIT 1", [$anggotaId]);
        if ($terakhir) {
            $rows = self::pilih($notIn . 'b.kategori_id=? AND b.id<>?', [(int) $terakhir['kategori_id'], (int) $terakhir['id']], 4);
            foreach ($rows as $b) { $mirip[] = self::kartu($b, 'Mirip dengan "' . $terakhir['judul'] . '"'); }
        }

        $terbaru = [];
        foreach (self::pilih('1=1', [], 6) as $b) {
            $terbaru[] = self::kartu($b, 'Baru ditambahkan');
        }
        // terbaru benar-benar urut created_at:
        $terbaru = [];
        foreach (self::all("SELECT b.id, b.judul, b.penulis, b.cover, b.stok, k.nama_kategori, COALESCE(ur.rata,0) AS rata
                            FROM buku b JOIN kategori k ON k.id=b.kategori_id
                            LEFT JOIN (SELECT buku_id, ROUND(AVG(rating),1) AS rata FROM ulasan WHERE status='aktif' GROUP BY buku_id) ur ON ur.buku_id=b.id
                            ORDER BY b.created_at DESC, b.id DESC LIMIT 6") as $b) {
            $terbaru[] = self::kartu($b, 'Baru ditambahkan');
        }

        // Fallback anggota baru: section personal diisi dari populer.
        if (!$untuk) { $untuk = $populer; }
        if (!$mirip) { $mirip = $rating; }

        return ['untuk' => $untuk, 'populer' => $populer, 'rating' => $rating, 'mirip' => $mirip, 'terbaru' => $terbaru];
    }
}
```

Catatan implementasi: blok `$terbaru` pertama di atas sengaja diganti — HAPUS blok pertama (yang memakai `pilih('1=1', ...)`) dan pertahankan hanya query `ORDER BY b.created_at DESC` (kode final cukup satu blok). Ini ditulis eksplisit agar tidak ada duplikasi.

- [ ] **Step 4: Tulis `app/Controllers/RekomendasiController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Rekomendasi;

/** Halaman rekomendasi personal anggota. */
class RekomendasiController extends Controller
{
    public function index(): void
    {
        $this->view('rekomendasi/index', [
            'pageTitle' => 'Rekomendasi', 'active' => 'rekomendasi',
            'sections' => Rekomendasi::untuk((int) user()['anggota_id']),
        ]);
    }
}
```

- [ ] **Step 5: Append routes**

```php
$r->get('/rekomendasi', 'RekomendasiController@index', $member);
```

- [ ] **Step 6: Tulis `app/Views/rekomendasi/index.php`** (panel)

Judul "Rekomendasi untuk Anda"; 5 section berurutan: "Direkomendasikan untuk Anda", "Populer", "Rating Tertinggi", "Mirip", "Terbaru". Tiap section: `<h2>` + grid kartu (pola `book-grid` katalog): `cover_thumb($b)`, judul (link `/buku/{kode}`? — item rekomendasi tidak punya kode_buku; link ke `/ebook`? TIDAK — link ke katalog `/?q=<judul>`), penulis, badge stok: `stok > 0` → "Tersedia (n)", else `<span class="badge b-warn">sedang dipinjam</span>`; alasan: `<p class="md-alasan muted"><?= e($b['alasan']) ?></p>`. Empty state per section.

- [ ] **Step 7: Append CSS**

```css
/* F7 Rekomendasi */
.md-alasan { font-size: 12px; font-style: italic; margin: .3rem 0 0; }
.md-section { margin-bottom: 1.6rem; }
```

- [ ] **Step 8: php -l + test + smoke DB**

```bash
php -l app/Models/Rekomendasi.php && php -l app/Controllers/RekomendasiController.php && php -l app/Views/rekomendasi/index.php
node tests/rekomendasi_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Rekomendasi.php'; \$s = App\Models\Rekomendasi::untuk(1); foreach (\$s as \$k => \$v) { echo \$k . ': ' . count(\$v) . PHP_EOL; }"
```
Expected: PASS; kelima section terisi (anggota 1 punya riwayat).

- [ ] **Step 9: Commit**

```bash
git add app/Models/Rekomendasi.php app/Controllers/RekomendasiController.php app/Views/rekomendasi app/Config/routes.php public/assets/css/modules.css tests/rekomendasi_contract.test.mjs
git commit -m "feat: rekomendasi buku personal berbasis data asli (F7)"
```

---

### Task 8: F8 — Inventori lanjutan

**Files:**
- Create: `app/Models/Inventori.php`, `app/Controllers/InventoriController.php`, `app/Views/inventori/index.php`, `app/Views/inventori/riwayat.php`, `tests/inventori_contract.test.mjs`
- Modify: `app/Config/routes.php` (append), `public/assets/css/modules.css` (append)

**Interfaces:**
- Consumes: kolom `buku.stok_rusak/stok_hilang/stok_perawatan` (Task 2), `setting('stok_minimum')`.
- Produces: interface `Inventori::*`. Invarian: `stok_total = stok + dipinjam + stok_rusak + stok_hilang + stok_perawatan`.

- [ ] **Step 1: Tulis failing test `tests/inventori_contract.test.mjs`**

```js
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
assert.match(model, /const JENIS = \['rusak','hilang','perawatan','perbaikan','ditemukan','penyesuaian'\]/);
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
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/inventori_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Inventori.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Inventori: kondisi eksemplar (rusak/hilang/perawatan) + riwayat penyesuaian.
 *  Invarian: stok_total = stok + dipinjam + stok_rusak + stok_hilang + stok_perawatan. */
class Inventori extends Model
{
    public const JENIS = ['rusak', 'hilang', 'perawatan', 'perbaikan', 'ditemukan', 'penyesuaian'];

    public static function daftar(string $q, int $kat, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(b.judul LIKE ? OR b.kode_buku LIKE ? OR b.penulis LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) { $c[] = 'b.kategori_id=?'; $p[] = $kat; }
        $w = $c ? 'WHERE ' . implode(' AND ', $c) : '';
        $total = (int) self::value("SELECT COUNT(*) FROM buku b $w", $p);
        $rows = self::all("SELECT b.*, k.nama_kategori, k.kode_rak, (b.stok_total - b.stok - b.stok_rusak - b.stok_hilang - b.stok_perawatan) AS dipinjam
                           FROM buku b JOIN kategori k ON k.id=b.kategori_id
                           $w ORDER BY b.judul LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    public static function ringkasan(): array
    {
        return self::one("SELECT COALESCE(SUM(stok_total),0) AS total, COALESCE(SUM(stok),0) AS tersedia,
                                 COALESCE(SUM(stok_rusak),0) AS rusak, COALESCE(SUM(stok_hilang),0) AS hilang,
                                 COALESCE(SUM(stok_perawatan),0) AS perawatan,
                                 COALESCE(SUM(stok_total - stok - stok_rusak - stok_hilang - stok_perawatan),0) AS dipinjam
                          FROM buku");
    }

    public static function menipis(int $limit = 10): array
    {
        $min = max(0, (int) setting('stok_minimum', 2));
        return self::all("SELECT id, kode_buku, judul, stok FROM buku WHERE stok <= ? ORDER BY stok ASC, judul LIMIT " . (int) $limit, [$min]);
    }

    private static function pinjamAktif(int $bukuId): int
    {
        return (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE buku_id=? AND status IN ('dipinjam','menunggu_pengembalian')", [$bukuId]);
    }

    public static function sesuaikan(int $bukuId, string $jenis, int $jumlah, string $keterangan, int $userId): void
    {
        if (!in_array($jenis, self::JENIS, true)) {
            throw new RuntimeException('Jenis penyesuaian tidak dikenal.');
        }
        if ($jumlah < 1) {
            throw new RuntimeException('Jumlah minimal 1.');
        }
        $keterangan = trim($keterangan);
        self::begin();
        $b = self::one('SELECT stok, stok_total, stok_rusak, stok_hilang, stok_perawatan FROM buku WHERE id=? FOR UPDATE', [$bukuId]);
        if (!$b) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        $stok = (int) $b['stok'];
        $total = (int) $b['stok_total'];
        $rusak = (int) $b['stok_rusak'];
        $hilang = (int) $b['stok_hilang'];
        $rawat = (int) $b['stok_perawatan'];
        $pinjam = $total - $stok - $rusak - $hilang - $rawat;

        switch ($jenis) {
            case 'rusak':
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat rusak.'); }
                $stok -= $jumlah; $rusak += $jumlah;
                break;
            case 'perawatan':
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat perawatan.'); }
                $stok -= $jumlah; $rawat += $jumlah;
                break;
            case 'perbaikan':
                if ($rusak < $jumlah) { throw new RuntimeException('Jumlah melebihi eksemplar yang tercatat rusak.'); }
                $rusak -= $jumlah; $stok += $jumlah;
                break;
            case 'ditemukan':
                if ($hilang < $jumlah) { throw new RuntimeException('Jumlah melebihi eksemplar yang tercatat hilang.'); }
                $hilang -= $jumlah; $stok += $jumlah;
                break;
            case 'hilang':
                if (self::pinjamAktif($bukuId) > 0) {
                    throw new RuntimeException('Selesaikan transaksi peminjaman aktif buku ini di Sirkulasi terlebih dahulu.');
                }
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat hilang.'); }
                $stok -= $jumlah; $total -= $jumlah; $hilang += $jumlah;
                break;
            case 'penyesuaian':
                // jumlah = stok_total BARU hasil opname
                if ($jumlah < $pinjam) {
                    throw new RuntimeException("Total tidak boleh kurang dari buku yang sedang dipinjam ($pinjam).");
                }
                $total = $jumlah;
                $stok = $total - $pinjam - $rusak - $hilang - $rawat;
                if ($stok < 0) {
                    throw new RuntimeException('Hasil opname membuat stok negatif. Periksa kembali angka kondisi.');
                }
                break;
        }

        self::run('UPDATE buku SET stok=?, stok_total=?, stok_rusak=?, stok_hilang=?, stok_perawatan=? WHERE id=?',
            [$stok, $total, $rusak, $hilang, $rawat, $bukuId]);
        self::run('INSERT INTO inventori_log (buku_id, user_id, jenis, jumlah, keterangan) VALUES (?,?,?,?,?)',
            [$bukuId, $userId, $jenis, $jumlah, $keterangan !== '' ? $keterangan : null]);
        self::commit();
    }

    public static function riwayat(int $bukuId, int $page, int $per): array
    {
        $w = $bukuId > 0 ? 'WHERE l.buku_id=?' : '';
        $p = $bukuId > 0 ? [$bukuId] : [];
        $total = (int) self::value("SELECT COUNT(*) FROM inventori_log l $w", $p);
        $rows = self::all("SELECT l.*, b.judul, b.kode_buku, u.nama AS petugas
                           FROM inventori_log l JOIN buku b ON b.id=l.buku_id JOIN users u ON u.id=l.user_id
                           $w ORDER BY l.id DESC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }
}
```

- [ ] **Step 4: Tulis `app/Controllers/InventoriController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Inventori;
use App\Models\Kategori;

/** Inventori buku: kondisi eksemplar, penyesuaian, riwayat, stok menipis. */
class InventoriController extends Controller
{
    public function index(): void
    {
        [$rows, $total] = Inventori::daftar($this->query('q'), (int) ($this->query('kategori') ?: 0), page_param(), per_page());
        $this->view('inventori/index', [
            'pageTitle' => 'Inventori', 'active' => 'inventori',
            'rows' => $rows, 'total' => $total,
            'q' => $this->query('q'), 'kategori' => Kategori::withCount(),
            'katAktif' => (int) ($this->query('kategori') ?: 0),
            'ringkasan' => Inventori::ringkasan(),
            'menipis' => Inventori::menipis(),
            'stokMin' => (int) setting('stok_minimum', 2),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q'), 'kategori' => (int) ($this->query('kategori') ?: 0)]),
        ]);
    }

    public function sesuaikan(): void
    {
        $this->attempt(function () {
            Inventori::sesuaikan($this->int('buku_id'), $this->str('jenis'), $this->int('jumlah'), $this->str('keterangan'), (int) user()['id']);
            log_aktivitas('inventori_sesuaikan', $this->str('jenis') . ' x' . $this->int('jumlah') . ' buku #' . $this->int('buku_id'));
            $this->flash('success', 'Inventori diperbarui dan tercatat di riwayat.');
        }, $this->back('/inventori'));
    }

    public function riwayat(): void
    {
        $bukuId = (int) ($this->query('buku') ?: 0);
        [$rows, $total] = Inventori::riwayat($bukuId, page_param(), per_page());
        $this->view('inventori/riwayat', [
            'pageTitle' => 'Riwayat Inventori', 'active' => 'inventori',
            'rows' => $rows, 'total' => $total, 'bukuId' => $bukuId,
            'pager' => pager($total, page_param(), per_page(), ['buku' => $bukuId]),
        ]);
    }
}
```

- [ ] **Step 5: Append routes**

```php
$r->get('/inventori',            'InventoriController@index',     $staff);
$r->post('/inventori/sesuaikan', 'InventoriController@sesuaikan', $staff);
$r->get('/inventori/riwayat',    'InventoriController@riwayat',   $staff);
```

- [ ] **Step 6: Views (panel)**

- `inventori/index.php`: kartu ringkasan (total/tersedia/dipinjam/rusak/hilang/perawatan — reuse `.md-kpi`), panel "Stok menipis" (daftar buku stok <= stokMin, badge b-warn), form GET cari+kategori, tabel buku: kode, judul, total, tersedia, dipinjam, rusak, hilang, perawatan + tombol "Sesuaikan" yang membuka form (pola modal `buku/index.php`): hidden `buku_id`, `<select name="jenis">` 6 option (label: Rusak, Hilang, Perawatan, Perbaikan, Ditemukan, Penyesuaian (opname)), `<input type="number" name="jumlah" min="1" required>`, `<input name="keterangan" maxlength="200">`, catatan "Untuk Penyesuaian, isi jumlah = total eksemplar hasil opname." Link ke `/inventori/riwayat`. `<?= $pager ?>`.
- `inventori/riwayat.php`: filter `?buku={id}`, tabel log: tanggal, buku, jenis badge, jumlah, keterangan, petugas; `<?= $pager ?>`.

- [ ] **Step 7: Append CSS**

```css
/* F8 Inventori */
.md-menipis { border-left: 3px solid #f5b301; padding-left: .8rem; margin-bottom: 1rem; }
```

- [ ] **Step 8: php -l + test + smoke DB**

```bash
php -l app/Models/Inventori.php && php -l app/Controllers/InventoriController.php
php -l app/Views/inventori/index.php && php -l app/Views/inventori/riwayat.php
node tests/inventori_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Inventori.php'; App\Models\Inventori::sesuaikan(15, 'rusak', 1, 'uji QA', 1); App\Models\Inventori::sesuaikan(15, 'perbaikan', 1, 'uji QA', 1); var_export(App\Models\Inventori::ringkasan());"
```
Expected: PASS; smoke: rusak lalu perbaikan mengembalikan angka semula (rusak=0), ringkasan konsisten.

- [ ] **Step 9: Commit**

```bash
git add app/Models/Inventori.php app/Controllers/InventoriController.php app/Views/inventori app/Config/routes.php public/assets/css/modules.css tests/inventori_contract.test.mjs
git commit -m "feat: inventori lanjutan kondisi eksemplar + riwayat (F8)"
```

---

### Task 9: F5 — Notifikasi otomatis, preferensi, pengumuman, email

**Files:**
- Create: `app/Models/NotifikasiService.php`, `app/Models/Mailer.php`, `app/Models/Pengumuman.php`, `app/Controllers/NotifikasiBaruController.php`, `app/Controllers/PengumumanController.php`, `app/Views/notifikasi/index.php`, `app/Views/notifikasi/pengaturan.php`, `app/Views/pengumuman/index.php`, `public/assets/js/notifikasi-badge.js`, `tests/notifikasi_contract.test.mjs`
- Modify: `app/Config/routes.php` (append)

**Interfaces:**
- Consumes: `Notifikasi::buat/belumDibaca` (model lama), `Reservasi::sweep()` (Task 5), `Pengaturan::saveMany()` (model lama), enum notifikasi baru (Task 2).
- Produces: `NotifikasiService::sweep()` (dipanggil panel.php di Task 11), `Mailer::kirim()`, endpoint `/api/notifikasi/badge`.

- [ ] **Step 1: Tulis failing test `tests/notifikasi_contract.test.mjs`**

```js
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const svc = await read('app/Models/NotifikasiService.php');
const mailer = await read('app/Models/Mailer.php');
const ctrl = await read('app/Controllers/NotifikasiBaruController.php');
const view = await read('app/Views/notifikasi/index.php');
const pref = await read('app/Views/notifikasi/pengaturan.php');
const badge = await read('public/assets/js/notifikasi-badge.js');

assert.match(routes, /'\/notifikasi',\s*'NotifikasiBaruController@index',\s*\$auth/);
assert.match(routes, /'\/notifikasi\/hapus',\s*'NotifikasiBaruController@hapus',\s*\$auth/);
assert.match(routes, /'\/notifikasi\/pengaturan',\s*'NotifikasiBaruController@pengaturan',\s*\$auth/);
assert.match(routes, /'\/api\/notifikasi\/badge',\s*'NotifikasiBaruController@badge',\s*\$auth/);
assert.match(routes, /'\/pengumuman',\s*'PengumumanController@index',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/simpan',\s*'PengumumanController@simpan',\s*\$staff/);
assert.match(routes, /'\/pengumuman\/nonaktifkan',\s*'PengumumanController@nonaktifkan',\s*\$staff/);

assert.match(svc, /function sweep\(/);
assert.match(svc, /INSERT IGNORE INTO notifikasi_log/, 'anti-duplikat');
assert.match(svc, /DATE_ADD\(CURDATE\(\), INTERVAL 1 DAY\)/, 'pengingat H-1');
assert.match(svc, /pengingat_jatuh_tempo/);
assert.match(svc, /keterlambatan/);
assert.match(svc, /denda_diperbarui/);
assert.match(svc, /Reservasi::sweep\(\)/);
assert.match(svc, /pengumuman/);
assert.match(svc, /catch \(\\Throwable/, 'sweep tidak boleh merusak halaman');
assert.match(svc, /notifikasi_pref/);
assert.match(mailer, /stream_socket_client/);
assert.match(mailer, /STARTTLS/);
assert.match(mailer, /smtp_host/);
assert.match(mailer, /return false/, 'best-effort, tidak melempar');
assert.match(ctrl, /user\(\)\['id'\]/);
assert.doesNotMatch(ctrl, /\$_POST\['user_id'\]/);
assert.match(view, /belum=1/, 'filter belum dibaca');
assert.match(pref, /email_alamat/);
assert.match(pref, /smtp_host/);
assert.match(badge, /api\/notifikasi\/badge/);
assert.match(badge, /data-badge-notif/);

console.log('Notifikasi contract checks passed');
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/notifikasi_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/NotifikasiService.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use Throwable;

/** Otomasi notifikasi: dipanggil sekali per request dari panel.php. Anti-duplikat via notifikasi_log. */
class NotifikasiService extends Model
{
    public static function sweep(): void
    {
        try {
            self::pengingatJatuhTempo();
            self::keterlambatan();
            self::dendaBaru();
            Reservasi::sweep();
            self::pengumumanBaru();
        } catch (Throwable $e) {
            error_log('NotifikasiService::sweep gagal: ' . $e->getMessage());
        }
    }

    private static function sudah(string $kunci): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM notifikasi_log WHERE kunci=?', [$kunci]) > 0;
    }

    private static function catat(string $kunci): void
    {
        self::run('INSERT IGNORE INTO notifikasi_log (kunci) VALUES (?)', [$kunci]);
    }

    /** Buat notifikasi sesuai preferensi user (in-app dan/atau email). */
    private static function kirim(int $userId, string $jenis, string $judul, string $pesan, string $url): void
    {
        $pref = self::one('SELECT email_alamat, email, inapp FROM notifikasi_pref WHERE user_id=?', [$userId]);
        $inapp = $pref ? (int) $pref['inapp'] : 1;
        if ($inapp) {
            Notifikasi::buat($userId, $jenis, $judul, $pesan, $url);
        }
        if ($pref && (int) $pref['email'] && $pref['email_alamat']) {
            Mailer::kirim((string) $pref['email_alamat'], $judul, $pesan);
        }
    }

    private static function pengingatJatuhTempo(): void
    {
        $rows = self::all("SELECT p.id, p.tgl_jatuh_tempo, a.user_id, b.judul
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id
                           WHERE p.status='dipinjam' AND p.tgl_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 1 DAY)");
        foreach ($rows as $r) {
            $kunci = 'reminder-' . $r['id'] . '-' . $r['tgl_jatuh_tempo'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            self::kirim((int) $r['user_id'], 'pengingat_jatuh_tempo', 'Jatuh tempo besok',
                'Buku "' . $r['judul'] . '" jatuh tempo besok (' . tgl($r['tgl_jatuh_tempo']) . '). Segera kembalikan atau perpanjang.', '/riwayat');
        }
    }

    private static function keterlambatan(): void
    {
        $tarif = (int) setting('denda_per_hari', 1000);
        $rows = self::all("SELECT p.id, p.tgl_jatuh_tempo, a.user_id, b.judul
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id
                           WHERE p.status='dipinjam' AND p.tgl_jatuh_tempo < CURDATE()");
        foreach ($rows as $r) {
            $kunci = 'overdue-' . $r['id'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            $telat = hari_telat($r['tgl_jatuh_tempo']);
            self::kirim((int) $r['user_id'], 'keterlambatan', 'Peminjaman terlambat',
                'Buku "' . $r['judul'] . '" terlambat ' . $telat . ' hari. Denda berjalan ' . rupiah($telat * $tarif) . '.', '/riwayat');
        }
    }

    private static function dendaBaru(): void
    {
        $rows = self::all("SELECT p.id, p.kode_transaksi, p.denda, a.user_id
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id
                           WHERE p.status='dikembalikan' AND p.denda > 0 AND p.status_denda='belum_bayar'");
        foreach ($rows as $r) {
            $kunci = 'denda-' . $r['id'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            self::kirim((int) $r['user_id'], 'denda_diperbarui', 'Denda pengembalian',
                'Pengembalian ' . $r['kode_transaksi'] . ' dikenakan denda ' . rupiah((int) $r['denda']) . '. Silakan lunasi di perpustakaan.', '/riwayat');
        }
    }

    private static function pengumumanBaru(): void
    {
        $rows = self::all("SELECT id, judul, isi FROM pengumuman WHERE aktif=1");
        if (!$rows) { return; }
        $users = self::all("SELECT id FROM users WHERE status='aktif'");
        foreach ($rows as $p) {
            $pesan = mb_substr((string) $p['isi'], 0, 240);
            foreach ($users as $u) {
                $kunci = 'pengumuman-' . $p['id'] . '-' . $u['id'];
                if (self::sudah($kunci)) { continue; }
                self::catat($kunci);
                self::kirim((int) $u['id'], 'pengumuman', (string) $p['judul'], $pesan, '/notifikasi');
            }
        }
    }
}
```

- [ ] **Step 4: Tulis `app/Models/Mailer.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use Throwable;

/** SMTP socket murni PHP (tanpa PHPMailer). Aktif hanya bila smtp_host terisi. Best-effort. */
class Mailer extends Model
{
    public static function kirim(string $ke, string $subjek, string $isi): bool
    {
        $host = trim((string) setting('smtp_host', ''));
        if ($host === '' || !filter_var($ke, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $port = (int) setting('smtp_port', 587);
        $user = (string) setting('smtp_user', '');
        $pass = (string) setting('smtp_pass', '');
        $from = trim((string) setting('smtp_from', ''));
        if ($from === '') { $from = $user !== '' ? $user : 'noreply@localhost'; }

        $fp = null;
        try {
            $fp = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 10);
            if (!$fp) { return false; }
            stream_set_timeout($fp, 10);

            $baca = static function () use ($fp): string {
                $out = '';
                while (($line = fgets($fp, 515)) !== false) {
                    $out .= $line;
                    if (isset($line[3]) && $line[3] === ' ') { break; }
                }
                return $out;
            };
            $tulis = static function (string $cmd) use ($fp): void { fwrite($fp, $cmd . "\r\n"); };
            $harap = static function (string $kode, string $label) use ($baca): void {
                $r = $baca();
                if (!str_starts_with($r, $kode)) {
                    throw new \RuntimeException("SMTP $label: $r");
                }
            };
            $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost');

            $harap('220', 'sambutan');
            $tulis($ehlo); $harap('250', 'EHLO');
            if ($port !== 25) {
                $tulis('STARTTLS'); $harap('220', 'STARTTLS');
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('TLS gagal');
                }
                $tulis($ehlo); $harap('250', 'EHLO ulang');
            }
            if ($user !== '') {
                $tulis('AUTH LOGIN'); $harap('334', 'AUTH');
                $tulis(base64_encode($user)); $harap('334', 'user');
                $tulis(base64_encode($pass)); $harap('235', 'pass');
            }
            $tulis('MAIL FROM:<' . $from . '>'); $harap('250', 'MAIL');
            $tulis('RCPT TO:<' . $ke . '>'); $harap('250', 'RCPT');
            $tulis('DATA'); $harap('354', 'DATA');
            $headers = "From: <$from>\r\nTo: <$ke>\r\n"
                . "Subject: =?UTF-8?B?" . base64_encode($subjek) . "?=\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            fwrite($fp, $headers . chunk_split(base64_encode($isi), 76, "\r\n") . "\r\n.\r\n");
            $harap('250', 'kirim');
            $tulis('QUIT');
            fclose($fp);
            return true;
        } catch (Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            if (is_resource($fp)) { fclose($fp); }
            return false;
        }
    }
}
```

- [ ] **Step 5: Tulis `app/Models/Pengumuman.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Pengumuman admin yang dibroadcast lewat notifikasi. */
class Pengumuman extends Model
{
    public static function semua(): array
    {
        return self::all('SELECT p.*, u.nama AS pembuat FROM pengumuman p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC');
    }

    public static function buat(string $judul, string $isi, int $userId): void
    {
        $judul = trim($judul);
        $isi = trim($isi);
        if ($judul === '' || mb_strlen($judul) > 120) {
            throw new RuntimeException('Judul wajib diisi (maks 120 karakter).');
        }
        if ($isi === '' || mb_strlen($isi) > 2000) {
            throw new RuntimeException('Isi pengumuman wajib diisi (maks 2000 karakter).');
        }
        self::run('INSERT INTO pengumuman (judul, isi, user_id) VALUES (?,?,?)', [$judul, $isi, $userId]);
    }

    public static function nonaktifkan(int $id): void
    {
        $st = self::run('UPDATE pengumuman SET aktif=0 WHERE id=? AND aktif=1', [$id]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Pengumuman tidak ditemukan atau sudah nonaktif.');
        }
    }
}
```

- [ ] **Step 6: Tulis `app/Controllers/NotifikasiBaruController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notifikasi;
use App\Models\Pengaturan;

/** Halaman daftar notifikasi + preferensi (NotifikasiController lama tidak diubah). */
class NotifikasiBaruController extends Controller
{
    public function index(): void
    {
        NotifikasiService::sweep();
        $uid = (int) user()['id'];
        $belum = $this->query('belum') === '1';
        $page = page_param();
        $per = per_page();
        $w = $belum ? 'AND dibaca_at IS NULL' : '';
        $total = (int) \App\Core\Model::value('SELECT COUNT(*) FROM notifikasi WHERE user_id=? ' . $w, [$uid]);
        $rows = \App\Core\Model::all('SELECT * FROM notifikasi WHERE user_id=? ' . $w . ' ORDER BY id DESC LIMIT ' . (int) $per . ' OFFSET ' . (($page - 1) * $per), [$uid]);
        $this->view('notifikasi/index', [
            'pageTitle' => 'Notifikasi', 'active' => 'notifikasi',
            'rows' => $rows, 'total' => $total, 'belum' => $belum,
            'belumCount' => Notifikasi::belumDibaca($uid),
            'isStaf' => is_role('admin', 'superadmin'),
            'pager' => pager($total, $page, $per, $belum ? ['belum' => 1] : []),
        ]);
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            \App\Core\Model::run('DELETE FROM notifikasi WHERE id=? AND user_id=?', [$this->int('id'), (int) user()['id']]);
            $this->flash('success', 'Notifikasi dihapus.');
        }, $this->back('/notifikasi'));
    }

    public function pengaturan(): void
    {
        $uid = (int) user()['id'];
        $pref = \App\Core\Model::one('SELECT * FROM notifikasi_pref WHERE user_id=?', [$uid]) ?? [];
        $this->view('notifikasi/pengaturan', [
            'pageTitle' => 'Pengaturan Notifikasi', 'active' => 'notifikasi',
            'pref' => $pref, 'isSuper' => is_role('superadmin'),
            'smtp' => [
                'host' => setting('smtp_host', ''), 'port' => setting('smtp_port', '587'),
                'user' => setting('smtp_user', ''), 'pass' => setting('smtp_pass', ''),
                'from' => setting('smtp_from', ''),
            ],
        ]);
    }

    public function simpanPengaturan(): void
    {
        $this->attempt(function () {
            $uid = (int) user()['id'];
            $alamat = $this->str('email_alamat');
            if ($alamat !== '' && !filter_var($alamat, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Alamat email tidak valid.');
            }
            \App\Core\Model::run('INSERT INTO notifikasi_pref (user_id, email_alamat, email, inapp) VALUES (?,?,?,?)
                                  ON DUPLICATE KEY UPDATE email_alamat=VALUES(email_alamat), email=VALUES(email), inapp=VALUES(inapp)',
                [$uid, $alamat !== '' ? $alamat : null, isset($_POST['email']) ? 1 : 0, isset($_POST['inapp']) ? 1 : 0]);
            if (is_role('superadmin')) {
                Pengaturan::saveMany([
                    'smtp_host' => $this->str('smtp_host'),
                    'smtp_port' => (string) max(1, (int) ($this->str('smtp_port') ?: 587)),
                    'smtp_user' => $this->str('smtp_user'),
                    'smtp_pass' => $this->str('smtp_pass'),
                    'smtp_from' => $this->str('smtp_from'),
                ]);
            }
            $this->flash('success', 'Pengaturan notifikasi disimpan.');
        }, $this->back('/notifikasi/pengaturan'));
    }

    public function badge(): void
    {
        $this->json(['belum' => Notifikasi::belumDibaca((int) user()['id'])]);
    }
}
```

Catatan: `Model::value/all/one/run` berstatus `protected` — controller TIDAK boleh memanggilnya langsung. GANTI pemakaian di atas dengan method publik baru di `NotifikasiService`: tambahkan ke NotifikasiService:

```php
    public static function daftarUser(int $userId, bool $belum, int $page, int $per): array
    {
        $w = $belum ? 'AND dibaca_at IS NULL' : '';
        $total = (int) self::value('SELECT COUNT(*) FROM notifikasi WHERE user_id=? ' . $w, [$userId]);
        $rows = self::all('SELECT * FROM notifikasi WHERE user_id=? ' . $w . ' ORDER BY id DESC LIMIT ' . (int) $per . ' OFFSET ' . self::offset($page, $per), [$userId]);
        return [$rows, $total];
    }

    public static function hapusMilik(int $id, int $userId): void
    {
        self::run('DELETE FROM notifikasi WHERE id=? AND user_id=?', [$id, $userId]);
    }

    public static function pref(int $userId): array
    {
        return self::one('SELECT * FROM notifikasi_pref WHERE user_id=?', [$userId]) ?? [];
    }

    public static function simpanPref(int $userId, ?string $alamat, bool $email, bool $inapp): void
    {
        self::run('INSERT INTO notifikasi_pref (user_id, email_alamat, email, inapp) VALUES (?,?,?,?)
                   ON DUPLICATE KEY UPDATE email_alamat=VALUES(email_alamat), email=VALUES(email), inapp=VALUES(inapp)',
            [$userId, $alamat, $email ? 1 : 0, $inapp ? 1 : 0]);
    }
```

Controller final memakai `NotifikasiService::daftarUser/hapusMilik/pref/simpanPref` (bukan `\App\Core\Model::*`). Tulis controller langsung dengan versi final ini.

- [ ] **Step 7: Tulis `app/Controllers/PengumumanController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Pengumuman;

/** Kelola pengumuman (staf). Broadcast terjadi lewat NotifikasiService::sweep. */
class PengumumanController extends Controller
{
    public function index(): void
    {
        $this->view('pengumuman/index', [
            'pageTitle' => 'Pengumuman', 'active' => 'notifikasi',
            'rows' => Pengumuman::semua(),
        ]);
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            Pengumuman::buat($this->str('judul'), $this->str('isi'), (int) user()['id']);
            log_aktivitas('pengumuman_buat', $this->str('judul'));
            $this->flash('success', 'Pengumuman dibuat dan akan dikirim ke semua pengguna aktif.');
        }, $this->back('/pengumuman'));
    }

    public function nonaktifkan(): void
    {
        $this->attempt(function () {
            Pengumuman::nonaktifkan($this->int('id'));
            log_aktivitas('pengumuman_nonaktif', 'ID ' . $this->int('id'));
            $this->flash('success', 'Pengumuman dinonaktifkan.');
        }, $this->back('/pengumuman'));
    }
}
```

- [ ] **Step 8: Append routes**

```php
$r->get('/notifikasi',                 'NotifikasiBaruController@index',            $auth);
$r->post('/notifikasi/hapus',          'NotifikasiBaruController@hapus',            $auth);
$r->get('/notifikasi/pengaturan',      'NotifikasiBaruController@pengaturan',       $auth);
$r->post('/notifikasi/pengaturan/simpan','NotifikasiBaruController@simpanPengaturan',$auth);
$r->get('/api/notifikasi/badge',       'NotifikasiBaruController@badge',            $auth);
$r->get('/pengumuman',                 'PengumumanController@index',                $staff);
$r->post('/pengumuman/simpan',         'PengumumanController@simpan',               $staff);
$r->post('/pengumuman/nonaktifkan',    'PengumumanController@nonaktifkan',          $staff);
```

- [ ] **Step 9: Views (panel) + badge JS**

- `notifikasi/index.php`: judul "Notifikasi"; chip "Semua" / "Belum dibaca (<?= (int)$belumCount ?>)" (`?belum=1`); tombol "Tandai semua dibaca" (form POST `/notifikasi/semua-baca` yang sudah ada); untuk staf tombol "Buat pengumuman" → `/pengumuman`; daftar notifikasi: judul, pesan, waktu `tgl()`, badge belum dibaca, link `url`, tombol baca (form POST `/notifikasi/baca` dengan `id`) & hapus (form POST `/notifikasi/hapus` dengan `id`, confirm). `<?= $pager ?>`.
- `notifikasi/pengaturan.php`: form POST `/notifikasi/pengaturan/simpan`: `<input type="email" name="email_alamat">`, checkbox `name="email"` & `name="inapp"`; bila `$isSuper`: fieldset "Email (SMTP)" berisi `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass` (type password), `smtp_from`.
- `pengumuman/index.php`: form buat (judul, isi textarea) + daftar pengumuman (judul, isi, pembuat, tanggal, badge aktif/nonaktif, tombol nonaktifkan untuk yang aktif).
- `public/assets/js/notifikasi-badge.js`:

```js
/* Badge jumlah notifikasi belum dibaca di menu sidebar. */
(function () {
  var el = document.querySelector('[data-badge-notif]');
  if (!el) return;
  fetch(window.APP.base + '/api/notifikasi/badge', { headers: { Accept: 'application/json' } })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d.belum > 0) {
        var b = document.createElement('span');
        b.className = 'md-badge';
        b.textContent = d.belum > 99 ? '99+' : String(d.belum);
        el.appendChild(b);
      }
    })
    .catch(function () {});
})();
```

- [ ] **Step 10: php -l + test + smoke DB**

```bash
php -l app/Models/NotifikasiService.php && php -l app/Models/Mailer.php && php -l app/Models/Pengumuman.php
php -l app/Controllers/NotifikasiBaruController.php && php -l app/Controllers/PengumumanController.php
php -l app/Views/notifikasi/index.php && php -l app/Views/notifikasi/pengaturan.php && php -l app/Views/pengumuman/index.php
node tests/notifikasi_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Notifikasi.php'; require 'app/Models/Reservasi.php'; require 'app/Models/Mailer.php'; require 'app/Models/NotifikasiService.php'; App\Models\NotifikasiService::sweep(); App\Models\NotifikasiService::sweep(); echo 'sweep idempotent OK' . PHP_EOL;"
```
Expected: PASS; sweep dua kali tidak error (anti-duplikat diuji penuh di Task 12).

- [ ] **Step 11: Commit**

```bash
git add app/Models/NotifikasiService.php app/Models/Mailer.php app/Models/Pengumuman.php app/Controllers/NotifikasiBaruController.php app/Controllers/PengumumanController.php app/Views/notifikasi app/Views/pengumuman public/assets/js/notifikasi-badge.js app/Config/routes.php tests/notifikasi_contract.test.mjs
git commit -m "feat: notifikasi otomatis + preferensi + pengumuman + SMTP (F5)"
```

---

### Task 10: F6 — Backup & Restore database

**Files:**
- Create: `app/Models/Backup.php`, `app/Models/BackupService.php`, `app/Controllers/BackupController.php`, `app/Views/backup/index.php`, `tests/backup_contract.test.mjs`
- Modify: `app/Config/routes.php` (append)

**Interfaces:**
- Consumes: skema Task 2, `ROOT_PATH`, PDO via `Model::db()`.
- Produces: interface `Backup::*` & `BackupService::*`; file dump di `storage/backups/`.

- [ ] **Step 1: Tulis failing test `tests/backup_contract.test.mjs`**

```js
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '..');
const read = (f) => readFile(resolve(root, f), 'utf8');

const routes = await read('app/Config/routes.php');
const svc = await read('app/Models/BackupService.php');
const ctrl = await read('app/Controllers/BackupController.php');
const view = await read('app/Views/backup/index.php');

assert.match(routes, /'\/backup',\s*'BackupController@index',\s*\$super/);
assert.match(routes, /'\/backup\/buat',\s*'BackupController@buat',\s*\$super/);
assert.match(routes, /'\/backup\/download\/\{id\}',\s*'BackupController@download',\s*\$super/);
assert.match(routes, /'\/backup\/hapus',\s*'BackupController@hapus',\s*\$super/);
assert.match(routes, /'\/backup\/restore',\s*'BackupController@restore',\s*\$super/);

assert.match(svc, /-- PERPUSTAKAAN BACKUP v1/, 'tanda tangan dump');
assert.match(svc, /SHOW TABLES/);
assert.match(svc, /SHOW CREATE TABLE/);
assert.match(svc, /storage\/backups/, 'di luar docroot');
assert.match(svc, /DROP DATABASE/, 'blokir DROP DATABASE');
assert.match(svc, /TRUNCATE/);
assert.match(svc, /GRANT/);
assert.match(svc, /INTO OUTFILE/);
assert.match(svc, /LOAD_FILE/);
assert.match(svc, /CREATE USER/);
assert.match(svc, /DROP TABLE IF EXISTS/, 'hanya DROP TABLE IF EXISTS yang diizinkan');
assert.match(svc, /INSERT INTO/, 'whitelist INSERT');
assert.match(svc, /buat\(\$userId\)|self::buat\(/, 'backup otomatis sebelum restore');
assert.match(svc, /function validasi\(/);
assert.match(svc, /function restore\(/);
assert.match(ctrl, /readfile/);
assert.match(ctrl, /UPLOAD_ERR_OK/);
assert.match(view, /id="md-restore-konfirmasi"/, 'konfirmasi checkbox');
assert.match(view, /id="md-restore-kata"/, 'konfirmasi ketik RESTORE');
assert.match(view, /RESTORE/);

console.log('Backup contract checks passed');
```

- [ ] **Step 2: Jalankan — FAIL**

```bash
node tests/backup_contract.test.mjs
```

- [ ] **Step 3: Tulis `app/Models/Backup.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;

/** Akses tabel riwayat backup. */
class Backup extends Model
{
    public static function daftar(): array
    {
        return self::all('SELECT b.*, u.nama AS pembuat FROM backup b JOIN users u ON u.id=b.dibuat_oleh ORDER BY b.id DESC');
    }

    public static function get(int $id): ?array
    {
        return self::one('SELECT * FROM backup WHERE id=?', [$id]);
    }

    public static function tambah(array $d): void
    {
        self::run('INSERT INTO backup (nama_file, ukuran, dibuat_oleh, status, keterangan) VALUES (?,?,?,?,?)',
            [$d['nama_file'], $d['ukuran'], $d['dibuat_oleh'], $d['status'], $d['keterangan'] ?? null]);
    }

    public static function hapus(int $id): void
    {
        self::run('DELETE FROM backup WHERE id=?', [$id]);
    }
}
```

- [ ] **Step 4: Tulis `app/Models/BackupService.php`**

```php
<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;
use Throwable;

/** Dump & restore murni PHP. Restore HANYA menerima dump buatan sistem ini (bertanda tangan). */
class BackupService extends Model
{
    public const TANDA = '-- PERPUSTAKAAN BACKUP v1';

    public static function storageDir(): string
    {
        $dir = ROOT_PATH . '/storage/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
            file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    public static function buat(int $userId): array
    {
        $pdo = self::db();
        $tabel = array_map(static fn ($r) => (string) $r[0], $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM));
        $sql = self::TANDA . "\n-- Dibuat: " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tabel as $t) {
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = $pdo->query('SHOW CREATE TABLE ' . $q)->fetch(\PDO::FETCH_NUM);
            $sql .= "\nDROP TABLE IF EXISTS $q;\n" . $create[1] . ";\n";
            $st = $pdo->query('SELECT * FROM ' . $q);
            $batch = [];
            $flush = static function () use (&$batch, &$sql, $q): void {
                if ($batch) {
                    $sql .= "INSERT INTO $q VALUES\n" . implode(",\n", $batch) . ";\n";
                    $batch = [];
                }
            };
            while ($row = $st->fetch(\PDO::FETCH_NUM)) {
                $vals = array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 100) { $flush(); }
            }
            $flush();
        }
        $sql .= "\nSET FOREIGN_KEY_CHECKS=1;\n";

        $nama = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
        $path = self::storageDir() . '/' . $nama;
        if (file_put_contents($path, $sql) === false) {
            throw new RuntimeException('Gagal menulis berkas backup.');
        }
        $ukuran = (int) filesize($path);
        Backup::tambah(['nama_file' => $nama, 'ukuran' => $ukuran, 'dibuat_oleh' => $userId, 'status' => 'sukses', 'keterangan' => null]);
        return ['nama_file' => $nama, 'ukuran' => $ukuran];
    }

    /** Daftar pesan error; kosong = valid. */
    public static function validasi(string $isi): array
    {
        $err = [];
        if (!str_starts_with(ltrim($isi), self::TANDA)) {
            $err[] = 'Bukan berkas backup yang dibuat sistem ini.';
        }
        if (strlen($isi) > 20 * 1024 * 1024) {
            $err[] = 'Berkas melebihi 20 MB.';
        }
        $upper = strtoupper($isi);
        foreach (['DROP DATABASE', 'TRUNCATE', 'GRANT', 'INTO OUTFILE', 'LOAD_FILE', 'CREATE USER', 'CREATE DATABASE', 'ALTER USER', 'RENAME TABLE'] as $h) {
            if (str_contains($upper, $h)) {
                $err[] = 'Berisi pernyataan terlarang: ' . $h;
            }
        }
        return $err;
    }

    /** Pisahkan statement SQL dengan sadar-quote (string boleh berisi ';' dan newline). */
    private static function statements(string $isi): array
    {
        $out = [];
        $cur = '';
        $i = 0;
        $n = strlen($isi);
        while ($i < $n) {
            $c = $isi[$i];
            if ($c === '-' && substr($isi, $i, 2) === '--') {
                $i = strpos($isi, "\n", $i);
                if ($i === false) { break; }
                $i++;
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $q = $c;
                $cur .= $c;
                $i++;
                while ($i < $n) {
                    $cur .= $isi[$i];
                    if ($isi[$i] === '\\' && $i + 1 < $n) {
                        $cur .= $isi[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($isi[$i] === $q) { $i++; break; }
                    $i++;
                }
                continue;
            }
            if ($c === ';') {
                $s = trim($cur);
                if ($s !== '') { $out[] = $s; }
                $cur = '';
                $i++;
                continue;
            }
            $cur .= $c;
            $i++;
        }
        if (trim($cur) !== '') { $out[] = trim($cur); }
        return $out;
    }

    public static function restore(string $isi, int $userId): array
    {
        $err = self::validasi($isi);
        if ($err) {
            return ['ok' => false, 'pesan' => implode(' ', $err)];
        }
        // Wajib: backup pengaman sebelum menimpa.
        try {
            self::buat($userId);
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Gagal membuat backup pengaman: ' . $e->getMessage()];
        }

        $pdo = self::db();
        $n = 0;
        try {
            foreach (self::statements($isi) as $s) {
                $u = strtoupper(ltrim($s));
                $boleh = str_starts_with($u, 'SET ')
                    || str_starts_with($u, 'DROP TABLE IF EXISTS ')
                    || str_starts_with($u, 'CREATE TABLE')
                    || str_starts_with($u, 'INSERT INTO')
                    || str_starts_with($u, 'ALTER TABLE')
                    || str_starts_with($u, 'UPDATE ')
                    || str_starts_with($u, 'DELETE FROM');
                if (!$boleh) {
                    return ['ok' => false, 'pesan' => 'Pernyataan tidak diizinkan: ' . mb_substr($s, 0, 60)];
                }
                $pdo->exec($s);
                $n++;
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => "Gagal setelah $n pernyataan: " . $e->getMessage() . ' Gunakan backup pengaman untuk memulihkan.'];
        }
        return ['ok' => true, 'pesan' => "$n pernyataan berhasil dipulihkan."];
    }
}
```

- [ ] **Step 5: Tulis `app/Controllers/BackupController.php`**

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Backup;
use App\Models\BackupService;

/** Backup & restore database — superadmin saja. */
class BackupController extends Controller
{
    public function index(): void
    {
        $this->view('backup/index', [
            'pageTitle' => 'Backup & Restore', 'active' => 'backup',
            'rows' => Backup::daftar(),
        ]);
    }

    public function buat(): void
    {
        $this->attempt(function () {
            $r = BackupService::buat((int) user()['id']);
            log_aktivitas('backup_buat', $r['nama_file'] . ' (' . $r['ukuran'] . ' byte)');
            $this->flash('success', 'Backup dibuat: ' . $r['nama_file']);
        }, $this->back('/backup'));
    }

    public function download(int $id): void
    {
        $b = Backup::get($id);
        if (!$b || $b['status'] !== 'sukses' || !preg_match('/^backup-[0-9\-]+-[a-f0-9]{6}\.sql$/', (string) $b['nama_file'])) {
            $this->flash('error', 'Berkas backup tidak ditemukan.');
            $this->redirect('/backup');
        }
        $path = BackupService::storageDir() . '/' . $b['nama_file'];
        if (!is_file($path)) {
            $this->flash('error', 'Berkas backup hilang dari server.');
            $this->redirect('/backup');
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $b['nama_file'] . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            $b = Backup::get($this->int('id'));
            if ($b && preg_match('/^backup-[0-9\-]+-[a-f0-9]{6}\.sql$/', (string) $b['nama_file'])) {
                @unlink(BackupService::storageDir() . '/' . $b['nama_file']);
            }
            Backup::hapus($this->int('id'));
            log_aktivitas('backup_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'Backup dihapus.');
        }, $this->back('/backup'));
    }

    public function restore(): void
    {
        $this->attempt(function () {
            if (empty($_FILES['berkas']['tmp_name']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK) {
                throw new \RuntimeException('Unggah berkas .sql backup terlebih dahulu.');
            }
            if ($_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                throw new \RuntimeException('Berkas melebihi 20 MB.');
            }
            $isi = (string) file_get_contents($_FILES['berkas']['tmp_name']);
            $hasil = BackupService::restore($isi, (int) user()['id']);
            log_aktivitas('backup_restore', $hasil['ok'] ? 'sukses' : 'gagal: ' . $hasil['pesan']);
            if (!$hasil['ok']) {
                throw new \RuntimeException($hasil['pesan']);
            }
            $this->flash('success', 'Restore selesai. ' . $hasil['pesan']);
        }, $this->back('/backup'));
    }
}
```

- [ ] **Step 6: Append routes**

```php
$r->get('/backup',              'BackupController@index',    $super);
$r->post('/backup/buat',        'BackupController@buat',     $super);
$r->get('/backup/download/{id}','BackupController@download', $super);
$r->post('/backup/hapus',       'BackupController@hapus',    $super);
$r->post('/backup/restore',     'BackupController@restore',  $super);
```

- [ ] **Step 7: Tulis `app/Views/backup/index.php`** (panel)

Judul "Backup & Restore"; tombol "Buat Backup Sekarang" (form POST `/backup/buat`); tabel riwayat (nama file, ukuran, pembuat, tanggal, status badge, aksi unduh `/backup/download/{id}` & hapus dengan confirm); kartu restore: form `enctype="multipart/form-data"` POST `/backup/restore` dengan `<input type="file" name="berkas" accept=".sql" required>`, checkbox wajib `<input type="checkbox" id="md-restore-konfirmasi" required>`, input teks wajib `<input id="md-restore-kata" name="kata" required pattern="RESTORE" placeholder="Ketik RESTORE">` + JS kecil yang menolak submit bila kata !== 'RESTORE'; peringatan "Restore menimpa seluruh data. Backup pengaman dibuat otomatis sebelum restore."

- [ ] **Step 8: php -l + test + smoke DB**

```bash
php -l app/Models/Backup.php && php -l app/Models/BackupService.php && php -l app/Controllers/BackupController.php && php -l app/Views/backup/index.php
node tests/backup_contract.test.mjs
DB_NAME=perpustakaan_test php -r "require 'tests/bootstrap.php'; require 'app/Models/Backup.php'; require 'app/Models/BackupService.php'; \$r = App\Models\BackupService::buat(1); echo \$r['nama_file'] . PHP_EOL; \$isi = file_get_contents(App\Models\BackupService::storageDir() . '/' . \$r['nama_file']); var_export(App\Models\BackupService::validasi(\$isi)); var_export(App\Models\BackupService::validasi('DROP DATABASE x;')); \$h = App\Models\BackupService::restore(\$isi, 1); var_export(\$h['ok']);"
```
Expected: PASS; dump valid (error list kosong), `DROP DATABASE` ditolak, restore sukses di DB uji.

- [ ] **Step 9: Commit**

```bash
git add app/Models/Backup.php app/Models/BackupService.php app/Controllers/BackupController.php app/Views/backup app/Config/routes.php tests/backup_contract.test.mjs
git commit -m "feat: backup & restore database tervalidasi (F6)"
```

---

### Task 11: Integrasi navigasi (panel.php) + verifikasi rute

**Files:**
- Modify: `app/Views/layouts/panel.php`
- Create: `scripts/cron.php`
- Test: seluruh contract test (regresi)

**Interfaces:**
- Consumes: semua controller/route Task 3-10, `NotifikasiService::sweep()`, `notifikasi-badge.js`, `modules.css`.
- Produces: menu sidebar lengkap per role, badge notifikasi, sweep otomatis per request, cron opsional.

- [ ] **Step 1: Ubah `panel.php` — menu**

Di array `$menu`, tambahkan (posisi sesuai grup):

```php
    ['/ebook',       'ebook',       'E-Book',          '▤', ['anggota']],
    ['/rekomendasi', 'rekomendasi', 'Rekomendasi',     '✦', ['anggota']],
    ['/reservasi',   'reservasi',   'Reservasi Saya',  '⧖', ['anggota']],
    ['/notifikasi',  'notifikasi',  'Notifikasi',      '◔', ['superadmin', 'admin', 'anggota']],
```
(tempatkan setelah item `/scan`, sebelum grup 'Master Data')

Di grup 'Master Data' (setelah `/anggota`):
```php
    ['/inventori',   'inventori',   'Inventori',       '▦', ['superadmin', 'admin']],
    ['/ulasan/admin','ulasan',      'Ulasan & Rating', '★', ['superadmin', 'admin']],
    ['/ebook/admin', 'ebook',       'Kelola E-Book',   '▤', ['superadmin', 'admin']],
```

Di grup 'Sirkulasi' (setelah `/laporan`):
```php
    ['/analitik',       'analitik',  'Analitik',        '▥', ['superadmin', 'admin']],
    ['/reservasi/admin','reservasi', 'Reservasi Buku',  '⧖', ['superadmin', 'admin']],
```

Di grup 'Superadmin' (setelah `/log`):
```php
    ['/backup', 'backup', 'Backup & Restore', '⛁', ['superadmin']],
```

- [ ] **Step 2: Ubah `panel.php` — ikon SVG**

Tambahkan ke array `$icons` (pola stroke yang sama):
```php
    'ebook'       => $svg('<path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M9 7h6M9 11h6"/>'),
    'rekomendasi' => $svg('<path d="m12 3 2.7 5.6 6.3.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.3-.9z"/>'),
    'reservasi'   => $svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'),
    'notifikasi'  => $svg('<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>'),
    'inventori'   => $svg('<path d="M21 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-2"/><path d="M3 10h18M9 14h6"/>'),
    'ulasan'      => $svg('<path d="m12 3 2.7 5.6 6.3.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.3-.9z"/>'),
    'analitik'    => $svg('<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>'),
    'backup'      => $svg('<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'),
```

- [ ] **Step 3: Ubah `panel.php` — sweep, CSS, badge**

1. Tepat setelah `$role = $u['role'];` tambahkan:
```php
\App\Models\NotifikasiService::sweep();
```
2. Setelah `<link rel="stylesheet" href="<?= asset('css/glass.css') ?>">` tambahkan:
```php
<link rel="stylesheet" href="<?= asset('css/modules.css') ?>">
```
3. Di loop render menu, dukung atribut ekstra (elemen ke-6 opsional pada item menu). Ubah item notifikasi menjadi:
```php
['/notifikasi', 'notifikasi', 'Notifikasi', '◔', ['superadmin', 'admin', 'anggota'], 'data-badge-notif'],
```
dan di loop, setelah `$isActive = ...` tambahkan `$extraAttr = $m[5] ?? '';` lalu pada tag `<a class="nav-item...` sisipkan `<?= $extraAttr ?>` sebelum `href`.
4. Setelah `<script src="<?= asset('js/app.js') ?>"></script>` tambahkan:
```php
<script src="<?= asset('js/notifikasi-badge.js') ?>" defer></script>
```

- [ ] **Step 4: Buat `scripts/cron.php` (opsional, untuk scheduled task)**

```php
<?php
/** Jalankan via: php scripts/cron.php  (opsional; tanpa ini sistem tetap jalan lewat sweep per-request). */
define('APP_PATH', dirname(__DIR__) . '/app');
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', '');
require APP_PATH . '/Core/Config.php';
require APP_PATH . '/Core/Database.php';
require APP_PATH . '/Core/HttpException.php';
require APP_PATH . '/Core/Model.php';
require APP_PATH . '/Models/Pengaturan.php';
require APP_PATH . '/Models/LogAktivitas.php';
require APP_PATH . '/Core/helpers.php';
require APP_PATH . '/Models/Notifikasi.php';
require APP_PATH . '/Models/Reservasi.php';
require APP_PATH . '/Models/Mailer.php';
require APP_PATH . '/Models/NotifikasiService.php';
App\Models\NotifikasiService::sweep();
echo "Sweep selesai: " . date('Y-m-d H:i:s') . PHP_EOL;
```

- [ ] **Step 5: Verifikasi penuh — semua contract test + php -l**

```bash
for t in tests/*.test.mjs; do node "$t" || exit 1; done
php tests/MemberWorkflowContractTest.php
find app public scripts tests -name "*.php" -exec php -l {} \; | grep -v "No syntax errors" || echo "SINTAKS OK"
```
Expected: semua PASS (termasuk test lama — regresi).

- [ ] **Step 6: Commit**

```bash
git add app/Views/layouts/panel.php scripts/cron.php
git commit -m "feat: integrasi menu sidebar, badge notifikasi, sweep otomatis (F1-F8)"
```

---

### Task 12: Integration test, E2E browser, dokumentasi, regresi akhir

**Files:**
- Create: `tests/FiturBaruWorkflowTest.php`, `DOKUMENTASI-8-FITUR.md`
- Test: integration + E2E manual + regresi

**Interfaces:**
- Consumes: semua modul Task 2-11, database uji `perpustakaan_test`.
- Produces: bukti pengujian end-to-end + dokumentasi user.

- [ ] **Step 1: Tulis `tests/FiturBaruWorkflowTest.php`**

```php
<?php
/**
 * Integration test 8 fitur baru terhadap database uji.
 * Jalankan: DB_NAME=perpustakaan_test php tests/FiturBaruWorkflowTest.php
 * (impor database/database.sql ke perpustakaan_test terlebih dahulu)
 */
require __DIR__ . '/bootstrap.php';
require APP_PATH . '/Models/Notifikasi.php';
require APP_PATH . '/Models/Ulasan.php';
require APP_PATH . '/Models/Analitik.php';
require APP_PATH . '/Models/Reservasi.php';
require APP_PATH . '/Models/Ebook.php';
require APP_PATH . '/Models/Rekomendasi.php';
require APP_PATH . '/Models/Inventori.php';
require APP_PATH . '/Models/Mailer.php';
require APP_PATH . '/Models/Pengumuman.php';
require APP_PATH . '/Models/NotifikasiService.php';
require APP_PATH . '/Models/Backup.php';
require APP_PATH . '/Models/BackupService.php';

use App\Models\Analitik;
use App\Models\BackupService;
use App\Models\Ebook;
use App\Models\Inventori;
use App\Models\Notifikasi;
use App\Models\NotifikasiService;
use App\Models\Pengumuman;
use App\Models\Rekomendasi;
use App\Models\Reservasi;
use App\Models\Ulasan;

$gagal = 0;
function cek(string $nama, bool $ok): void
{
    global $gagal;
    if ($ok) { echo "PASS: $nama\n"; } else { $gagal++; fwrite(STDERR, "FAIL: $nama\n"); }
}

/* F1 Ulasan */
Ulasan::simpan(1, 2, 5, 'QA bagus');
$r = Ulasan::ringkas(2);
cek('ulasan tersimpan & rata-rata', $r['jumlah'] >= 1 && $r['rata'] >= 1);
Ulasan::simpan(1, 2, 4, 'QA edit');
cek('ulasan tidak duplikat (upsert)', Ulasan::ringkas(2)['jumlah'] === 1);
$milik = Ulasan::milik(2, 1);
Ulasan::moderasi((int) $milik['id'], 'disembunyikan');
cek('moderasi menyembunyikan dari rata-rata', Ulasan::ringkas(2)['jumlah'] === 0);
Ulasan::moderasi((int) $milik['id'], 'aktif');
Ulasan::hapus((int) $milik['id'], 1);
cek('hapus ulasan sendiri', Ulasan::milik(2, 1) === null);

/* F2 Analitik */
$kpi = Analitik::kpi('2026-01-01', '2026-12-31');
cek('KPI analitik numerik', is_numeric($kpi['buku']) && (int) $kpi['buku'] > 0);
$seri = Analitik::seri('2026-01-01', '2026-12-31', 'bulanan');
cek('seri analitik konsisten', count($seri['labels']) === count($seri['pinjam']) && count($seri['labels']) === count($seri['kembali']));
cek('distribusi kategori terisi', count(Analitik::kategori('2026-01-01', '2026-12-31')) > 0);

/* F3 Reservasi */
\App\Core\Model::run('UPDATE buku SET stok=0 WHERE id=16');
Reservasi::buat(1, 16);
cek('reservasi masuk antrean', Reservasi::aktif(1, 16));
$dup = false;
try { Reservasi::buat(1, 16); } catch (RuntimeException $e) { $dup = true; }
cek('reservasi ganda ditolak', $dup);
\App\Core\Model::run('UPDATE buku SET stok=1 WHERE id=16');
Reservasi::sweep();
$rows = Reservasi::daftarAnggota(1);
$tersedia = null;
foreach ($rows as $x) { if ((int) $x['buku_id'] === 16 && $x['status'] === 'tersedia') { $tersedia = $x; } }
cek('sweep menjadikan tersedia + expires', $tersedia !== null && $tersedia['expires_at'] !== null);
Reservasi::batal((int) $tersedia['id'], 1);
cek('batal reservasi', !Reservasi::aktif(1, 16));
\App\Core\Model::run('UPDATE buku SET stok=2 WHERE id=16');

/* F4 E-Book */
$dir = Ebook::storageDir();
$file = str_repeat('b', 32) . '.pdf';
file_put_contents($dir . '/' . $file, "%PDF-1.4\nuji QA\n%%EOF");
$eid = Ebook::create(['kode' => 'EB-QA', 'judul' => 'QA', 'penulis' => 'Tester', 'penerbit' => null, 'tahun' => 2026, 'kategori' => 1, 'deskripsi' => null, 'file' => $file, 'ukuran' => 20]);
Ebook::catatBaca($eid, 1);
cek('ebook + log baca', (int) Ebook::find($eid)['jumlah_baca'] === 1);
Ebook::delete($eid);
cek('hapus ebook membersihkan file', !is_file($dir . '/' . $file));

/* F5 Notifikasi: pengingat H-1 anti-duplikat */
\App\Core\Model::run("INSERT INTO peminjaman (kode_transaksi, anggota_id, buku_id, tgl_pinjam, tgl_jatuh_tempo, status) VALUES ('QA-NOTIF-1', 1, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dipinjam')");
NotifikasiService::sweep();
$awal = (int) \App\Core\Model::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengingat_jatuh_tempo'");
NotifikasiService::sweep();
$akhir = (int) \App\Core\Model::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengingat_jatuh_tempo'");
cek('pengingat H-1 dibuat & anti-duplikat', $awal >= 1 && $akhir === $awal);
Pengumuman::buat('QA Pengumuman', 'Isi uji', 1);
NotifikasiService::sweep();
cek('pengumuman dibroadcast', (int) \App\Core\Model::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengumuman'") >= 1);

/* F6 Backup */
$b = BackupService::buat(1);
$isi = file_get_contents(BackupService::storageDir() . '/' . $b['nama_file']);
cek('dump bertanda tangan & valid', BackupService::validasi($isi) === []);
cek('SQL berbahaya ditolak', BackupService::validasi('DROP DATABASE x;') !== []);
$restore = BackupService::restore($isi, 1);
cek('restore sukses di DB uji', $restore['ok'] === true);

/* F7 Rekomendasi */
$s = Rekomendasi::untuk(1);
cek('5 section rekomendasi', isset($s['untuk'], $s['populer'], $s['rating'], $s['mirip'], $s['terbaru']));
cek('rekomendasi punya alasan', !$s['populer'] || isset($s['populer'][0]['alasan']));

/* F8 Inventori */
Inventori::sesuaikan(15, 'rusak', 1, 'QA', 1);
$r1 = Inventori::ringkasan();
Inventori::sesuaikan(15, 'perbaikan', 1, 'QA', 1);
$r2 = Inventori::ringkasan();
cek('rusak lalu perbaikan kembali semula', (int) $r1['rusak'] === (int) $r2['rusak'] + 1 && (int) $r2['rusak'] === 0);
$neg = false;
try { Inventori::sesuaikan(15, 'rusak', 9999, 'QA', 1); } catch (RuntimeException $e) { $neg = true; }
cek('penyesuaian mustahil ditolak', $neg);

echo $gagal === 0 ? "\nSEMUA INTEGRATION TEST LULUS\n" : "\n$gagal TEST GAGAL\n";
exit($gagal === 0 ? 0 : 1);
```

Catatan: `\App\Core\Model::run/value` protected — untuk test ini, tambahkan di `tests/bootstrap.php` sebuah subclass kecil:
```php
class UjiDb extends \App\Core\Model
{
    public static function run(string $sql, array $p = []): \PDOStatement { return parent::run($sql, $p); }
    public static function value(string $sql, array $p = []) { return parent::value($sql, $p); }
}
```
dan ganti semua `\App\Core\Model::run/value` di test menjadi `UjiDb::run/value`. (Bootstrap dimodifikasi hanya untuk test, bukan kode aplikasi.)

- [ ] **Step 2: Reset DB uji & jalankan integration test**

```bash
"C:\xampp\mysql\bin\mysql.exe" -u root -e "DROP DATABASE IF EXISTS perpustakaan_test; CREATE DATABASE perpustakaan_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
"C:\xampp\mysql\bin\mysql.exe" -u root perpustakaan_test < database/database.sql
DB_NAME=perpustakaan_test php tests/FiturBaruWorkflowTest.php
```
Expected: `SEMUA INTEGRATION TEST LULUS`. Bila gagal, perbaiki kode modul (bukan test) sampai lulus.

- [ ] **Step 3: E2E browser (manual via browser-use)**

Jalankan server: `DB_NAME=perpustakaan_test php -S localhost:8000 -t public public/index.php` (background).
Checklist (login via `/login`):
1. **superadmin/superadmin123**: buka `/analitik` (chart tampil, ganti periode & rentang → data berubah), `/inventori` (sesuaikan rusak 1 → angka berubah & tercatat di riwayat), `/backup` (buat → unduh → restore dengan konfirmasi), `/notifikasi/pengaturan` (tab SMTP tampil), `/pengumuman` (buat pengumuman).
2. **admin/admin123**: `/ulasan/admin` (sembunyikan & tampilkan ulasan), `/reservasi/admin`, `/ebook/admin` (upload PDF uji → tampil di `/ebook`).
3. **siswa1/siswa123**: katalog → modal buku menampilkan bintang → buka `/buku/BK-002` → kirim ulasan 5 bintang → edit → hapus; `/rekomendasi` (5 section + alasan); `/reservasi` (buat reservasi buku stok 0); `/ebook` → baca PDF (viewer tampil); `/notifikasi` (pengumuman dari superadmin muncul, tandai baca, badge berkurang); logout.
4. Cek responsif (viewport 390px) untuk halaman baru: tidak ada overflow horizontal.
5. Regresi cepat: login/logout, wishlist tambah/hapus, scan QR `/scan/BK-001`, sirkulasi pinjam/kembali oleh admin, laporan cetak.

Bila ada yang gagal: perbaiki, ulangi. Catat hasil (lulus/gagal per butir).

- [ ] **Step 4: Tulis `DOKUMENTASI-8-FITUR.md`** (root proyek)

Wajib berisi: ringkasan 8 fitur + cara pakai per role; daftar route baru; instruksi migrasi (impor ulang `database/database.sql` — bagian MIGRASI AMAN, idempotent); cara menjalankan (`php -S` / XAMPP); konfigurasi SMTP & preferensi email; cara backup/restore + peringatan; cron opsional (`php scripts/cron.php`); cara menjalankan semua test; keterbatasan (lazy sweep, email best-effort, restore hanya dump sendiri, chart buatan, viewer PDF bawaan browser).

- [ ] **Step 5: Regresi akhir penuh**

```bash
for t in tests/*.test.mjs; do node "$t" || exit 1; done
php tests/MemberWorkflowContractTest.php
DB_NAME=perpustakaan_test php tests/FiturBaruWorkflowTest.php
find app public scripts tests -name "*.php" -exec php -l {} \; | grep -v "No syntax errors" || echo "SINTAKS OK"
```
Expected: semua lulus.

- [ ] **Step 6: Commit final + laporan**

```bash
git add tests/FiturBaruWorkflowTest.php tests/bootstrap.php DOKUMENTASI-8-FITUR.md
git commit -m "test: integration test 8 fitur + dokumentasi lengkap"
```

Laporkan ke user: daftar file baru, 4 file lama yang diubah, hasil test (jumlah lulus), cara migrasi & menjalankan, keterbatasan.

---

## Self-Review Plan (sudah dilakukan)

1. **Cakupan spec**: F1→Task 3, F2→Task 4, F3→Task 5, F4→Task 6, F5→Task 9, F6→Task 10, F7→Task 7, F8→Task 8; skema→Task 2; integrasi panel→Task 11; testing→Task 12. Semua bagian spec punya task.
2. **Placeholder**: tidak ada TBD/TODO; semua langkah berisi kode/perintah konkret. Skeleton view menyebut id/class wajib yang diassert contract test + pola view existing yang harus disalin.
3. **Konsistensi tipe**: signature di peta file dipakai persis di kode task (Ulasan::simpan, Reservasi::sweep, NotifikasiService::sweep, BackupService::buat/validasi/restore, dll). `Model::*` protected → akses lewat method publik modul (NotifikasiService::daftarUser dll, UjiDb di bootstrap test).
