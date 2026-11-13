# Spec: 8 Fitur Baru Sistem Manajemen Perpustakaan

Tanggal: 2026-11-13
Status: Disetujui desain (menunggu review spec)
Lokasi kerja: `C:\Users\butch\Documents\random\perpus\perpus_mvc_plus` (ekstrak `perpus-wishlist-qr.zip`)

## 1. Konteks & Tujuan

Menambah 8 fitur baru ke sistem perpustakaan PHP native (MVC custom) tanpa membangun ulang,
tanpa menulis ulang kode lama, tanpa mengubah desain UI existing, dan tanpa menghapus fitur lama.
Setiap fitur harus fungsional, terhubung database asli, aman, dan responsif.

8 fitur:
1. Rating & Review buku
2. Dashboard Analitik lanjutan
3. Reservasi buku
4. E-Book digital (PDF)
5. Notifikasi otomatis
6. Backup & restore database
7. Rekomendasi buku personal
8. Manajemen inventori lanjutan

## 2. Keputusan yang sudah disetujui user

- Kerja di folder baru terpisah `perpus_mvc_plus`; folder lama `perpus_mvc` tidak disentuh.
- Izin memodifikasi 4 file lama (daftar di §7). Sirkulasi akhirnya TIDAK perlu disentuh.
- Pendekatan: modul mandiri per fitur, nol dependensi eksternal (tanpa Chart.js/PDF.js/PHPMailer/CDN).
- Testing memakai MySQL lokal XAMPP dengan database uji terpisah `perpustakaan_test`.

## 3. Prinsip & pola implementasi

- **File baru semua** kecuali 4 file integrasi di §7. Pola per modul:
  `app/Models/<Modul>.php`, `app/Controllers/<Modul>Controller.php`,
  `app/Views/<modul>/`, `public/assets/js/<modul>.js`.
- **CSS baru**: `public/assets/css/modules.css` (lapisan tambahan seperti `glass.css`).
  `style.css` dan `glass.css` tidak diubah. Class baru diberi prefix `md-`.
- **Penyimpanan aman di luar docroot**: `storage/ebooks/` dan `storage/backups/`
  (sejajar `app/`). Tidak terjangkau browser; diakses hanya lewat endpoint PHP guarded.
  Folder dibuat otomatis bila belum ada (dengan `.htaccess` deny di dalamnya sebagai lapis kedua).
- **Otomasi tanpa cron**: `NotifikasiService::sweep()` dipanggil sekali per request dari atas
  `panel.php`. Query ringan + tabel `notifikasi_log` mencegah duplikat. Opsional:
  `scripts/cron.php` untuk scheduled task.
- **Aturan bisnis di Model** (pola existing `Peminjaman`), transaksi `BEGIN … FOR UPDATE … COMMIT`,
  pelanggaran melempar `RuntimeException` (ditampilkan via `attempt()`).
- **Tanpa library eksternal**: chart SVG/CSS buatan, PDF via viewer bawaan browser,
  dump/restore murni PHP, SMTP via socket PHP.
- Bahasa UI: Bahasa Indonesia. Semua POST memakai CSRF (otomatis oleh Router).

## 4. Skema database (bagian MIGRASI AMAN baru di akhir database.sql)

Semua pernyataan idempotent (`CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`,
`ALTER … MODIFY` enum dengan nilai yang sudah ada tetap dipertahankan).

1. `ulasan`
   - id, anggota_id FK anggota, buku_id FK buku, rating TINYINT 1-5 NOT NULL,
     komentar TEXT NULL, status ENUM('aktif','disembunyikan') DEFAULT 'aktif',
     created_at, updated_at, UNIQUE KEY uq_ulasan (anggota_id, buku_id)
