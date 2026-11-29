# Laporan Blackbox Testing — Sistem Manajemen Perpustakaan & E-Catalog (MVC)

| Informasi | Nilai |
|---|---|
| **Objek uji** | Aplikasi `perpustakaan-mvc` (PHP native MVC + MariaDB) |
| **Versi/build** | Working tree per 29 November 2026 |
| **Tanggal pengujian** | 29 November 2026 |
| **Penguji** | QA / Black-box tester |
| **URL pengujian** | `http://127.0.0.1:8000/` (PHP built-in server) |
| **Database uji** | `perpustakaan_test` (terpisah dari produksi `perpustakaan_sekolah`) |
| **Server** | PHP 8.5.13 · MariaDB 10.11.19 · Windows / XAMPP |
| **Browser** | Google Chrome 158 (1536 × 776 px) |
| **Akun uji** | `superadmin / superadmin123`, `siswa1 / siswa123` |
| **Hasil akhir** | **28 dari 28 kasus LULUS (100%)** — 0 gagal, 0 blocked |
| **Versi PDF** | [LAPORAN-BLACKBOX.pdf](LAPORAN-BLACKBOX.pdf) |

---

## 1. Ringkasan eksekutif

Pengujian black-box dilakukan terhadap seluruh alur utama aplikasi: katalog publik, autentikasi, master data, sirkulasi, delapan fitur baru (ulasan, analitik, reservasi, e-book, notifikasi, backup, rekomendasi, inventori), wishlist, ekspor CSV, kontrol akses berbasis role, dan penanganan input berbahaya.

Seluruh **28 kasus uji dinyatakan LULUS**. Setiap kasus dilengkapi bukti screenshot pada saat kondisi hasil diamati. Tidak ditemukan defek blocker atau kritikal. Mutasi data selama pengujian hanya terjadi di database uji `perpustakaan_test`; database produksi tidak disentuh.

### Distribusi hasil

| Area | Kasus | Lulus | Gagal |
|---|---:|---:|---:|
| Katalog & pencarian publik | 4 | 4 | 0 |
| Autentikasi & akun | 2 | 2 | 0 |
| Master data (buku, kategori) | 4 | 4 | 0 |
| Sirkulasi & laporan | 3 | 3 | 0 |
| 8 fitur baru | 11 | 11 | 0 |
| Wishlist & rekomendasi | 2 | 2 | 0 |
| Keamanan & kontrol akses | 2 | 2 | 0 |
| **TOTAL** | **28** | **28** | **0** |

---

## 2. Persiapan & metodologi

### 2.1 Lingkungan uji

Agar data produksi aman, database uji dibuat terpisah dan aplikasi dijalankan pada port 8000 dengan variabel lingkungan `DB_NAME=perpustakaan_test`:

```powershell
# Buat DB uji dari skema bawaan (baris CREATE DATABASE/USE dilewati)
mysql -u root -e "CREATE DATABASE perpustakaan_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
Get-Content database\database.sql | Select-Object -Skip 8 | mysql -u root perpustakaan_test

# Jalankan aplikasi dengan DB uji
$env:DB_NAME = 'perpustakaan_test'
php -S 127.0.0.1:8000 -t public public/index.php
```

Data awal DB uji: 18 buku, 8 pengguna, 6 kategori, 15 transaksi peminjaman.

### 2.2 Pendekatan

- **Black-box murni**: pengujian melalui antarmuka browser (klik, isi form, unggah berkas, navigasi URL). Assertions didasarkan pada tampilan, pesan, status, dan perilaku yang terlihat pengguna.
- **Teknik**: positive testing, negative testing, equivalence partitioning (role superadmin/admin/anggota/tamu), boundary value (stok 0, batas wishlist), dan uji regresi ringan setelah mutasi data.
- **Verifikasi samping**: untuk beberapa kasus, perubahan data dikonfirmasi kembali melalui tampilan daftar dan/atau query baca saja ke DB uji sebagai bukti pendukung — bukan sebagai pengganti observasi UI.
- **Bukti**: satu screenshot diambil pada kondisi hasil akhir setiap kasus. Seluruh berkas tersimpan di [`screenshots/`](screenshots/) dan dirujuk pada tabel di bawah.

### 2.3 Skala hasil

