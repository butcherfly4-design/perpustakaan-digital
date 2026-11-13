# Sistem Manajemen Perpustakaan & E-Catalog — versi MVC

PHP Native (tanpa framework) dengan arsitektur **MVC + Front Controller + Router**, MySQL/MariaDB, dan JavaScript (AJAX).
Fitur sama dengan versi sebelumnya; yang berubah adalah struktur kodenya.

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
  assets/css, assets/js  style.css, app.js, catalog.js
app/
  Config/                app.php, database.php, routes.php  (daftar route)
  Core/                  App, Router, Controller, Model, View, Database, Auth, Session, Csrf, helpers
  Controllers/           menerima request -> validasi -> panggil Model -> pilih View
  Models/                semua query SQL & aturan bisnis (transaksi, denda, stok)
  Views/                 template HTML (layouts/ + satu folder per modul)
database/database.sql    skema 7 tabel + data sampel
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
| GET | `/` , `/katalog`, `/api/katalog` | publik |
| GET/POST | `/login`, POST `/logout` | tamu / login |
| GET | `/dashboard`, `/riwayat`, `/profil`, `/kartu`, POST `/profil/password` | semua yang login |
| GET/POST | `/buku`, `/kategori`, `/anggota` (+ `/simpan`, `/hapus`), `/kartu/{id}` | admin, superadmin |
| GET/POST | `/sirkulasi` (+ `/pinjam`, `/kembali`, `/perpanjang`, `/bayar`), `/laporan`, `/api/cari` | admin, superadmin |
| GET/POST | `/users`, `/pengaturan`, `/log` | superadmin |
| GET/POST | `/wishlist` (+ `/tambah`, `/hapus`), `/scan` | anggota |
| GET | `/scan/{kode}` (tujuan isi QR) | semua yang login (anggota: halaman buku, staf: ke Data Buku) |
| GET | `/buku/qr` (cetak label QR) | admin, superadmin |

## Keamanan
`password_hash()/password_verify()`, token CSRF otomatis untuk **semua** POST, PDO prepared statement, escaping `e()` di view,
middleware role di router, anti open-redirect pada parameter `back`, pembatasan percobaan login (5x salah → kunci 60 detik),
`app/` dan `database/` tidak terjangkau dari web.

> Hapus kotak "Akun demo" di `app/Views/auth/login.php` dan ganti password default sebelum dipakai sungguhan.
> Set `APP_DEBUG=1` (environment variable) hanya saat pengembangan untuk menampilkan detail error.

## Peminjaman mandiri anggota

Anggota dapat mengajukan buku dari detail E-Catalog, memantau status di Dashboard/Pinjaman Saya, dan mengajukan pengembalian. Petugas menyetujui atau menolak pengajuan dari Dashboard, kemudian mengonfirmasi buku yang dikembalikan melalui Sirkulasi. Stok berubah hanya saat persetujuan dan konfirmasi pengembalian.

Untuk database yang sudah digunakan, impor ulang `database/database.sql` dengan MySQL 8 atau MariaDB modern. Bagian **MIGRASI AMAN** memakai `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, tidak menghapus tabel maupun data. Tarif denda default kini Rp1.000 per hari.

Pemeriksaan lokal tanpa framework:

```powershell
C:\xampp\php\php.exe tests\MemberWorkflowContractTest.php
Get-ChildItem app,public,tests -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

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