2. `reservasi`
   - id, anggota_id FK, buku_id FK, status ENUM('menunggu','tersedia','diambil','batal','kedaluwarsa')
     DEFAULT 'menunggu', created_at, tersedia_at DATETIME NULL, expires_at DATETIME NULL,
     diambil_at DATETIME NULL, dibatalkan_at DATETIME NULL,
     INDEX idx_reservasi_buku (buku_id, status), INDEX idx_reservasi_anggota (anggota_id, status)
3. `ebook`
   - id, kode_ebook VARCHAR(20) UNIQUE, judul, penulis, penerbit, tahun SMALLINT,
     kategori_id FK, deskripsi TEXT, cover VARCHAR(40) NULL, file_pdf VARCHAR(64) NOT NULL,
     ukuran INT UNSIGNED, jumlah_baca INT UNSIGNED DEFAULT 0, created_at
4. `ebook_baca` (log aktivitas baca)
   - id, ebook_id FK, user_id FK, dibaca_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     INDEX (ebook_id), INDEX (user_id)
5. `pengumuman`
   - id, judul VARCHAR(120), isi TEXT, user_id FK users, created_at, aktif TINYINT(1) DEFAULT 1
6. `notifikasi_pref`
   - user_id PK FK users, email TINYINT(1) DEFAULT 1, inapp TINYINT(1) DEFAULT 1
7. `notifikasi_log` (anti-duplikat sweep)
   - id, kunci VARCHAR(120) UNIQUE, created_at
8. `backup`
   - id, nama_file VARCHAR(80), ukuran INT UNSIGNED, dibuat_oleh FK users,
     status ENUM('sukses','gagal'), keterangan VARCHAR(200), created_at
9. `inventori_log`
   - id, buku_id FK, user_id FK, jenis ENUM('rusak','hilang','perawatan','perbaikan','ditemukan','penyesuaian'),
     jumlah INT UNSIGNED, keterangan VARCHAR(200), created_at
10. ALTER `buku`: `stok_rusak INT UNSIGNED DEFAULT 0`, `stok_hilang INT UNSIGNED DEFAULT 0`,
    `stok_perawatan INT UNSIGNED DEFAULT 0` (ADD COLUMN IF NOT EXISTS)
11. ALTER `notifikasi` MODIFY `jenis` ENUM(...) menambah: `denda_diperbarui`,
    `reservasi_tersedia`, `reservasi_kedaluwarsa`, `pengumuman`
    (nilai existing 7 jenis dipertahankan)
12. `pengaturan` baru (INSERT IGNORE): `stok_minimum=2`, `reservasi_masa_aktif=3`,
    `smtp_host=''`, `smtp_port=587`, `smtp_user=''`, `smtp_pass=''`, `smtp_from=''`,
    `ebook_maks_mb=20`

**Invarian inventori** (dijaga oleh modul inventori, bukan oleh kode lama):
`stok_total = stok + dipinjam_aktif + stok_rusak + stok_hilang + stok_perawatan`.
`stok` = tersedia untuk dipinjam; peminjaman lama hanya menyentuh `stok`, sehingga buku
rusak/perawatan otomatis tidak bisa dipinjam (cek `stok > 0` yang sudah ada).

## 5. Spesifikasi per fitur

### F1 — Rating & Review

Rute:
- GET `/buku/{kode}` — publik. Detail buku: info, bintang rata-rata, jumlah ulasan,
  daftar ulasan (sortir `terbaru` | `rating`), badge status stok. `kode` divalidasi regex
  `[A-Z0-9\-]{2,20}`. Route `/buku/qr` didaftarkan SEBELUM `/buku/{kode}` (router first-match).
- POST `/ulasan/simpan` — `role:anggota`: simpan/edit ulasan sendiri (rating 1-5 wajib,
  komentar opsional maks 1000 karakter). Edit hanya milik sendiri (cek `anggota_id` dari sesi).