| Simbol | Arti |
|---|---|
| ✅ **LULUS** | Hasil aktual sesuai ekspektasi; bukti screenshot tersedia |
| ❌ GAGAL | Hasil aktual menyimpang dari ekspektasi |
| ⛔ BLOCKED | Kasus tidak dapat dijalankan |

---

## 3. Rekap kasus uji

| ID | Fitur / Area | Skenario singkat | Hasil | Bukti |
|---|---|---|---|---|
| TC-01 | E-Catalog | Halaman katalog memuat 18 judul & 6 kategori | ✅ LULUS | [TC01](screenshots/TC01_katalog.png) |
| TC-02 | Pencarian | Cari "Basis Data" → 1 buku cocok | ✅ LULUS | [TC02](screenshots/TC02_pencarian.png) |
| TC-03 | Filter kategori | Filter "Sains" → 4 buku | ✅ LULUS | [TC03](screenshots/TC03_filter_kategori.png) |
| TC-04 | Detail publik | `/buku/BK-001` tampilkan metadata & ulasan | ✅ LULUS | [TC04](screenshots/TC04_detail_publik.png) |
| TC-05 | Login negatif | Kredensial salah → pesan error | ✅ LULUS | [TC05](screenshots/TC05_login_gagal.png) |
| TC-06 | Login positif | `superadmin` → dashboard | ✅ LULUS | [TC06](screenshots/TC06_login_sukses.png) |
| TC-07 | Master buku | Tambah BK-019 "Buku Uji Blackbox" | ✅ LULUS | [TC07](screenshots/TC07_tambah_buku.png) |
| TC-08 | Master buku | Ubah judul BK-019 | ✅ LULUS | [TC08](screenshots/TC08_edit_buku.png) |
| TC-09 | Master buku | Hapus BK-019 lewat konfirmasi | ✅ LULUS | [TC09](screenshots/TC09_hapus_buku.png) |
| TC-10 | Kategori & rak | Tambah "Kategori Uji QA" (Rak Z) | ✅ LULUS | [TC10](screenshots/TC10_kategori.png) |
| TC-11 | Sirkulasi | Peminjaman baru Bunga Lestari → BK-001 | ✅ LULUS | [TC11](screenshots/TC11_sirkulasi_pinjam.png) |
| TC-12 | Analitik (F2) | Ganti periode ke Mingguan, KPI berubah | ✅ LULUS | [TC12](screenshots/TC12_analitik.png) |
| TC-13 | Inventori (F8) | Sesuaikan 1 eksemplar menjadi rusak | ✅ LULUS | [TC13](screenshots/TC13_inventori.png) |
| TC-14 | E-book (F4) | Unggah PDF EB-001 (2,1 MB) | ✅ LULUS | [TC14](screenshots/TC14_ebook_unggah.png) |
| TC-15 | Rekomendasi (F7) | Halaman personal siswa1 memuat 4 rekomendasi | ✅ LULUS | [TC15](screenshots/TC15_rekomendasi.png) |
| TC-16 | Wishlist | Simpan Atlas Dunia → 1 dari 30 | ✅ LULUS | [TC16](screenshots/TC16_wishlist.png) |
| TC-17 | Ulasan (F1) | Beri 5 bintang + komentar | ✅ LULUS | [TC17](screenshots/TC17_ulasan.png) |
| TC-18 | Reservasi (F3) | Antre buku stok 0 (BK-018) | ✅ LULUS | [TC18](screenshots/TC18_reservasi_anggota.png) |
| TC-19 | Kontrol akses | Anggota buka `/analitik` → dialihkan | ✅ LULUS | [TC19](screenshots/TC19_akses_role.png) |
| TC-20 | Pengumuman (F5) | Publikasikan pengumuman aktif | ✅ LULUS | [TC20](screenshots/TC20_pengumuman.png) |
| TC-21 | Notifikasi (F5) | Badge "Belum dibaca (1)" & isi notifikasi | ✅ LULUS | [TC21](screenshots/TC21_notifikasi.png) |
| TC-22 | Moderasi (F1) | Sembunyikan ulasan → status berubah | ✅ LULUS | [TC22](screenshots/TC22_moderasi_ulasan.png) |
| TC-23 | Reservasi admin (F3) | Antrean tampil di panel staf | ✅ LULUS | [TC23](screenshots/TC23_reservasi_admin.png) |
| TC-24 | Backup (F6) | Buat backup .sql → status Sukses | ✅ LULUS | [TC24](screenshots/TC24_backup.png) |
| TC-25 | Laporan CSV | `/laporan/csv` → 200, `text/csv`, attachment | ✅ LULUS | [TC25](screenshots/TC25_laporan.png) |
| TC-26 | E-book reader (F4) | `/ebook/baca/1` memuat reader PDF | ✅ LULUS | [TC26](screenshots/TC26_ebook_baca.png) |
| TC-27 | Keamanan input | Query `' OR 1=1 --` tidak menimbulkan error SQL | ✅ LULUS | [TC27](screenshots/TC27_sql_injection.png) |
| TC-28 | Logout | Sesi berakhir, kembali ke halaman login | ✅ LULUS | [TC28](screenshots/TC28_logout.png) |

