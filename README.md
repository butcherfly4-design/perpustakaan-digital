# Sistem Manajemen Perpustakaan & E-Catalog — versi MVC

PHP Native (tanpa framework) dengan arsitektur **MVC + Front Controller + Router**, MariaDB, dan JavaScript (AJAX).
Fitur sama dengan versi sebelumnya; yang berubah adalah struktur kodenya.

## Syarat server
- **PHP ≥ 8.0** dengan ekstensi **`pdo_mysql`**, **`fileinfo`**, dan **`mbstring`** aktif (default XAMPP/Laragon).
- **MariaDB ≥ 10.0** — berkas `database/database.sql` memakai `ALTER TABLE ... ADD COLUMN/INDEX IF NOT EXISTS`
  yang **hanya didukung MariaDB**. **MySQL 8 tidak mendukung** sintaks itu; lihat [Kompatibilitas database](#kompatibilitas-database).
- `upload_max_filesize`/`post_max_size` ≥ 2M untuk cover, dan ≥ batas e-book (default 20 MB) bila ingin unggah PDF besar.
- Folder `public/uploads/covers/`, `storage/backups/`, dan `storage/ebooks/` dapat ditulis oleh web server.

## Cara menjalankan
1. Import `database/database.sql` lewat phpMyAdmin (otomatis membuat DB `perpustakaan_sekolah`).
2. Sesuaikan kredensial di `app/Config/database.php` bila perlu (default: root, tanpa password).
3. Jalankan salah satu:
   - **XAMPP/Laragon**: taruh folder ini di `htdocs`/`www` lalu buka `http://localhost/perpustakaan-mvc/`
     (butuh `mod_rewrite` aktif; `.htaccess` di root otomatis mengarahkan ke `public/`).
   - **Tanpa Apache**: `php -S localhost:8000 -t public public/index.php` lalu buka `http://localhost:8000/`.

## Akun demo
| Role | Username | Password |
|---|---|---|
| Superadmin | superadmin | superadmin123 |
| Admin / Petugas | admin | admin123 |
| Anggota | siswa1 … siswa6 | siswa123 |

## Struktur folder
```
public/                  satu-satunya folder yang diakses browser
  index.php              FRONT CONTROLLER (semua request masuk ke sini)
  .htaccess              rewrite ke index.php
  assets/css, assets/js  style.css, modules.css, glass.css, app.js, catalog.js, dll.
  assets/fonts/          font woff2 lokal (offline, tanpa Google Fonts)
  uploads/covers/        cover buku unggahan (di luar app/, dilindungi .htaccess)
app/
  Config/                app.php, database.php, routes.php  (daftar route)
  Core/                  App, Router, Controller, Model, View, Database, Auth, Session, Csrf, helpers
  Controllers/           menerima request -> validasi -> panggil Model -> pilih View
  Models/                semua query SQL & aturan bisnis (transaksi, denda, stok)
  Views/                 template HTML (layouts/ + satu folder per modul)
storage/                 di luar docroot: backups/ (dump SQL) & ebooks/ (PDF), masing-masing .htaccess
scripts/cron.php         pemicu otomasi notifikasi/reservasi terjadwal (opsional)
database/database.sql    skema 20 tabel + data sampel
```

## Alur request
```
Browser -> public/index.php -> Router (cocokkan method+path, cek CSRF & middleware role)
        -> Controller@aksi -> Model (PDO prepared statement) -> View (di dalam layout) -> HTML/JSON
```

## Peta dari kode lama ke MVC
| Kode lama | Sekarang |
|---|---|
| `config/database.php`, `config/app.php` | `app/Config/` + `app/Core/Database.php` |
| `includes/auth.php` (`require_role`) | `app/Core/Auth.php` + middleware di `Router` |
| `includes/helpers.php` | `app/Core/helpers.php` (+ `Csrf`, `Session`) |
| `includes/header.php`, `footer.php` | `app/Views/layouts/panel.php` |
| `actions/*.php` (proses POST) | `app/Controllers/*Controller.php` |
| query SQL di actions & views | `app/Models/*.php` |
| `views/*.php`, `login.php`, `index.php` | `app/Views/<modul>/*.php` |
| `assets/` | `public/assets/` |

## Daftar route (`app/Config/routes.php`)
| Method | URL | Akses |
|---|---|---|
| GET | `/` , `/katalog`, `/api/katalog`, `/buku/{kode}` (ulasan publik) | publik |
| GET/POST | `/login`, `/register`, POST `/logout` | tamu / login |
| GET/POST | `/lupa-password`, `/reset-password/{token}`, POST `/reset-password` | tamu (reset via token) |
| GET | `/dashboard`, `/riwayat`, `/profil`, `/kartu`, POST `/profil/password` | semua yang login |
| GET/POST | `/buku`, `/kategori`, `/anggota` (+ `/simpan`, `/hapus`), `/kartu/{id}` | admin, superadmin |
| POST/GET | `/anggota/import` (impor CSV), `/anggota/template` (contoh CSV) | admin, superadmin |
| GET/POST | `/sirkulasi` (+ `/pinjam`, `/kembali`, `/perpanjang`, `/bayar`, `/setujui`, `/tolak`), `/api/cari` | admin, superadmin |
| GET | `/laporan`, `/laporan/csv` (ekspor CSV) | admin, superadmin |
| GET/POST | `/pengumuman` (+ `/simpan`, `/nonaktifkan`) | admin, superadmin |
| GET/POST | `/users`, `/pengaturan`, `/log` | superadmin |
| GET/POST | `/wishlist` (+ `/tambah`, `/hapus`), `/scan` | anggota |
| GET | `/scan/{kode}` (tujuan isi QR) | semua yang login (anggota: halaman buku, staf: ke Data Buku) |
| GET | `/buku/qr` (cetak label QR) | admin, superadmin |

Route **8 fitur baru** (`/analitik`, `/reservasi`, `/ebook`, `/rekomendasi`, `/inventori`, `/notifikasi`,
`/ulasan/*`, `/backup`) didaftar di blok yang sama; tabel lengkapnya ada di
[`DOKUMENTASI-8-FITUR.md`](DOKUMENTASI-8-FITUR.md#2-daftar-route-baru).

## Keamanan
`password_hash()/password_verify()`, token CSRF otomatis untuk **semua** POST, PDO prepared statement, escaping `e()` di view,
middleware role di router, anti open-redirect pada parameter `back`, `app/` dan `database/` tidak terjangkau dari web.

- **Pembatasan login berbasis DB** (tabel `login_attempt`): **5x gagal → kunci 15 menit**, dihitung **per IP dan per username**
  (jadi menebak dari banyak IP atau menyerang banyak akun dari satu IP sama-sama dibatasi). Registrasi mandiri dibatasi **5/jam/IP**.
- **Lupa password**: token **sekali pakai**, kedaluwarsa **1 jam**; hanya **hash** token yang disimpan (tabel `password_reset`).
  Bila SMTP nonaktif, UI menampilkan pesan jelas untuk reset lewat petugas (tidak ada email palsu).
- **Header keamanan** dikirim di setiap respons (`app/Core/App.php`): `X-Frame-Options: SAMEORIGIN`,
  `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, dan **Content-Security-Policy** yang tidak merusak
  aset/inline yang sudah ada (streaming e-book & unduhan backup dikecualikan agar tetap berfungsi).
- **Ekspor/impor CSV** netral terhadap *formula injection* (sel diawali `= + - @` diberi prefiks kutip) dan memakai BOM UTF-8.

> Hapus kotak "Akun demo" di `app/Views/auth/login.php` dan ganti password default sebelum dipakai sungguhan.
> Set `APP_DEBUG=1` (environment variable) hanya saat pengembangan untuk menampilkan detail error.

## Peminjaman mandiri anggota

Anggota dapat mengajukan buku dari detail E-Catalog, memantau status di Dashboard/Pinjaman Saya, dan mengajukan pengembalian. Petugas menyetujui atau menolak pengajuan dari Dashboard, kemudian mengonfirmasi buku yang dikembalikan melalui Sirkulasi. Stok berubah hanya saat persetujuan dan konfirmasi pengembalian.

Untuk database yang sudah digunakan, impor ulang `database/database.sql` dengan **MariaDB 10.0+**. Bagian **MIGRASI AMAN** memakai `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, tidak menghapus tabel maupun data. Tarif denda default kini Rp1.000 per hari.

Pemeriksaan lokal tanpa framework (DB uji terpisah `perpustakaan_test`, produksi tidak disentuh):

```bash
# Git Bash — lint semua PHP
find app public tests scripts -name '*.php' -print0 | xargs -0 -n1 php -l
# Tes kontrak Node (semua suite)
for f in tests/*_contract.test.mjs; do node "$f" || exit 1; done
# Tes alur PHP
DB_NAME=perpustakaan_test php tests/MemberWorkflowContractTest.php
DB_NAME=perpustakaan_test php tests/FiturBaruWorkflowTest.php
```

```powershell
# PowerShell
Get-ChildItem app,public,tests,scripts -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
C:\xampp\php\php.exe tests\MemberWorkflowContractTest.php
```

Prosedur uji lengkap (termasuk E2E browser) ada di [`DOKUMENTASI-8-FITUR.md`](DOKUMENTASI-8-FITUR.md#9-cara-menjalankan-semua-test).

## Fluid Glass (lapisan tampilan tambahan)
Efek kaca cair ditambahkan sebagai lapisan terpisah tanpa mengubah `style.css`, `app.js`, markup, atau alur UX:
- `public/assets/css/glass.css` — material kaca (blur, kilau tepi), latar cair yang bergerak, transisi pegas. Semua selector di-scope ke `body.glass`.
- `public/assets/js/glass.js` — kilau mengikuti kursor + parallax halus (opsional, nonaktif di layar sentuh).
- Layout (`panel`, `public`, `blank`) hanya menambah `<link>`, class `glass` pada `<body>`, dan satu elemen `.glass-bg`.
- **Mematikan efek**: hapus class `glass` dari `<body>` di layout, atau lepas `<link>` ke `glass.css`.
- Menghormati `prefers-reduced-motion`, `prefers-reduced-transparency`, `prefers-contrast`; fallback otomatis bila browser tanpa `backdrop-filter`; tidak berlaku saat cetak.
- Tes: `node tests/glass_contract.test.mjs`

## Cover buku
Petugas/admin dapat mengunggah cover di form **Tambah/Edit Buku** (Data Buku). Cover tampil di E-Catalog, detail buku, Dashboard anggota, dan Pinjaman Saya. Buku tanpa cover (atau cover yang file-nya hilang) otomatis memakai sampul gradien berisi judul & penulis.

- **Form**: pilih file atau seret & lepas; pratinjau langsung memakai komponen sampul yang sama dengan E-Catalog. Saat edit, cover lama bisa diganti, dihapus, atau dibiarkan (dengan tombol *Batalkan*).
- **Aturan file**: JPG/PNG/WebP, maks. 2 MB, rasio 3:4 paling pas. Tipe dicek dari isi file (bukan ekstensi), nama file diacak, dan `public/uploads/.htaccess` mencegah eksekusi skrip.
- **Penyimpanan**: file di `public/uploads/covers/`, nama file di kolom `buku.cover`. File lama dihapus otomatis saat diganti/dihapus, dan file baru dibersihkan bila penyimpanan gagal.
- **Database yang sudah dipakai**: impor ulang `database/database.sql` (bagian **MIGRASI AMAN: cover buku** hanya menambah kolom `cover`) atau jalankan:
  `ALTER TABLE buku ADD COLUMN IF NOT EXISTS cover VARCHAR(40) NULL AFTER deskripsi;`
- **Server**: pastikan ekstensi PHP `fileinfo` aktif (default XAMPP/Laragon), `upload_max_filesize` ≥ 2M, dan folder `public/uploads/covers/` dapat ditulis oleh web server.
- Tes: `node tests/cover_contract.test.mjs`

File terkait: `app/Core/Upload.php`, `app/Core/helpers.php` (`cover_url`, `cover_thumb`), `public/assets/js/cover.js`, bagian "Cover buku" di `style.css`/`glass.css`.

## Wishlist & scan QR buku
Anggota menyimpan buku yang ingin dipinjam ke **wishlist**, dan setiap buku punya **QR** di labelnya. Scan QR membuka halaman buku, dari situ anggota bisa menyimpan ke wishlist atau langsung mengajukan peminjaman lewat alur persetujuan yang sudah ada. Wishlist hanya daftar keinginan: tidak mengubah stok dan bukan transaksi.

- **Isi QR**: `<alamat server>/scan/<kode buku>`, mis. `http://192.168.1.5/perpustakaan-mvc/scan/BK-001`. Karena berupa tautan biasa, QR bisa dipindai **aplikasi kamera bawaan HP** tanpa fitur apa pun di aplikasi ini. Memindai tidak mengubah data (tidak ada efek samping lewat GET); menyimpan/mengajukan tetap lewat tombol (POST + CSRF).
- **Belum login?** Pengguna diarahkan ke login lalu dibawa kembali ke buku yang dipindai.
- **Staf** yang memindai QR dibawa ke Data Buku dengan pencarian kode itu.
- **Cetak label** (staf): Data Buku → **Cetak Label QR**. QR digambar di browser oleh `public/assets/js/qr.js` (tanpa library eksternal, tanpa internet). **Ganti kolom "Alamat server" bila masih `localhost`**, karena HP anggota tidak bisa membuka `localhost` komputer Anda; pakai IP komputer server atau domain. Pilihan alamat diingat di browser staf.
- **Pemindai di dalam aplikasi** (menu *Scan QR Buku*): memakai `BarcodeDetector` bawaan browser (Chrome/Edge). Kamera hanya bisa dipakai lewat **HTTPS atau `localhost`** (aturan browser). Untuk iOS Safari/Firefox, taruh `jsQR.js` di `public/assets/js/vendor/jsQR.js`; bila file ada, otomatis dipakai sebagai cadangan. Tanpa keduanya, anggota tetap bisa memakai kamera bawaan HP atau mengetik kode buku.
- **Batas**: wishlist maksimal 30 buku per anggota (`Wishlist::MAKS`). Satu buku hanya sekali per anggota.
- **Database yang sudah dipakai**: impor ulang `database/database.sql` (bagian **MIGRASI AMAN: wishlist**) atau jalankan hanya `CREATE TABLE IF NOT EXISTS wishlist ...` dari berkas itu. Impor pertama pada `pengaturan` kini memakai `INSERT IGNORE` agar impor ulang tidak berhenti di tengah.
- Tes: `node tests/wishlist_qr_contract.test.mjs`

File terkait: `app/Models/Wishlist.php`, `app/Controllers/WishlistController.php`, `app/Views/wishlist/`, `app/Views/buku/qr.php`, `public/assets/js/{qr,qr-label,scan}.js`.

## 8 Fitur Baru

Delapan modul mandiri ditambahkan di atas MVC yang sudah ada — **nol dependensi eksternal** (chart SVG buatan
sendiri, reader PDF bawaan browser, email lewat socket SMTP murni PHP). Kode lama dipertahankan.

| Kode | Fitur | Menu / route | Role |
|---|---|---|---|
| F1 | Rating & ulasan buku | `/buku/{kode}`, `/ulasan/admin` | anggota + staf (moderasi) |
| F2 | Dashboard analitik (KPI + chart, filter periode) | `/analitik` | staf |
| F3 | Reservasi buku antrean FCFS | `/reservasi`, `/reservasi/admin` | anggota + staf |
| F4 | E-book digital (PDF di luar docroot, streaming terlindungi) | `/ebook`, `/ebook/admin` | semua login + staf |
| F5 | Notifikasi otomatis + pengumuman + email | `/notifikasi`, `/pengumuman` | semua login + staf |
| F6 | Backup & restore database | `/backup` | superadmin |
| F7 | Rekomendasi buku personal (heuristik data asli) | `/rekomendasi` | anggota |
| F8 | Inventori lanjutan (rusak/hilang/perawatan + riwayat) | `/inventori` | staf |

Detail lengkap (cara pakai per role, aturan bisnis, migrasi, SMTP, cron, keterbatasan):
**[`DOKUMENTASI-8-FITUR.md`](DOKUMENTASI-8-FITUR.md)**.

## Registrasi mandiri & lupa password
- **Registrasi** (`/register`): tamu membuat akun anggota sendiri (NIS, nama, kelas, username, password).
  Dibatasi **5 percobaan/jam/IP** lewat tabel `login_attempt`. Akun baru berstatus aktif dan langsung bisa login.
- **Lupa password** (`/lupa-password`): masukkan username → sistem membuat token sekali pakai (hanya **hash** yang
  disimpan di `password_reset`, kedaluwarsa **1 jam**) dan mengirim tautan reset lewat `Mailer` bila SMTP aktif.
  Tautan membuka `/reset-password/{token}` untuk mengganti password. **SMTP nonaktif?** UI menampilkan instruksi
  reset lewat petugas, bukan email palsu. Token hangus setelah dipakai.

## Ekspor laporan & impor anggota (CSV)
- **Ekspor laporan** (staf): Laporan → tombol **⬇ Ekspor CSV** (`/laporan/csv`) memakai rentang tanggal yang sedang
  dipilih. Berkas UTF-8 **ber-BOM** (rapi di Excel Indonesia), header Indonesia, dan sel aman dari *formula injection*.
- **Impor anggota massal** (staf): Data Anggota → **⬆ Impor CSV** (`/anggota/import`). Kolom `nama,nis,kelas,telepon,username`
  (telepon opsional). Unduh **contoh template** lewat `/anggota/template`. Validasi per baris (format, panjang, duplikat
  NIS/username di berkas maupun di DB); baris gagal dilaporkan (nomor baris + alasan) tanpa menggagalkan baris valid.
  Baris valid dimasukkan dalam **satu transaksi**; tiap anggota baru mendapat **password acak** yang ditampilkan
  **sekali** (simpan sebelum reload). Batas berkas **1 MB**, wajib `.csv`, POST ber-CSRF.

## Notifikasi, SMTP & cron
- Notifikasi **in-app selalu bekerja** tanpa SMTP. Email opsional/best-effort: superadmin mengisi kolom SMTP di
  **Notifikasi → Pengaturan** (`/notifikasi/pengaturan`); tiap pengguna mengatur alamat email + preferensi kanal.
- Otomasi (pengingat jatuh tempo, keterlambatan, denda, sweep reservasi, pengumuman) berjalan **sekali per request**
  dari layout panel (*lazy sweep*) — tanpa cron pun tetap jalan selama ada yang membuka panel.
- Pemicu terjadwal opsional: `php scripts/cron.php` (Linux cron / Windows Task Scheduler). Anti-duplikat
  (`notifikasi_log`) membuatnya aman dipanggil berulang. Lihat [`DOKUMENTASI-8-FITUR.md`](DOKUMENTASI-8-FITUR.md#8-cron-opsional).

## Kompatibilitas database
Berkas `database/database.sql` **menargetkan MariaDB 10.0+**. Bagian **MIGRASI AMAN** memakai
`ALTER TABLE ... ADD COLUMN IF NOT EXISTS` dan `ADD INDEX IF NOT EXISTS` agar impor ulang idempotent (aman untuk
DB yang sudah berisi data). **MySQL 8 tidak mendukung** `IF NOT EXISTS` pada `ALTER TABLE ADD COLUMN/INDEX`,
sehingga impor berkas ini ke MySQL 8 akan gagal di blok migrasi tersebut.

- **MariaDB 10.0+ (disarankan)**: impor langsung, baik DB baru maupun DB lama (idempotent).
- **MySQL 8**: tidak didukung oleh berkas bawaan. Bila terpaksa, impor hanya blok `CREATE TABLE` untuk DB baru,
  lalu jalankan `ALTER TABLE ... ADD COLUMN ...` **tanpa** `IF NOT EXISTS` secara manual satu kali (kolom belum ada).
  Cara ini di luar jalur yang diuji; gunakan MariaDB bila memungkinkan.

## Kebersihan repositori
Data uji/runtime **tidak ikut** ke git maupun ekspor zip (`git archive`):
- `.gitignore` mengabaikan `storage/backups/*`, `storage/ebooks/*`, dan `public/uploads/covers/*`,
  tetapi **mempertahankan** `.gitkeep` dan `.htaccess` pelindung di tiap folder.
- `.gitattributes` menandai berkas data runtime (`.sql`, `.pdf`, cover gambar) sebagai `export-ignore`, sehingga
  ekspor zip tidak menyertakan dump backup, PDF e-book, maupun cover unggahan — hanya `.gitkeep`/`.htaccess` yang ikut.
- Jangan hapus `.gitkeep`/`.htaccess`: keduanya menjaga folder tetap ada dan menolak akses web langsung.