- POST `/ulasan/hapus` — `role:anggota`: hapus ulasan sendiri.
- GET `/ulasan/admin` — staf: daftar semua ulasan (filter status), sembunyikan/tampilkan/hapus.
- POST `/ulasan/moderasi` — staf: set status `aktif`/`disembunyikan` atau hapus.
- GET `/api/ulasan/{buku_id}` — JSON ringkas (rata-rata, jumlah) untuk modal katalog.

Aturan: satu ulasan per anggota per buku (UNIQUE + cek transaksi); rata-rata & jumlah selalu
dari tabel asli (bukan kolom cache); ulasan tersembunyi tidak tampil untuk anggota/publik
tetapi tetap dihitung? — TIDAK: ulasan `disembunyikan` tidak dihitung di rata-rata publik.
Log aktivitas: simpan/edit/hapus/moderasi.

File baru: `app/Models/Ulasan.php`, `app/Controllers/UlasanController.php`
(halaman `/buku/{kode}` ditangani method `detail($kode)` di controller ini; BukuController
lama tidak diubah), `app/Views/ulasan/detail.php`, `app/Views/ulasan/admin.php`,
`public/assets/js/ulasan.js` (widget bintang + sortir AJAX).

### F2 — Dashboard Analitik

Rute:
- GET `/analitik` — staf. Halaman chart + KPI.
- GET `/api/analitik` — staf. JSON dengan parameter `periode` (bulanan|mingguan|tahunan),
  `dari`, `sampai` (rentang tanggal). Respons: KPI (total buku, total anggota aktif,
  tersedia, dipinjam, dikembalikan, terlambat), seri pinjam & kembali per periode,
  distribusi kategori, top 5 buku terpopuler, top 5 anggota teraktif.

Chart tanpa library (SVG + CSS di `public/assets/js/analytics.js`): bar chart pinjam vs
kembali, donat distribusi kategori (stroke-dasharray), bar horizontal top buku/anggota.
Filter periode & rentang tanggal memuat ulang data via AJAX. Responsif (SVG viewBox).
Dashboard lama (`/dashboard`) TIDAK diubah; menu "Analitik" baru di grup Sirkulasi.

File baru: `app/Models/Analitik.php` (semua query agregat), `app/Controllers/AnalitikController.php`,
`app/Views/analitik/index.php`, `public/assets/js/analytics.js`.

### F3 — Reservasi

Rute:
- POST `/reservasi/buat` — `role:anggota`: reservasi buku stok 0. Cegah duplikat aktif
  (menunggu/tersedia) dalam transaksi. Cegah bila denda belum lunas (konsisten peminjaman).
- GET `/reservasi` — anggota: daftar reservasi sendiri + status + posisi antrian + batalkan.
- POST `/reservasi/batal` — anggota: batalkan milik sendiri (status → `batal`).
- GET `/reservasi/admin` — staf: semua reservasi (filter status), tandai `diambil`,
  batalkan, kedaluwarsakan manual.

Logika (Model `Reservasi`):
- Antrian per buku berdasarkan `created_at ASC, id ASC` (first-come-first-served).
- `Reservasi::sweep()` (dipanggil dari NotifikasiService::sweep): (a) buku `menunggu`
  dengan `b.stok > 0` → yang paling depan jadi `tersedia`, `tersedia_at=NOW()`,
  `expires_at = NOW() + reservasi_masa_aktif hari`, notifikasi `reservasi_tersedia`;
  (b) `tersedia` lewat `expires_at` → `kedaluwarsa`, antrian berikutnya diproses ulang,
  notifikasi `reservasi_kedaluwarsa`.
- Saat anggota mengambil buku yang sudah `tersedia`, staf memproses sebagai peminjaman
  biasa; tombol "tandai diambil" mengubah status → `diambil`.

File baru: `app/Models/Reservasi.php`, `app/Controllers/ReservasiController.php`,
`app/Views/reservasi/index.php` (anggota), `app/Views/reservasi/admin.php`.

### F4 — E-Book