---

## 4. Detail kasus uji

### A. Katalog & pencarian publik

#### TC-01 — E-Catalog menampilkan daftar buku
- **Langkah:** Buka `http://127.0.0.1:8000/` tanpa login.
- **Ekspektasi:** Halaman memuat katalog, 18 judul, dan 6 filter kategori.
- **Aktual:** Tampil "18 buku ditemukan", 6 kategori (Buku Pelajaran, Fiksi & Novel, Referensi, Sains, Sosial & Humaniora, Teknologi & Komputer), kartu buku beserta stok.
- **Status:** ✅ LULUS — <a href="screenshots/TC01_katalog.png"><img src="screenshots/TC01_katalog.png" width="360" alt="Bukti TC-01"></a>

#### TC-02 — Pencarian judul
- **Langkah:** Isi kolom "Cari buku" dengan `Basis Data`, klik **Cari**.
- **Ekspektasi:** Hanya buku yang relevan yang tampil.
- **Aktual:** URL menjadi `?q=Basis+Data`, teks "1 buku ditemukan", kartu "Basis Data dengan MySQL" (BK-010).
- **Status:** ✅ LULUS — <a href="screenshots/TC02_pencarian.png"><img src="screenshots/TC02_pencarian.png" width="360" alt="Bukti TC-02"></a>

#### TC-03 — Filter kategori
- **Langkah:** Kembali ke katalog, klik chip kategori **Sains (4)**.
- **Ekspektasi:** Hanya 4 buku Sains yang ditampilkan.
- **Aktual:** URL `?kategori=2`, teks "4 buku ditemukan".
- **Status:** ✅ LULUS — <a href="screenshots/TC03_filter_kategori.png"><img src="screenshots/TC03_filter_kategori.png" width="360" alt="Bukti TC-03"></a>

#### TC-04 — Halaman detail buku publik
- **Langkah:** Buka `/buku/BK-001`.
- **Ekspektasi:** Detail buku (judul, penulis, kode, penerbit, tahun, stok, sinopsis) dan bagian rating/ulasan tampil.
- **Aktual:** "Laskar Pelangi", kode BK-001, stok 4 dari 5, serta blok "Rating & Ulasan" tersedia.
- **Status:** ✅ LULUS — <a href="screenshots/TC04_detail_publik.png"><img src="screenshots/TC04_detail_publik.png" width="360" alt="Bukti TC-04"></a>

### B. Autentikasi

#### TC-05 — Login dengan kredensial salah (negatif)
- **Langkah:** Buka `/login`, isi `admin` / `salahpassword`, klik **Masuk**.
- **Ekspektasi:** Login ditolak dengan pesan yang jelas, pengguna tetap di halaman login.
- **Aktual:** Alert "Username atau password salah.", URL tetap `/login`.
- **Status:** ✅ LULUS — <a href="screenshots/TC05_login_gagal.png"><img src="screenshots/TC05_login_gagal.png" width="360" alt="Bukti TC-05"></a>

#### TC-06 — Login superadmin
- **Langkah:** Isi `superadmin` / `superadmin123`, klik **Masuk**.
- **Ekspektasi:** Dialihkan ke dashboard dengan menu lengkap.
- **Aktual:** Redirect ke `/dashboard`, muncul "Selamat malam, Super" dan seluruh menu (Data Buku, Analitik, Backup, dll.).
- **Status:** ✅ LULUS — <a href="screenshots/TC06_login_sukses.png"><img src="screenshots/TC06_login_sukses.png" width="360" alt="Bukti TC-06"></a>

