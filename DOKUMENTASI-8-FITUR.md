# Dokumentasi 8 Fitur Baru — Perpustakaan MVC Plus

Delapan fitur tambahan dibangun sebagai **modul mandiri** di atas sistem MVC yang sudah ada.
**Nol dependensi eksternal**: tanpa Composer, tanpa Chart.js/PDF.js/PHPMailer, tanpa CDN/internet.
Semua chart digambar sendiri (SVG), pembaca PDF memakai viewer bawaan browser, dan email dikirim
lewat socket SMTP murni PHP.

Kode lama dipertahankan. Hanya **5 berkas lama** yang diubah (dengan izin eksplisit), sisanya
berkas baru. Rinciannya di bagian [Berkas](#berkas-baru--berkas-lama-yang-diubah).

> Bahasa antarmuka: Indonesia. Role: **anggota**, **admin/petugas**, **superadmin**.

---

## 1. Ringkasan fitur & cara pakai per role

### F1 — Rating & Ulasan Buku
Anggota memberi **1–5 bintang** + komentar pada buku. Satu anggota hanya boleh satu ulasan per
buku (mengulang = memperbarui ulasan sendiri). Staf bisa **memoderasi** (sembunyikan/tampilkan).

- **Anggota**: E-Catalog → klik kartu buku → modal detail → pilih bintang → tulis komentar → *Kirim*.
  Ulasan sendiri bisa diubah/dihapus dari modal yang sama. Halaman publik `/buku/{kode}` menampilkan
  rata-rata bintang dan daftar ulasan (urut terbaru / tertinggi).
- **Staf**: menu **Ulasan** (`/ulasan/admin`) → *Sembunyikan* / *Tampilkan*. Ulasan disembunyikan
  tidak muncul di publik dan tidak dihitung dalam rata-rata.
- **Aturan**: rating 1–5 wajib; duplikat dicegah oleh `UNIQUE(anggota_id, buku_id)`; hanya ulasan
  berstatus `aktif` yang dihitung.

### F2 — Dashboard Analitik (lanjutan)
Dashboard analitik **terpisah** — dashboard asli tidak diganti. KPI + chart interaktif dengan
filter **periode** (mingguan/bulanan/tahunan) dan **rentang tanggal**.

- **Staf**: menu **Analitik** (`/analitik`). Ubah filter → chart diperbarui tanpa reload (AJAX ke
  `/api/analitik`). Menampilkan: total buku, anggota aktif, tersedia, dipinjam, dikembalikan,
  terlambat; tren pinjam/kembali; distribusi kategori (donut); **top 5 buku** & **top 5 anggota**.
- Semua angka dihitung dari data transaksi asli pada rentang yang dipilih (bukan statistik statis).

### F3 — Reservasi Buku (antrean FCFS)
Saat stok habis, anggota bisa **mengantre**. Begitu stok kembali, reservasi terdepan otomatis
menjadi **tersedia** dan anggota diberi notifikasi + batas waktu ambil.

- **Anggota**: modal detail buku yang stoknya 0 → tombol **Reservasi** (`/reservasi/buat`).
  Pantau posisi antrean di menu **Reservasi** (`/reservasi`); bisa *Batalkan* selagi menunggu/tersedia.
- **Staf**: menu **Reservasi** (`/reservasi/admin`) → tandai **Diambil** saat anggota mengambil buku,
  atau **Kedaluwarsa** manual bila perlu.
- **Status**: `menunggu → tersedia → diambil`, atau `batal` / `kedaluwarsa`.
- **Aturan**: hanya untuk buku stok 0; anggota harus aktif & **tidak punya denda belum lunas**;
  satu reservasi aktif per buku per anggota; masa ambil = `reservasi_masa_aktif` hari (default 3).
  Otomasi berjalan lewat *sweep* (lihat [Cron](#8-cron-opsional)).

### F4 — E-Book Digital (PDF)
Unggah PDF, simpan **di luar docroot**, streaming terlindungi, baca di browser, lacak aktivitas baca.

- **Staf**: menu **E-Book** (`/ebook/admin`) → *Tambah* (kode, judul, penulis, kategori, berkas PDF).
  Validasi: MIME `application/pdf` (finfo) **dan** 5 byte pertama `%PDF-`, ukuran ≤ `ebook_maks_mb`
  (default 20 MB). Nama berkas diacak; disimpan di `storage/ebooks/`.
- **Semua login**: menu **E-Book** (`/ebook`) → *Detail* → *Baca* (`/ebook/baca/{id}`) menampilkan
  reader (iframe viewer PDF bawaan browser). Setiap buka stream tercatat: `jumlah_baca` bertambah
  dan satu baris `ebook_baca` (siapa, kapan).
- **Keamanan**: berkas tidak bisa diakses langsung dari web (`.htaccess` *Require all denied*);
  hanya lewat `/ebook/stream/{id}` yang menuntut login.

### F5 — Notifikasi Otomatis + Pengumuman + Email
Notifikasi in-app (dan email bila SMTP dikonfigurasi) untuk jatuh tempo, keterlambatan, denda,
reservasi, dan pengumuman. Ada baca/belum, badge penghitung, riwayat, dan preferensi per pengguna.

- **Semua login**: menu **Notifikasi** (`/notifikasi`) → tandai dibaca / semua dibaca / hapus;
  badge di navbar diperbarui via `/api/notifikasi/badge`. **Pengaturan** (`/notifikasi/pengaturan`):
  atur alamat email + nyalakan/matikan email & in-app.
- **Staf**: menu **Pengumuman** (`/pengumuman`) → buat/nonaktifkan. Pengumuman aktif dikirim ke
  semua pengguna aktif (sekali per pengguna).
- **Superadmin**: di halaman Pengaturan Notifikasi tersedia kolom **SMTP** (host, port, user, pass, from).
- **Jenis otomatis**: `pengingat_jatuh_tempo` (H-1), `keterlambatan`, `denda_diperbarui`,
  `reservasi_tersedia`, `reservasi_kedaluwarsa`, `pengumuman`.
- **Anti-duplikat**: tabel `notifikasi_log` dengan `kunci` UNIQUE — notifikasi yang sama tidak
  dikirim dua kali. **Tidak ada notifikasi palsu**: semua dipicu peristiwa/data nyata.

### F6 — Backup & Restore Database (superadmin)
Buat, unduh, lihat riwayat, hapus, dan pulihkan backup. Restore **hanya menerima dump buatan
sistem ini** dan selalu membuat backup pengaman dulu.

- **Superadmin**: menu **Backup** (`/backup`). *Buat Backup* → dump SQL murni PHP (struktur + data
  semua tabel) ke `storage/backups/`, tercatat di tabel `backup`. *Unduh*, *Hapus*, atau *Restore*
  (unggah berkas `.sql` → **konfirmasi** dulu).
- **Validasi restore**: harus diawali tanda `-- PERPUSTAKAAN BACKUP v1`, ≤ 20 MB, dan **bebas**
  pernyataan terlarang (`DROP DATABASE`, `TRUNCATE`, `GRANT`, `INTO OUTFILE`, `LOAD_FILE`,
  `CREATE USER`, `CREATE DATABASE`, `ALTER USER`, `RENAME TABLE`). Saat eksekusi hanya prefiks
  yang diizinkan (`SET`, `DROP TABLE IF EXISTS`, `CREATE TABLE`, `INSERT INTO`, `ALTER TABLE`,
  `UPDATE`, `DELETE FROM`) yang dijalankan, dipisah pemecah SQL sadar-quote.
- **Pengaman**: sebelum menimpa, sistem membuat backup baru otomatis; bila restore gagal di tengah,
  gunakan backup pengaman itu untuk memulihkan. Semua aksi dicatat ke `log_aktivitas`.
- ⚠️ **Peringatan**: restore **menimpa data saat ini**. Lakukan hanya bila yakin, dan unduh backup
  pengaman terlebih dahulu. Lihat [peringatan lengkap](#7-backup--restore--peringatan).

### F7 — Rekomendasi Buku Personal
Rekomendasi ringan dari **data asli** (riwayat pinjam, wishlist, ulasan, popularitas) — **tanpa API
AI eksternal**. Setiap kartu menyertakan **alasan** kenapa buku itu direkomendasikan.

- **Anggota**: menu **Rekomendasi** (`/rekomendasi`). Lima bagian:
  - **Untukmu** — dari kategori favorit (bobot pinjam 3 + wishlist 2 + ulasan ≥4 bintang 2, 180 hari).
  - **Populer** — paling banyak dipinjam 90 hari terakhir.
  - **Rating tertinggi** — rata-rata ≥ 4 bintang.
  - **Mirip** — se-kategori dengan buku terakhir dipinjam.
  - **Terbaru** — buku yang baru ditambahkan.
- Buku yang sudah pernah dipinjam / di-wishlist / diulas **dikecualikan** dari bagian personal.
- **Fallback anggota baru**: bila belum ada riwayat, *Untukmu* diisi dari *Populer* dan *Mirip*
  dari *Rating tertinggi* — halaman tetap berguna sejak hari pertama.

### F8 — Inventori Lanjutan (kondisi eksemplar)
Kelola eksemplar **rusak / hilang / perawatan**, penyesuaian stok dengan **riwayat**, dan pantau
stok menipis. Eksemplar rusak/hilang tidak bisa dipinjam.

- **Staf**: menu **Inventori** (`/inventori`). Ringkasan: total, tersedia, dipinjam, rusak, hilang,
  perawatan. *Sesuaikan* per buku dengan jenis: `rusak`, `hilang`, `perawatan`, `perbaikan`
  (rusak→tersedia), `ditemukan` (hilang→tersedia), `penyesuaian` (set `stok_total` baru hasil opname).
  Daftar **stok menipis** memakai ambang `stok_minimum` (default 2). Riwayat di `/inventori/riwayat`.
- **Invarian stok**: `stok_total = stok + dipinjam + stok_rusak + stok_hilang + stok_perawatan`.
  Hanya `stok` (tersedia) yang bisa dipinjam; rusak/hilang/perawatan terpisah sehingga tidak ikut
  dipinjam. Setiap penyesuaian atomik (transaksi + `FOR UPDATE`) dan tercatat di `inventori_log`.
- **Aturan**: `hilang` ditolak bila masih ada peminjaman aktif buku itu; `penyesuaian` tidak boleh
  membuat stok negatif atau kurang dari jumlah sedang dipinjam.

---

## 2. Daftar route baru

Semua POST otomatis diverifikasi token CSRF-nya oleh Router. Middleware: `auth` (semua login),
`role:anggota` (anggota), `role:superadmin,admin` (staf), `role:superadmin` (superadmin).

| Fitur | Method | URL | Akses |
|---|---|---|---|
| F1 | GET | `/buku/{kode}` (halaman ulasan publik) | publik |
| F1 | GET | `/api/ulasan/{bukuId}` | publik |
| F1 | POST | `/ulasan/simpan`, `/ulasan/hapus` | anggota |
| F1 | GET | `/ulasan/admin` | staf |
| F1 | POST | `/ulasan/moderasi` | staf |
| F2 | GET | `/analitik`, `/api/analitik` | staf |
| F3 | GET | `/reservasi` | anggota |
| F3 | POST | `/reservasi/buat`, `/reservasi/batal` | anggota |
| F3 | GET | `/reservasi/admin` | staf |
| F3 | POST | `/reservasi/diambil`, `/reservasi/kedaluwarsa` | staf |
| F4 | GET | `/ebook`, `/ebook/detail/{id}`, `/ebook/baca/{id}`, `/ebook/stream/{id}` | semua login |
| F4 | GET | `/ebook/admin` | staf |
| F4 | POST | `/ebook/simpan`, `/ebook/hapus` | staf |
| F5 | GET | `/notifikasi`, `/notifikasi/pengaturan`, `/api/notifikasi/badge` | semua login |
| F5 | POST | `/notifikasi/hapus`, `/notifikasi/pengaturan/simpan` | semua login |
| F5 | GET | `/pengumuman` | staf |
| F5 | POST | `/pengumuman/simpan`, `/pengumuman/nonaktifkan` | staf |
| F6 | GET | `/backup`, `/backup/download/{id}` | superadmin |
| F6 | POST | `/backup/buat`, `/backup/hapus`, `/backup/restore` | superadmin |
| F7 | GET | `/rekomendasi` | anggota |
| F8 | GET | `/inventori`, `/inventori/riwayat` | staf |
| F8 | POST | `/inventori/sesuaikan` | staf |

> Route lama (`/notifikasi/baca`, `/notifikasi/semua-baca`, dashboard, sirkulasi, dll.) **tidak
> diubah**. `NotifikasiController` lama tetap ada; fitur baru memakai `NotifikasiBaruController`.

---

## 3. Migrasi database (idempotent)

Skema 8 fitur ada di `database/database.sql` pada bagian **`MIGRASI AMAN: 8 FITUR BARU`**.
Bagian ini hanya **menambah** tabel/kolom/nilai enum — tidak menghapus tabel maupun data lama.

**Tabel baru**: `ulasan`, `reservasi`, `ebook`, `ebook_baca`, `pengumuman`, `notifikasi_pref`,
`notifikasi_log`, `backup`, `inventori_log`.
**Kolom baru di `buku`**: `stok_rusak`, `stok_hilang`, `stok_perawatan` (`ADD COLUMN IF NOT EXISTS`).
**Enum `notifikasi.jenis`** diperluas untuk jenis reservasi & pengumuman.
**Nilai `pengaturan` baru** (`INSERT IGNORE`): `stok_minimum=2`, `reservasi_masa_aktif=3`,
`smtp_host=''`, `smtp_port=587`, `smtp_user=''`, `smtp_pass=''`, `smtp_from=''`, `ebook_maks_mb=20`.

### Database baru
Impor `database/database.sql` lewat phpMyAdmin (otomatis membuat DB `perpustakaan_sekolah`), atau:

```bash
mysql -u root < database/database.sql
```

### Database yang sudah dipakai
Impor ulang berkas yang sama dengan MySQL 8 / MariaDB modern. Karena memakai
`CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, dan `INSERT IGNORE`, impor ulang **aman**
dan tidak menduplikasi data. Bila hanya ingin bagian 8 fitur, jalankan blok `MIGRASI AMAN: 8 FITUR
BARU` saja.

> **Catatan uji**: untuk pengujian dipakai DB terpisah `perpustakaan_test`. Jangan impor ke
> `perpustakaan_sekolah` (produksi) saat menguji. Impor ke DB uji dengan membuang baris
> `CREATE DATABASE`/`USE` (baris 6–8) agar produksi tidak tersentuh:
> ```bash
> sed '6,8d' database/database.sql | mysql -u root perpustakaan_test
> ```

---

## 4. Cara menjalankan

Sesuaikan kredensial di `app/Config/database.php` bila perlu (default: `root`, tanpa password).

**Tanpa Apache (PHP built-in server):**
```bash
php -S localhost:8000 -t public public/index.php
# buka http://localhost:8000/
```

**XAMPP/Laragon:** taruh folder ini di `htdocs`/`www`, aktifkan `mod_rewrite`, lalu buka
`http://localhost/<nama-folder>/`. `.htaccess` root mengarahkan ke `public/`.

**Akun demo** (ganti sebelum dipakai sungguhan): superadmin `superadmin/superadmin123`,
admin `admin/admin123`, anggota `siswa1…siswa6/siswa123`.

**Syarat server**: PHP ≥ 8.1 dengan ekstensi `pdo_mysql` dan `fileinfo` aktif;
`upload_max_filesize`/`post_max_size` ≥ batas e-book (default 20 MB) bila ingin unggah PDF besar;
folder `storage/backups/` dan `storage/ebooks/` dapat ditulis web server.

---

## 5. Konfigurasi SMTP & preferensi email

Email bersifat **opsional dan best-effort**. In-app selalu bekerja tanpa SMTP.

1. **Superadmin** buka **Notifikasi → Pengaturan** (`/notifikasi/pengaturan`). Isi kolom SMTP:
   - `smtp_host` — mis. `smtp.gmail.com` (kosong = email nonaktif).
   - `smtp_port` — default `587` (STARTTLS). Port `25` dipakai tanpa STARTTLS.
   - `smtp_user`, `smtp_pass` — kredensial (untuk Gmail pakai *App Password*).
   - `smtp_from` — alamat pengirim (kosong = pakai `smtp_user`, atau `noreply@localhost`).
2. **Tiap pengguna** mengatur di halaman yang sama: `email_alamat` tujuan, centang **email**
   dan/atau **in-app**. Email hanya dikirim bila `email_alamat` valid, preferensi email aktif,
   **dan** `smtp_host` terisi.

**Cara kerja** (`app/Models/Mailer.php`): socket TCP murni PHP, `EHLO` → `STARTTLS` (bila port ≠ 25)
→ `AUTH LOGIN` → `MAIL FROM`/`RCPT TO`/`DATA`. Subjek & isi dienkode UTF-8 base64. Kegagalan
dicatat ke `error_log` dan **tidak** menggagalkan notifikasi in-app maupun alur utama.

> SMTP mentah ini cocok untuk relay sederhana. Untuk provider yang mewajibkan OAuth2 (mis. Gmail
> tanpa App Password), gunakan relay/App Password atau tambahkan layanan mail terpisah — di luar
> cakupan modul nol-dependensi ini.

---

## 6. Penyimpanan berkas (di luar docroot)

```
storage/
  backups/   dump SQL backup  (+ .htaccess "Require all denied", .gitkeep)
  ebooks/    berkas PDF e-book (+ .htaccess "Require all denied", .gitkeep)
```

Keduanya **di luar `public/`** sehingga tidak bisa diakses langsung lewat URL. E-book hanya keluar
melalui `/ebook/stream/{id}` (wajib login); backup hanya melalui `/backup/download/{id}` (superadmin).
Nama berkas diacak. `.htaccess` menolak akses bila folder tak sengaja terpapar web server.

---

## 7. Backup & restore — peringatan

- **Restore menimpa data saat ini.** Sistem selalu membuat **backup pengaman** sebelum menimpa,
  tetapi tetap **unduh backup terbaru** sebelum restore sebagai jaring pengaman tambahan.
- **Hanya dump buatan sistem ini** yang diterima (bertanda `-- PERPUSTAKAAN BACKUP v1`). Berkas SQL
  sembarang ditolak. Ini mencegah eksekusi SQL berbahaya dari berkas unggahan.
- **Konfirmasi wajib** di UI sebelum restore dijalankan.
- Bila restore gagal di tengah (mis. berkas rusak), pesan error menyebut jumlah pernyataan yang
  sudah jalan; **gunakan backup pengaman** untuk memulihkan ke keadaan sebelum restore.
- Backup & restore hanya untuk **superadmin**. Semua aksi tercatat di `log_aktivitas`.
- ⚠️ Jangan jalankan restore pada DB produksi tanpa backup pengaman yang sudah diunduh & diverifikasi.

---

## 8. Cron (opsional)

Otomasi (pengingat jatuh tempo, keterlambatan, denda, sweep reservasi, pengumuman) berjalan
**sekali per request** dari `app/Views/layouts/panel.php` (*lazy sweep*) — jadi **tanpa cron pun
sistem tetap jalan** selama ada pengguna yang membuka panel.

Untuk memicu otomasi terjadwal (mis. saat tidak ada yang login), jalankan:

```bash
php scripts/cron.php
```

Contoh cron (Linux, tiap jam): `0 * * * * /usr/bin/php /path/ke/scripts/cron.php`
Contoh Windows Task Scheduler: aksi `C:\xampp\php\php.exe` argumen `C:\path\ke\scripts\cron.php`.

`scripts/cron.php` memuat bootstrap manual (tanpa autoloader web) lalu memanggil
`NotifikasiService::sweep()`. Anti-duplikat (`notifikasi_log`) membuatnya aman dipanggil berulang.

---

## 9. Cara menjalankan semua test

Pengujian memakai DB uji terpisah `perpustakaan_test` (produksi tidak disentuh).

**a) Tes kontrak Node (13 suite, tanpa framework):**
```bash
node tests/ulasan_contract.test.mjs
node tests/analitik_contract.test.mjs
node tests/reservasi_contract.test.mjs
node tests/ebook_contract.test.mjs
node tests/notifikasi_contract.test.mjs
node tests/backup_contract.test.mjs
node tests/rekomendasi_contract.test.mjs
node tests/inventori_contract.test.mjs
node tests/migrasi_8fitur_contract.test.mjs
node tests/wishlist_qr_contract.test.mjs
node tests/cover_contract.test.mjs
node tests/glass_contract.test.mjs
node tests/ui_contract.test.mjs
```
Jalankan semua sekaligus (Git Bash): `for f in tests/*_contract.test.mjs; do node "$f" || exit 1; done`

**b) Tes alur PHP (baseline lama + integrasi 8 fitur):**
```bash
DB_NAME=perpustakaan_test php tests/MemberWorkflowContractTest.php
DB_NAME=perpustakaan_test php tests/FiturBaruWorkflowTest.php   # 22 pemeriksaan F1–F8
```
`FiturBaruWorkflowTest.php` memakai `UjiDb` (di `tests/bootstrap.php`) untuk query langsung, dan
**membersihkan sendiri** di akhir: rollback transaksi terbuka, hapus dump `storage/backups/backup-*.sql`,
hapus baris uji (notifikasi, reservasi, pengumuman, inventori_log, peminjaman `QA-NOTIF-1`) dan
kembalikan stok buku uji ke nilai seed. Jadi test **idempotent** — bisa dijalankan berulang kali
dan DB uji selalu kembali ke keadaan seed bersih.

**c) Lint seluruh PHP:**
```bash
# Git Bash
find app public tests scripts -name '*.php' -print0 | xargs -0 -n1 php -l
```
```powershell
# PowerShell
Get-ChildItem app,public,tests,scripts -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

**d) Uji E2E browser (manual):** jalankan `php -S localhost:8000 -t public public/index.php`,
login per role, dan telusuri tiap fitur. Chart analitik diperbarui lewat submit form (AJAX);
reader e-book memakai viewer PDF bawaan browser.

---

## 10. Keterbatasan (disengaja, sesuai pendekatan nol-dependensi)

- **Lazy sweep**: otomasi notifikasi/reservasi dipicu per-request (atau cron opsional). Tanpa cron
  dan tanpa pengunjung, notifikasi tertunda sampai ada request berikutnya — bukan real-time detik.
- **Email best-effort**: SMTP socket murni PHP tanpa OAuth2/attachment; kegagalan email tidak
  menggagalkan in-app. Andalkan in-app sebagai kanal utama.
- **Restore hanya dump sendiri**: berkas SQL eksternal ditolak demi keamanan; ini bukan alat
  impor/migrasi SQL umum.
- **Chart buatan sendiri (SVG)**: ringan & tanpa library, tetapi tidak selengkap Chart.js
  (tanpa animasi/zoom/ekspor gambar bawaan).
- **Viewer PDF bawaan browser**: reader e-book mengandalkan iframe PDF native browser. Tampilan
  antar-browser bisa berbeda; beberapa browser mobile mengunduh alih-alih menampilkan inline.
  Tanpa PDF.js, tidak ada anotasi/highlight teks kustom.
- **Rekomendasi heuristik**: berbasis bobot & SQL ringan, bukan machine learning; kualitas
  rekomendasi meningkat seiring bertambahnya riwayat anggota.
- **E-Catalog pada layar sangat sempit**: strip filter kategori (`.chips`) memakai
  *horizontal-scroll* pada lebar mobile — ini **perilaku lama yang dipertahankan** (markup & CSS
  identik dengan versi asli), bukan regresi dari fitur baru. Semua halaman modul baru bebas overflow.

---

## Berkas baru & berkas lama yang diubah

### Berkas lama yang diubah (5, dengan izin eksplisit)
| Berkas | Perubahan (aditif) |
|---|---|
| `app/Config/routes.php` | menambah blok route 8 fitur (route lama utuh) |
| `app/Views/layouts/panel.php` | menambah item menu sidebar, badge notifikasi, panggil sweep |
| `database/database.sql` | menambah bagian `MIGRASI AMAN: 8 FITUR BARU` + nilai pengaturan |
| `app/Views/catalog/index.php` | menambah tautan `modules.css`, tombol wishlist/reservasi & rating di modal |
| `public/assets/js/catalog.js` | menambah wiring bintang/rating & form reservasi di modal |

### Berkas baru (utama)
- **Controllers**: `UlasanController`, `AnalitikController`, `ReservasiController`, `EbookController`,
  `NotifikasiBaruController`, `PengumumanController`, `BackupController`, `RekomendasiController`,
  `InventoriController`.
- **Models**: `Ulasan`, `Analitik`, `Reservasi`, `Ebook`, `Notifikasi`, `NotifikasiService`, `Mailer`,
  `Pengumuman`, `Backup`, `BackupService`, `Rekomendasi`, `Inventori`.
- **Views**: folder `ulasan/`, `analitik/`, `reservasi/`, `ebook/`, `notifikasi/`, `pengumuman/`,
  `backup/`, `rekomendasi/`, `inventori/`.
- **Aset**: `public/assets/css/modules.css`, `public/assets/js/analytics.js` (+ JS modul lain).
- **Skrip & uji**: `scripts/cron.php`, `tests/bootstrap.php` (diperluas `UjiDb`),
  `tests/FiturBaruWorkflowTest.php`, 13 `tests/*_contract.test.mjs`.
- **Penyimpanan**: `storage/backups/`, `storage/ebooks/` (masing-masing `.htaccess` + `.gitkeep`).

> Prinsip: tidak ada berkas lama yang dihapus, tidak ada controller/model/view lama yang ditulis
> ulang, tidak ada refaktor arsitektur MVC, tidak ada perubahan data lama, dan semua route lama
> tetap berfungsi. Tampilan (palet warna, tipografi, sidebar, navbar, gaya tombol/kartu, spasi,
> responsif) dipertahankan; gaya modul baru mengikuti bahasa desain yang sudah ada.