Rute:
- GET `/ebook` — semua login: katalog digital (cari, filter kategori, kartu ebook).
- GET `/ebook/detail/{id}` — semua login: detail + tombol baca.
- GET `/ebook/baca/{id}` — semua login: halaman berisi `<iframe>`/`<embed>` ke endpoint
  streaming; viewer bawaan browser.
- GET `/ebook/stream/{id}` — semua login: `readfile()` dengan header
  `Content-Type: application/pdf`, `Content-Disposition: inline`,
  `X-Content-Type-Options: nosniff`, `Cache-Control: private`. Mencatat ke `ebook_baca`
  dan menambah `jumlah_baca`.
- GET `/ebook/admin` — staf: daftar + form upload/edit/hapus.
- POST `/ebook/simpan`, POST `/ebook/hapus` — staf.

Upload (staf): validasi tipe via `fileinfo` + header file `%PDF-` (4 byte pertama),
maks `ebook_maks_mb` MB, nama file acak 32-hex.pdf, simpan `storage/ebooks/`.
Edit boleh mengganti file; file lama dihapus setelah file baru valid tersimpan.
`storage/` dibuat otomatis + berisi `.htaccess` `Require all denied`.

File baru: `app/Models/Ebook.php`, `app/Controllers/EbookController.php`,
`app/Views/ebook/index.php`, `app/Views/ebook/detail.php`, `app/Views/ebook/baca.php`,
`app/Views/ebook/admin.php`, `public/assets/js/ebook.js` (bila perlu).

### F5 — Notifikasi

Rute:
- GET `/notifikasi` — semua login: daftar lengkap (paginasi), filter belum dibaca,
  tandai baca (POST `/notifikasi/baca` sudah ada — dipakai), POST `/notifikasi/hapus`,
  POST `/notifikasi/semua-baca` (sudah ada).
- GET `/notifikasi/pengaturan` + POST `/notifikasi/pengaturan/simpan` — semua login:
  preferensi `email` & `inapp` per user (tabel `notifikasi_pref`); superadmin mendapat
  tab tambahan "Email (SMTP)" untuk `smtp_*`.
- GET `/api/notifikasi/badge` — semua login: JSON `{belum}` untuk badge topbar.
- GET `/pengumuman` + POST `/pengumuman/simpan` + POST `/pengumuman/nonaktifkan` — staf:
  buat/kelola pengumuman (judul, isi, aktif). Titik masuknya tombol "Buat pengumuman"
  di halaman `/notifikasi` untuk staf (tidak menambah item sidebar).

`NotifikasiService` (`app/Models/NotifikasiService.php`):
- `sweep()` — sekali per request dari panel.php:
  1. pengingat jatuh tempo H-1 (`status='dipinjam' AND tgl_jatuh_tempo = CURDATE()+1`)
     → `pengingat_jatuh_tempo` per user, anti-duplikat via `notifikasi_log`
     (kunci `reminder-<peminjaman_id>-<jatuh_tempo>`).
  2. keterlambatan (`dipinjam` lewat tempo) → `keterlambatan` + denda berjalan,
     kunci `overdue-<peminjaman_id>` (sekali).
  3. denda baru: transaksi `dikembalikan` dengan `denda>0` dan `status_denda='belum_bayar'`
     tanpa notifikasi → `denda_diperbarui`, kunci `denda-<peminjaman_id>`.
  4. `Reservasi::sweep()` (reservasi tersedia/kedaluwarsa + notifikasinya).
  5. pengumuman aktif yang belum dibroadcast ke user → `pengumuman`, kunci
     `pengumuman-<id>-<user_id>`.
- Hormati `notifikasi_pref`: `inapp=0` → tidak dibuat; `email=1` + SMTP terkonfigurasi
  → email via `Mailer` (best-effort, gagal kirim tidak mengganggu aplikasi).
- Hanya memakai data & event nyata dari database; tidak ada notifikasi palsu.