### C. Master data

#### TC-07 — Tambah buku
- **Langkah:** Data Buku → **+ Tambah Buku** → isi BK-019, judul "Buku Uji Blackbox", penulis, kategori Teknologi & Komputer, tahun 2026, stok 5 → **Simpan**.
- **Ekspektasi:** Buku baru muncul di tabel Data Buku.
- **Aktual:** Baris "Buku Uji Blackbox · BK-019", stok `5 / 5` tampil sebagai baris pertama.
- **Status:** ✅ LULUS — <a href="screenshots/TC07_tambah_buku.png"><img src="screenshots/TC07_tambah_buku.png" width="360" alt="Bukti TC-07"></a>

#### TC-08 — Ubah buku
- **Langkah:** Baris BK-019 → **Edit** → ubah judul menjadi "Buku Uji Blackbox (Hasil Edit)" → **Simpan**.
- **Ekspektasi:** Perubahan tersimpan dan terlihat di daftar.
- **Aktual:** Baris menampilkan judul baru; data lain tetap.
- **Status:** ✅ LULUS — <a href="screenshots/TC08_edit_buku.png"><img src="screenshots/TC08_edit_buku.png" width="360" alt="Bukti TC-08"></a>

#### TC-09 — Hapus buku
- **Langkah:** Baris BK-019 → **Hapus** → konfirmasi "Ya, hapus" pada modal konfirmasi.
- **Ekspektasi:** Buku terhapus dan tidak muncul lagi.
- **Aktual:** Modal konfirmasi berisi nama buku; setelah dikonfirmasi, baris BK-019 hilang dari tabel.
- **Status:** ✅ LULUS — <a href="screenshots/TC09_hapus_buku.png"><img src="screenshots/TC09_hapus_buku.png" width="360" alt="Bukti TC-09"></a>

#### TC-10 — Tambah kategori & rak
- **Langkah:** Kategori & Rak → **+ Tambah Kategori** → isi "Kategori Uji QA", kode rak `Z`, keterangan → **Simpan**.
- **Ekspektasi:** Kategori baru muncul di tabel dan dapat dipakai sebagai filter.
- **Aktual:** Baris "Rak Z · Kategori Uji QA" tampil; chip "Kategori Uji QA (0)" juga muncul di E-Catalog.
- **Status:** ✅ LULUS — <a href="screenshots/TC10_kategori.png"><img src="screenshots/TC10_kategori.png" width="360" alt="Bukti TC-10"></a>

### D. Sirkulasi & laporan

#### TC-11 — Peminjaman baru
- **Langkah:** Sirkulasi → cari anggota "Bunga" → pilih "Bunga Lestari (2425002)"; cari buku `BK-001` → pilih "Laskar Pelangi"; **Simpan Peminjaman**.
- **Ekspektasi:** Transaksi dibuat, stok buku berkurang 1, jatuh tempo dihitung otomatis.
- **Aktual:** Transaksi baru id 16 (`dipinjam`, jatuh tempo 6 Des 2026) tampil di "Pinjaman aktif"; stok BK-001 turun 4 → 3.
- **Status:** ✅ LULUS — <a href="screenshots/TC11_sirkulasi_pinjam.png"><img src="screenshots/TC11_sirkulasi_pinjam.png" width="360" alt="Bukti TC-11"></a>

#### TC-12 — Dashboard analitik (F2)
- **Langkah:** Analitik → ubah Periode menjadi **Mingguan** → **Terapkan**.
- **Ekspektasi:** KPI dan grafik diperbarui sesuai periode tanpa reload penuh.
- **Aktual:** KPI berubah (Total buku 18, Anggota aktif 6, Tersedia 74, Dipinjam 6, Dikembalikan 10, Terlambat 3), sumbu tren menjadi `2026-W38 … W48`, distribusi kategori dan top 5 tampil.
- **Status:** ✅ LULUS — <a href="screenshots/TC12_analitik.png"><img src="screenshots/TC12_analitik.png" width="360" alt="Bukti TC-12"></a>