`Mailer` (`app/Models/Mailer.php`): SMTP socket murni PHP (STARTTLS via `stream_socket_enable_crypto`),
aktif hanya bila `smtp_host` terisi. Pengaturan SMTP (`smtp_*`) dikelola di halaman
`/notifikasi/pengaturan` khusus **superadmin** (tab "Email (SMTP)"); anggota hanya melihat
preferensi pribadinya (email/in-app). View pengaturan lama tidak diubah.

File baru: `app/Models/NotifikasiService.php`, `app/Models/Mailer.php`,
`app/Models/Pengumuman.php`, `app/Controllers/NotifikasiBaruController.php`
(NotifikasiController lama tidak diubah; method POST `/notifikasi/baca` &
`/notifikasi/semua-baca` yang sudah ada tetap dipakai), `app/Controllers/PengumumanController.php`,
`app/Views/notifikasi/index.php`, `app/Views/notifikasi/pengaturan.php`,
`public/assets/js/notifikasi-badge.js`. Route GET `/notifikasi` belum terpakai di
routes.php lama (hanya ada POST), sehingga bebas didaftarkan tanpa konflik.

### F6 — Backup & Restore

Rute (semua `role:superadmin`):
- GET `/backup` — daftar riwayat + tombol buat/unduh/hapus/restore.
- POST `/backup/buat` — dump murni PHP: `SHOW TABLES` → per tabel `SHOW CREATE TABLE`
  + `SELECT *` (peng-escape-an nilai via PDO quote, batch INSERT). Header baris pertama:
  `-- PERPUSTAKAAN BACKUP v1 <tanggal>`. Simpan `storage/backups/backup-<Ymd-His>-<rand>.sql`,
  catat ke tabel `backup` + `log_aktivitas`.
- GET `/backup/download/{id}` — guarded download (validasi id & status sukses).
- POST `/backup/hapus` — hapus file + baris.
- POST `/backup/restore` — upload `.sql`:
  1. Validasi: ekstensi .sql, ukuran maks 20MB, header tanda tangan `-- PERPUSTAKAAN BACKUP v1`.
     Tanpa tanda tangan → ditolak (hanya menerima file yang dibuat sistem ini).
  2. Scan isi: tolak bila mengandung `DROP`, `TRUNCATE`, `GRANT`, `INTO OUTFILE`,
     `LOAD_FILE`, `CREATE USER`, `CREATE DATABASE`, `USE `.
  3. Statement dipisah `;` dan hanya dijalankan bila cocok whitelist awalan:
     `CREATE TABLE`, `INSERT INTO`, `ALTER TABLE`, `UPDATE`, `DELETE`, `SET `.
  4. Sebelum eksekusi: buat backup otomatis dulu (wajib).
  5. Konfirmasi 2 langkah di UI (checkbox + ketik "RESTORE").
  6. Eksekusi statement per statement. Catatan: DDL (CREATE TABLE) melakukan implicit
     commit di MySQL, sehingga rollback penuh tidak mungkin — bila gagal di tengah,
     eksekusi dihentikan, sisa kegagalan dilaporkan, dan backup otomatis pada langkah 4
     menjadi jaring pengaman (dinyatakan jujur di UI & dokumentasi).
- Semua aktivitas dicatat `log_aktivitas` + keterangan di tabel `backup`.

File baru: `app/Models/Backup.php`, `app/Services/`? — TIDAK: konsisten dengan pola, semua di
`app/Models/`: `app/Models/BackupService.php` (logika dump/restore), `app/Models/Backup.php`
(akses tabel), `app/Controllers/BackupController.php`, `app/Views/backup/index.php`.

### F7 — Rekomendasi

Rute:
- GET `/rekomendasi` — `role:anggota`.

Algoritma ringan (Model `Rekomendasi`, tanpa API eksternal):
- Profil: kategori favorit = bobot dari riwayat pinjam (bobot 3), wishlist (2),
  ulasan rating >= 4 (2), semua dari 180 hari terakhir.