#### TC-25 — Ekspor laporan CSV
- **Langkah:** Laporan → **⬇ Ekspor CSV**; respons juga diverifikasi langsung pada `/laporan/csv?dari=2026-09-01&sampai=2026-11-29`.
- **Ekspektasi:** Berkas CSV terunduh dengan header Indonesia dan BOM UTF-8.
- **Aktual:** HTTP **200**, `Content-Type: text/csv; charset=utf-8`, `Content-Disposition: attachment; filename="laporan-sirkulasi-2026-09-01-sd-2026-11-29.csv"`. Respons memuat 17 baris (1 header + 16 transaksi). Halaman laporan menampilkan 16 transaksi, 10 kembali, 6 dipinjam.
- **Status:** ✅ LULUS — <a href="screenshots/TC25_laporan.png"><img src="screenshots/TC25_laporan.png" width="360" alt="Bukti TC-25"></a>

### E. Delapan fitur baru & layanan anggota

#### TC-13 — Inventori lanjutan (F8)
- **Langkah:** Inventori → **Sesuaikan** pada BK-016 → jenis `rusak`, jumlah 1, keterangan → **Simpan**.
- **Ekspektasi:** Ringkasan kondisi eksemplar berubah dan penyesuaian tercatat.
- **Aktual:** Ringkasan "Rusak 1", "Tersedia 73"; baris BK-016 menunjukkan 1 rusak.
- **Status:** ✅ LULUS — <a href="screenshots/TC13_inventori.png"><img src="screenshots/TC13_inventori.png" width="360" alt="Bukti TC-13"></a>

#### TC-14 — Unggah e-book (F4)
- **Langkah:** Kelola E-Book → **+ Tambah E-Book** → isi EB-001 "Panduan Blackbox Testing", kategori Teknologi & Komputer, unggah PDF 2,1 MB → **Simpan**.
- **Ekspektasi:** E-book tersimpan di luar docroot dan tampil di daftar admin.
- **Aktual:** Baris "EB-001 · Panduan Blackbox Testing · 2.1 MB" muncul.
- **Status:** ✅ LULUS — <a href="screenshots/TC14_ebook_unggah.png"><img src="screenshots/TC14_ebook_unggah.png" width="360" alt="Bukti TC-14"></a>

#### TC-26 — Membaca e-book (F4)
- **Langkah:** Login `siswa1` → E-Book → Detail → **Baca Sekarang**.
- **Ekspektasi:** Reader PDF tampil tanpa mengunduh berkas mentah.
- **Aktual:** Halaman "PEMBACA E-BOOK" memuat iframe `/ebook/stream/1` dengan judul "Pembaca PDF: Panduan Blackbox Testing".
- **Status:** ✅ LULUS — <a href="screenshots/TC26_ebook_baca.png"><img src="screenshots/TC26_ebook_baca.png" width="360" alt="Bukti TC-26"></a>

#### TC-15 — Rekomendasi personal (F7)
- **Langkah:** Login `siswa1` → **Rekomendasi**.
- **Ekspektasi:** Lima bagian rekomendasi muncul dengan alasan, tanpa AI eksternal.
- **Aktual:** "Direkomendasikan untuk Anda" berisi 4 buku, "Populer di Perpustakaan" 6 buku, bagian rating tertinggi/mirip/terbaru tersedia; setiap kartu memuat alasan.
- **Status:** ✅ LULUS — <a href="screenshots/TC15_rekomendasi.png"><img src="screenshots/TC15_rekomendasi.png" width="360" alt="Bukti TC-15"></a>

#### TC-16 — Wishlist
- **Langkah:** E-Catalog → buka kartu "Atlas Dunia" → **Simpan ke Wishlist** → buka menu Wishlist.
- **Ekspektasi:** Buku masuk daftar wishlist anggota, batas 30.
- **Aktual:** "Terisi 1 dari 30 buku", baris "Atlas Dunia · BK-016" tampil dengan tombol ajukan/hapus.
- **Status:** ✅ LULUS — <a href="screenshots/TC16_wishlist.png"><img src="screenshots/TC16_wishlist.png" width="360" alt="Bukti TC-16"></a>

#### TC-17 — Rating & ulasan (F1)
- **Langkah:** `/buku/BK-001` → klik bintang ke-5 → isi komentar → **Kirim Ulasan**.
- **Ekspektasi:** Rating tersimpan, rata-rata dan daftar ulasan diperbarui.
- **Aktual:** "★ 5 · 1 ulasan", tombol berubah menjadi "Perbarui Ulasan", komentar Aditya Pratama tampil.
- **Status:** ✅ LULUS — <a href="screenshots/TC17_ulasan.png"><img src="screenshots/TC17_ulasan.png" width="360" alt="Bukti TC-17"></a>

#### TC-18 — Reservasi buku stok habis (F3)
- **Langkah:** Siapkan BK-018 stok 0 → E-Catalog → detail "Filosofi Teras" → **Reservasi Buku** → menu **Reservasi Saya**.
- **Ekspektasi:** Anggota masuk antrean FCFS dan dapat membatalkan.
- **Aktual:** "Filosofi Teras BK-018 · Menunggu antrean #1 · 29 Nov 2026" dengan tombol **Batalkan**.
- **Status:** ✅ LULUS — <a href="screenshots/TC18_reservasi_anggota.png"><img src="screenshots/TC18_reservasi_anggota.png" width="360" alt="Bukti TC-18"></a>

#### TC-20 — Pengumuman (F5)
- **Langkah:** Superadmin → **Pengumuman** → isi judul & isi → **Publikasikan**.
- **Ekspektasi:** Pengumuman aktif tampil di daftar dan memicu notifikasi.
- **Aktual:** "Pengumuman Blackbox Testing · Aktif · 29 Nov 2026" tampil beserta isinya.
- **Status:** ✅ LULUS — <a href="screenshots/TC20_pengumuman.png"><img src="screenshots/TC20_pengumuman.png" width="360" alt="Bukti TC-20"></a>

#### TC-21 — Notifikasi in-app (F5)
- **Langkah:** Buka menu **Notifikasi**.
- **Ekspektasi:** Notifikasi pengumuman muncul sebagai belum dibaca.
- **Aktual:** "Belum dibaca (1)" dan kartu "Pengumuman Blackbox Testing · Baru" dengan tombol "Tandai dibaca"/"Hapus".
- **Status:** ✅ LULUS — <a href="screenshots/TC21_notifikasi.png"><img src="screenshots/TC21_notifikasi.png" width="360" alt="Bukti TC-21"></a>

#### TC-22 — Moderasi ulasan (F1)
- **Langkah:** Superadmin → **Ulasan & Rating** → **Sembunyikan** pada ulasan BK-001.
- **Ekspektasi:** Status berubah menjadi disembunyikan; tombol aksi berubah menjadi **Tampilkan**.
- **Aktual:** Status "disembunyikan" tampil; tombol "Tampilkan" tersedia, riwayat ulasan tidak hilang.
- **Status:** ✅ LULUS — <a href="screenshots/TC22_moderasi_ulasan.png"><img src="screenshots/TC22_moderasi_ulasan.png" width="360" alt="Bukti TC-22"></a>

#### TC-23 — Panel reservasi staf (F3)
- **Langkah:** Superadmin → **Reservasi Buku** (admin).
- **Ekspektasi:** Antrean anggota tampil dengan status dan aksi staf.
- **Aktual:** Baris "Aditya Pratama · Filosofi Teras BK-018 · Menunggu" dengan aksi **Kedaluwarsa**.
- **Status:** ✅ LULUS — <a href="screenshots/TC23_reservasi_admin.png"><img src="screenshots/TC23_reservasi_admin.png" width="360" alt="Bukti TC-23"></a>

#### TC-24 — Backup database (F6)
- **Langkah:** Superadmin → **Backup & Restore** → **Buat Backup Sekarang**.
- **Ekspektasi:** Berkas .sql dibuat, tercatat dengan status sukses, dapat diunduh.
- **Aktual:** "Riwayat backup 1 berkas", `backup-20261129-220647-b14567.sql` (27,4 KB), status **Sukses**, aksi Unduh/Hapus/Restore tersedia.
- **Status:** ✅ LULUS — <a href="screenshots/TC24_backup.png"><img src="screenshots/TC24_backup.png" width="360" alt="Bukti TC-24"></a>