- Section & urutan:
  1. **Direkomendasikan untuk Anda** — buku sekategori favorit, eksklusif yang sudah
     dipinjam/diwishlist, skor = kategori + populer + rating; alasan
     "Karena kamu sering meminjam kategori X".
  2. **Populer** — top pinjam 90 hari; alasan "Populer di perpustakaan".
  3. **Rating Tertinggi** — rata-rata ulasan >= 4 (minimal 1 ulasan); alasan
     "Disukai pembaca (★ 4.5)".
  4. **Mirip** — sekategori buku terakhir dipinjam/rating tinggi; alasan "Mirip dengan X".
  5. **Terbaru** — `created_at DESC`; alasan "Baru ditambahkan".
- Fallback anggota baru (tanpa riwayat): Populer → Rating Tertinggi → Terbaru.
- Setiap kartu menampilkan alasan + badge stok; stok 0 diberi label "sedang dipinjam"
  (tidak direkomendasikan sebagai siap dipinjam, tapi tetap boleh tampil dengan label itu).

File baru: `app/Models/Rekomendasi.php`, `app/Controllers/RekomendasiController.php`,
`app/Views/rekomendasi/index.php`.

### F8 — Inventori

Rute:
- GET `/inventori` — staf: tabel semua buku (total/tersedia/dipinjam/rusak/hilang/perawatan),
  cari & filter kategori, sorot stok menipis (`stok <= stok_minimum`).
- POST `/inventori/sesuaikan` — staf: jenis (`rusak|hilang|perawatan|perbaikan|ditemukan|penyesuaian`)
  + jumlah + keterangan. Transaksi: perbarui `buku.stok`, `buku.stok_total` dan/atau kolom
  kondisi sesuai jenis, lalu INSERT `inventori_log`. Validasi: jumlah >= 1; `stok` tidak
  boleh negatif; `stok_total` tidak boleh kurang dari dipinjam aktif; rusak/perawatan
  hanya bisa diambil dari `stok` tersedia.
- GET `/inventori/riwayat` — staf: log penyesuaian (paginasi, filter buku).
- Statistik inventori (ringkas) di atas halaman.

Aturan pemetaan jenis:
- `rusak`: stok -n, stok_rusak +n (dari eksemplar tersedia).
- `perawatan`: stok -n, stok_perawatan +n.
- `perbaikan`: stok_rusak -n, stok +n.
- `ditemukan` (buku hilang kembali): stok_hilang -n, stok +n.
- `hilang`: eksemplar fisik hilang → stok_total -n; bila masih ada di stok tersedia,
  stok -n; sisanya stok_hilang +n. Ditolak bila ada transaksi peminjaman aktif
  (`status='dipinjam'`/`menunggu_pengembalian`) untuk buku itu — petugas harus
  menyelesaikan transaksi tersebut di sirkulasi terlebih dahulu.
- `penyesuaian`: stok_total & stok disesuaikan langsung (mis. hasil opname).

Invarian (§4) diverifikasi ulang setelah tiap penyesuaian; pelanggaran → rollback +
RuntimeException. `Buku.php` TIDAK diubah — modul inventori memakai query sendiri
dalam transaksi.

File baru: `app/Models/Inventori.php`, `app/Controllers/InventoriController.php`,
`app/Views/inventori/index.php`, `app/Views/inventori/riwayat.php`.

## 6. Menu sidebar baru (panel.php)

- Anggota: E-Book (`/ebook`), Rekomendasi (`/rekomendasi`), Reservasi (`/reservasi`),
  Notifikasi (`/notifikasi`, dengan badge).
- Staf: Analitik (`/analitik`, grup Sirkulasi), Inventori (`/inventori`, grup Master Data),
  Reservasi (`/reservasi/admin`, grup Sirkulasi), Ulasan (`/ulasan/admin`, grup Master Data),
  E-Book (`/ebook/admin`, grup Master Data), Notifikasi (`/notifikasi`).