### F. Keamanan & sesi

#### TC-19 — Kontrol akses berbasis role
- **Langkah:** Login sebagai `siswa1` → buka URL langsung `/analitik` (route khusus staf).
- **Ekspektasi:** Anggota tidak dapat mengakses halaman staf.
- **Aktual:** Router mengalihkan ke `/dashboard` dengan menu anggota (Pinjaman Saya, Wishlist, E-Book, Rekomendasi, Reservasi Saya).
- **Status:** ✅ LULUS — <a href="screenshots/TC19_akses_role.png"><img src="screenshots/TC19_akses_role.png" width="360" alt="Bukti TC-19"></a>

#### TC-27 — Input SQL injection pada pencarian
- **Langkah:** Buka `/?q=%27%20OR%201%3D1%20--` (yaitu `' OR 1=1 --`).
- **Ekspektasi:** Aplikasi tidak menampilkan error SQL dan tidak membypass filter.
- **Aktual:** Halaman katalog normal, "Tidak ada hasil — Buku tidak ditemukan", tanpa `Fatal error`, `Warning`, atau pesan SQL.
- **Status:** ✅ LULUS — <a href="screenshots/TC27_sql_injection.png"><img src="screenshots/TC27_sql_injection.png" width="360" alt="Bukti TC-27"></a>

#### TC-28 — Logout
- **Langkah:** Dari dashboard anggota, klik **Keluar**.
- **Ekspektasi:** Sesi berakhir dan pengguna kembali ke halaman login.
- **Aktual:** Redirect ke `/login`; menu dashboard tidak lagi dapat diakses tanpa login.
- **Status:** ✅ LULUS — <a href="screenshots/TC28_logout.png"><img src="screenshots/TC28_logout.png" width="360" alt="Bukti TC-28"></a>

---

## 5. Temuan & catatan

| # | Catatan | Dampak | Tindakan |
|---|---|---|---|
| 1 | Seluruh kasus uji lulus; tidak ditemukan defek fungsional pada alur yang diuji. | — | — |
| 2 | Mutasi data (buku uji, kategori, transaksi, e-book, pengumuman, backup, reservasi, ulasan) hanya berada di `perpustakaan_test`. | Tidak ada dampak pada produksi. | DB uji dapat dihapus/dibuat ulang kapan saja. |
| 3 | Browser menyimpan autofill kredensial lain sehingga kolom login kadang terisi otomatis; pengujian mengisi ulang nilai secara eksplisit sebelum submit. | Hanya artefak lingkungan uji, bukan defek aplikasi. | Gunakan profil browser bersih untuk pengujian berikutnya. |
| 4 | Konfirmasi penghapusan memakai modal kustom (`Ya, hapus`), bukan `window.confirm` bawaan. | Perilaku sesuai desain; perlu perhatian pada otomasi UI. | Skenario otomasi harus menunggu modal dan mengklik tombol konfirmasi. |
| 5 | Ekspor CSV menghasilkan unduhan sehingga navigasi browser mencatat `net::ERR_ABORTED`; respons HTTP tetap **200** dengan header attachment yang benar. | Bukan kegagalan fungsi. | Verifikasi ekspor melalui header respons, bukan status navigasi. |

---

## 6. Kesimpulan

Berdasarkan 28 skenario black-box yang dijalankan pada 29 November 2026, sistem **memenuhi ekspektasi fungsional untuk seluruh area yang diuji**, dengan tingkat kelulusan **100%**. Alur kritis — autentikasi, peminjaman yang mengubah stok, antrean reservasi, pelaporan, backup, dan moderasi konten — berperilaku konsisten. Kontrol akses role dan sanitasi input dasar juga bekerja sebagaimana mestinya.

**Rekomendasi sebelum produksi:**
1. Hapus kotak "Akun demo" pada halaman login dan ganti seluruh password default.
2. Pastikan `DB_NAME` dan kredensial SMTP/Pengaturan Notifikasi disesuaikan dengan lingkungan produksi.
3. Jalankan regression suite otomatis (`tests/*_contract.test.mjs` dan `tests/*WorkflowTest.php`) sebagai pelengkap pengujian manual ini.
4. Simpan arsip screenshot dan laporan ini sebagai bukti penerimaan (acceptance evidence).