- Superadmin: Backup & Restore (`/backup`, grup Superadmin), + semua di atas.
- Ikon SVG baru ditambahkan ke array `$icons` panel.php.
- Badge notifikasi: `notifikasi-badge.js` (file baru) dimuat di panel.php; `app.js` tidak diubah.

## 7. Daftar file lama yang dimodifikasi (izin disetujui)

1. `app/Config/routes.php` — append route baru (bagian berkomentar jelas "8 fitur baru").
2. `app/Views/layouts/panel.php` — menu + ikon + badge script + panggil
   `NotifikasiService::sweep()` di bagian atas (setelah `use` helper tersedia).
3. `database/database.sql` — tambah bagian "MIGRASI AMAN: 8 fitur baru" di akhir.
4. `app/Views/catalog/index.php` + `public/assets/js/catalog.js` — bintang rata-rata di
   modal detail (fetch `/api/ulasan/{id}`), tombol "Reservasi" saat stok 0,
   link "Lihat ulasan" ke `/buku/{kode}`.

File lama yang TIDAK diubah: SirkulasiController, Peminjaman.php, Buku.php,
CatalogController, NotifikasiController (lama), DashboardController, style.css, glass.css,
app.js, semua Core/*, view lama lainnya.

## 8. Pengujian

- **Contract test** (Node, pola existing `tests/*.test.mjs`) per fitur:
  `ulasan_contract`, `analitik_contract`, `reservasi_contract`, `ebook_contract`,
  `notifikasi_contract`, `backup_contract`, `rekomendasi_contract`, `inventori_contract`.
  Mencakup: route + middleware role, skema tabel di database.sql, aturan bisnis kunci
  (anti-duplikat ulasan, FCFS reservasi, blokir SQL berbahaya di restore, anggota_id dari
  sesi, stream PDF guarded), UI contract (menu, tombol, file view terisi).
- **Integration test PHP**: `tests/FiturBaruWorkflowTest.php` (pola MemberWorkflowContractTest)
  terhadap database uji `perpustakaan_test` (MySQL XAMPP, root). Skenario: ulasan buat/edit/
  hapus/moderasi; perhitungan analitik; antrian reservasi & sweep; upload/stream ebook;
  sweep notifikasi anti-duplikat; dump & restore; skor rekomendasi; penyesuaian inventori
  & invarian.
- **Regresi**: seluruh contract test lama (member, ui, glass, cover, wishlist_qr) harus
  tetap lulus; `php -l` semua file PHP.
- **E2E manual**: `php -S localhost:8000 -t public` + browser (login superadmin/admin/
  siswa1), uji alur utama tiap fitur + cek responsif.

## 9. Deliverable akhir

1. Modul 8 fitur (file baru lengkap).
2. Bagian migrasi DB di database.sql.
3. Daftar file baru & file lama yang diubah.
4. Instruksi migrasi & menjalankan (README diperbarui? — README.md lama TIDAK diubah;
   instruksi ditulis di `docs/superpowers/plans/2026-11-13-8-fitur-implementation.md`
   + dokumen `DOKUMENTASI-8-FITUR.md` baru di root proyek).
5. Hasil pengujian (output contract test + integration test).
6. Keterbatasan yang diketahui.

## 10. Keterbatasan yang diketahui (diterima)

- Pengingat/overdue/kedaluwarsa berjalan saat ada request (lazy sweep), bukan detik-pasti;
  cron opsional via `scripts/cron.php`.
- Email hanya terkirim bila SMTP dikonfigurasi (best-effort).
- Restore hanya menerima file dump buatan sistem ini (fitur keamanan, bukan keterbatasan bug).
- Chart buatan sendiri: cukup interaktif (filter/tooltip) tetapi bukan sekaya Chart.js.
- E-book dibaca via viewer bawaan browser (perilaku berbeda antar browser; iOS/Android
  umumnya tetap bisa menampilkan PDF inline).
