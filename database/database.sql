-- =====================================================================
--  DATABASE: perpustakaan_sekolah
--  Sistem Manajemen Perpustakaan & E-Catalog Buku Digital
--  Import via phpMyAdmin atau: mysql -u root < database.sql
-- =====================================================================
CREATE DATABASE IF NOT EXISTS perpustakaan_sekolah
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan_sekolah;

-- Aman untuk data yang sudah ada: skrip ini tidak pernah menghapus tabel.
-- Untuk instalasi baru, tabel dibuat di bawah. Untuk instalasi lama, bagian
-- migrasi di akhir menambahkan kolom dan tabel workflow anggota.

-- 1. USERS (akun login: superadmin, admin/petugas, anggota) -----------
CREATE TABLE IF NOT EXISTS users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,                -- hasil password_hash()
  role        ENUM('superadmin','admin','anggota') NOT NULL,
  status      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. KATEGORI / RAK ----------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_kategori  VARCHAR(80) NOT NULL UNIQUE,
  kode_rak       VARCHAR(10) NOT NULL,
  keterangan     VARCHAR(200) NULL
) ENGINE=InnoDB;

-- 3. BUKU ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS buku (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_buku   VARCHAR(20)  NOT NULL UNIQUE,
  judul       VARCHAR(200) NOT NULL,
  penulis     VARCHAR(120) NOT NULL,
  penerbit    VARCHAR(120) NULL,
  tahun       SMALLINT UNSIGNED NULL,
  kategori_id INT UNSIGNED NOT NULL,
  stok_total  INT UNSIGNED NOT NULL DEFAULT 1,
  stok        INT UNSIGNED NOT NULL DEFAULT 1,      -- stok tersedia (auto update)
  deskripsi   TEXT NULL,
  cover       VARCHAR(40) NULL,                     -- nama file di public/uploads/covers/
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_buku_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_judul (judul)
) ENGINE=InnoDB;

-- 4. ANGGOTA (siswa) ----------------------------------------------------
CREATE TABLE IF NOT EXISTS anggota (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NOT NULL UNIQUE,
  nis       VARCHAR(20)  NOT NULL UNIQUE,
  nama      VARCHAR(100) NOT NULL,
  kelas     VARCHAR(30)  NOT NULL,
  telepon   VARCHAR(20)  NULL,
  status    ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  CONSTRAINT fk_anggota_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. PEMINJAMAN (transaksi sirkulasi) ----------------------------------
CREATE TABLE IF NOT EXISTS peminjaman (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi   VARCHAR(30) NOT NULL UNIQUE,
  anggota_id       INT UNSIGNED NOT NULL,
  buku_id          INT UNSIGNED NOT NULL,
  petugas_id       INT UNSIGNED NOT NULL,
  tgl_pinjam       DATE NOT NULL,
  tgl_jatuh_tempo  DATE NOT NULL,
  tgl_kembali      DATE NULL,
  status           ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
  hari_telat       INT UNSIGNED NOT NULL DEFAULT 0,
  denda            INT UNSIGNED NOT NULL DEFAULT 0,
  status_denda     ENUM('tidak_ada','belum_bayar','lunas') NOT NULL DEFAULT 'tidak_ada',
  perpanjangan     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  catatan          VARCHAR(200) NULL,
  CONSTRAINT fk_pinjam_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_buku    FOREIGN KEY (buku_id)    REFERENCES buku(id)    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (petugas_id) REFERENCES users(id)   ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_status (status),
  INDEX idx_tgl_pinjam (tgl_pinjam)
) ENGINE=InnoDB;

-- 6. PENGATURAN (diatur Superadmin) ------------------------------------
CREATE TABLE IF NOT EXISTS pengaturan (
  kunci  VARCHAR(50) PRIMARY KEY,
  nilai  VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

-- 7. LOG AKTIVITAS ------------------------------------------------------
CREATE TABLE IF NOT EXISTS log_aktivitas (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NULL,
  aksi      VARCHAR(60)  NOT NULL,
  detail    VARCHAR(255) NULL,
  ip        VARCHAR(45)  NULL,
  waktu     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
--  DATA SAMPEL
--  Akun demo:  superadmin / superadmin123
--              admin      / admin123
--              siswa1..6  / siswa123
-- =====================================================================
INSERT IGNORE INTO users (id, nama, username, password, role) VALUES
 (1, 'Super Administrator', 'superadmin', '$2y$10$e4/abmuZB780TOCGf7Ops.05Xspgp3FhOyN67VyIkS.auYZp/n.Dy', 'superadmin'),
 (2, 'Bu Rina (Petugas Perpustakaan)', 'admin', '$2y$10$agF4KA/K2k7WUtgWWsR6VunjOQqsBZKSm05s7hM3pYjqZb3egI2OK', 'admin'),
 (3, 'Aditya Pratama',  'siswa1', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota'),
 (4, 'Bunga Lestari',   'siswa2', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota'),
 (5, 'Citra Dewi',      'siswa3', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota'),
 (6, 'Dimas Saputra',   'siswa4', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota'),
 (7, 'Eka Nur Hidayah', 'siswa5', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota'),
 (8, 'Fajar Ramadhan',  'siswa6', '$2y$10$ZdxzyMdbZVMcJOCrlpympuFIrNkRrIQxE1HfEsxhNge6pdljRHPHq', 'anggota');

INSERT IGNORE INTO anggota (id, user_id, nis, nama, kelas, telepon, status) VALUES
 (1, 3, '2425001', 'Aditya Pratama',  'XI PPLG 1', '081200000001', 'aktif'),
 (2, 4, '2425002', 'Bunga Lestari',   'XI PPLG 1', '081200000002', 'aktif'),
 (3, 5, '2425003', 'Citra Dewi',      'XI PPLG 2', '081200000003', 'aktif'),
 (4, 6, '2425004', 'Dimas Saputra',   'XI PPLG 2', '081200000004', 'aktif'),
 (5, 7, '2425005', 'Eka Nur Hidayah', 'X PPLG 1',  '081200000005', 'aktif'),
 (6, 8, '2425006', 'Fajar Ramadhan',  'X PPLG 2',  '081200000006', 'aktif');

INSERT IGNORE INTO kategori (id, nama_kategori, kode_rak, keterangan) VALUES
 (1, 'Fiksi & Novel',        'A', 'Novel dan karya sastra'),
 (2, 'Sains',                'B', 'Fisika, Kimia, Biologi'),
 (3, 'Teknologi & Komputer', 'C', 'Pemrograman, jaringan, basis data'),
 (4, 'Sosial & Humaniora',   'D', 'Sejarah, ekonomi, filsafat'),
 (5, 'Buku Pelajaran',       'E', 'Buku paket kurikulum'),
 (6, 'Referensi',            'F', 'Kamus, atlas, ensiklopedia');

INSERT IGNORE INTO buku (id, kode_buku, judul, penulis, penerbit, tahun, kategori_id, stok_total, stok, deskripsi) VALUES
 (1,  'BK-001', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 1, 5, 5, 'Kisah persahabatan sepuluh anak di Belitung yang berjuang mendapatkan pendidikan.'),
 (2,  'BK-002', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 1, 3, 3, 'Novel sejarah tentang Minke di masa kolonial Hindia Belanda.'),
 (3,  'BK-003', 'Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia', 2009, 1, 4, 4, 'Perjalanan enam santri dengan semangat "man jadda wajada".'),
 (4,  'BK-004', 'Fisika Dasar untuk SMA', 'Marthen Kanginan', 'Erlangga', 2019, 2, 6, 6, 'Buku pegangan fisika tingkat SMA/SMK.'),
 (5,  'BK-005', 'Kimia Kelas XI', 'Unggul Sudarmo', 'Erlangga', 2020, 2, 5, 5, 'Materi kimia kelas XI lengkap dengan latihan soal.'),
 (6,  'BK-006', 'Biologi untuk SMA/MA', 'Irnaningtyas', 'Erlangga', 2021, 2, 4, 4, 'Pengantar biologi dengan ilustrasi berwarna.'),
 (7,  'BK-007', 'Pemrograman Web dengan PHP dan MySQL', 'Abdul Kadir', 'Andi', 2018, 3, 4, 4, 'Panduan membuat aplikasi web dinamis dengan PHP dan MySQL.'),
 (8,  'BK-008', 'Dasar-Dasar HTML5 dan CSS3', 'Jubilee Enterprise', 'Elex Media Komputindo', 2019, 3, 3, 3, 'Belajar membuat halaman web responsif dari nol.'),
 (9,  'BK-009', 'JavaScript untuk Pemula', 'Rohi Abdulloh', 'Elex Media Komputindo', 2018, 3, 3, 3, 'Dasar JavaScript, DOM, event, dan AJAX.'),
 (10, 'BK-010', 'Basis Data dengan MySQL', 'Rosa A.S.', 'Informatika', 2018, 3, 3, 3, 'Perancangan ERD, normalisasi, dan query SQL.'),
 (11, 'BK-011', 'Sejarah Indonesia Kelas XI', 'Kemendikbud', 'Kemendikbud', 2017, 4, 8, 8, 'Buku paket sejarah Indonesia.'),
 (12, 'BK-012', 'Ekonomi Kelas XI', 'Alam S.', 'Esis', 2020, 4, 5, 5, 'Pengantar ekonomi untuk SMA/SMK.'),
 (13, 'BK-013', 'Matematika Wajib Kelas XI', 'Sri Kurnianingsih', 'Erlangga', 2020, 5, 10, 10, 'Buku paket matematika wajib kelas XI.'),
 (14, 'BK-014', 'Bahasa Indonesia Kelas XI', 'Kemendikbud', 'Kemendikbud', 2017, 5, 8, 8, 'Buku paket bahasa Indonesia.'),
 (15, 'BK-015', 'Kamus Besar Bahasa Indonesia', 'Tim Penyusun', 'Balai Pustaka', 2016, 6, 2, 2, 'Kamus rujukan bahasa Indonesia.'),
 (16, 'BK-016', 'Atlas Dunia', 'Tim Penyusun', 'Intan Pariwara', 2018, 6, 2, 2, 'Atlas lengkap peta dunia dan Indonesia.'),
 (17, 'BK-017', 'Ensiklopedia Sains Populer', 'Tim Penyusun', 'Gramedia', 2015, 2, 2, 2, 'Ensiklopedia sains bergambar untuk pelajar.'),
 (18, 'BK-018', 'Filosofi Teras', 'Henry Manampiring', 'Kompas', 2018, 4, 3, 3, 'Pengantar filsafat Stoa untuk kehidupan modern.');

-- Transaksi sampel (tanggal relatif terhadap hari ini agar demo denda selalu hidup)
INSERT IGNORE INTO peminjaman (kode_transaksi, anggota_id, buku_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status, hari_telat, denda, status_denda) VALUES
 ('TRX-S0001', 1, 1,  2, CURDATE() + INTERVAL -75 DAY, CURDATE() + INTERVAL -68 DAY, CURDATE() + INTERVAL -70 DAY, 'dikembalikan', 0, 0,    'tidak_ada'),
 ('TRX-S0002', 2, 3,  2, CURDATE() + INTERVAL -70 DAY, CURDATE() + INTERVAL -63 DAY, CURDATE() + INTERVAL -55 DAY, 'dikembalikan', 8, 4000, 'lunas'),
 ('TRX-S0003', 3, 5,  2, CURDATE() + INTERVAL -50 DAY, CURDATE() + INTERVAL -43 DAY, CURDATE() + INTERVAL -44 DAY, 'dikembalikan', 0, 0,    'tidak_ada'),
 ('TRX-S0004', 1, 7,  2, CURDATE() + INTERVAL -45 DAY, CURDATE() + INTERVAL -38 DAY, CURDATE() + INTERVAL -30 DAY, 'dikembalikan', 8, 4000, 'lunas'),
 ('TRX-S0005', 4, 2,  2, CURDATE() + INTERVAL -40 DAY, CURDATE() + INTERVAL -33 DAY, CURDATE() + INTERVAL -33 DAY, 'dikembalikan', 0, 0,    'tidak_ada'),
 ('TRX-S0006', 5, 9,  2, CURDATE() + INTERVAL -35 DAY, CURDATE() + INTERVAL -28 DAY, CURDATE() + INTERVAL -24 DAY, 'dikembalikan', 4, 2000, 'lunas'),
 ('TRX-S0007', 2, 11, 2, CURDATE() + INTERVAL -28 DAY, CURDATE() + INTERVAL -21 DAY, CURDATE() + INTERVAL -20 DAY, 'dikembalikan', 0, 0,    'tidak_ada'),
 ('TRX-S0008', 6, 4,  2, CURDATE() + INTERVAL -25 DAY, CURDATE() + INTERVAL -18 DAY, CURDATE() + INTERVAL -10 DAY, 'dikembalikan', 8, 4000, 'belum_bayar'),
 ('TRX-S0009', 3, 13, 2, CURDATE() + INTERVAL -20 DAY, CURDATE() + INTERVAL -13 DAY, CURDATE() + INTERVAL -14 DAY, 'dikembalikan', 0, 0,    'tidak_ada'),
 ('TRX-S0010', 4, 6,  2, CURDATE() + INTERVAL -18 DAY, CURDATE() + INTERVAL -11 DAY, CURDATE() + INTERVAL -9 DAY,  'dikembalikan', 2, 1000, 'lunas');

INSERT IGNORE INTO peminjaman (kode_transaksi, anggota_id, buku_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, status) VALUES
 ('TRX-S0011', 1, 8,  2, CURDATE() + INTERVAL -5 DAY,  CURDATE() + INTERVAL 2 DAY,  'dipinjam'),
 ('TRX-S0012', 2, 10, 2, CURDATE() + INTERVAL -10 DAY, CURDATE() + INTERVAL -3 DAY, 'dipinjam'),
 ('TRX-S0013', 5, 12, 2, CURDATE() + INTERVAL -16 DAY, CURDATE() + INTERVAL -9 DAY, 'dipinjam'),
 ('TRX-S0014', 6, 1,  2, CURDATE() + INTERVAL -2 DAY,  CURDATE() + INTERVAL 5 DAY,  'dipinjam'),
 ('TRX-S0015', 3, 14, 2, CURDATE() + INTERVAL -9 DAY,  CURDATE() + INTERVAL -2 DAY, 'dipinjam');

-- Sinkronkan stok tersedia = stok_total - pinjaman aktif
UPDATE buku b SET b.stok = b.stok_total -
  (SELECT COUNT(*) FROM peminjaman p WHERE p.buku_id = b.id AND p.status = 'dipinjam');

INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
 ('nama_sekolah',   'SMK Negeri 1 Contoh'),
 ('nama_perpus',    'Perpustakaan Digital'),
 ('denda_per_hari', '1000'),
 ('lama_pinjam',    '7'),
 ('maks_pinjam',    '3'),
 ('maks_perpanjang','1');

INSERT IGNORE INTO log_aktivitas (user_id, aksi, detail, ip) VALUES
 (1, 'setup', 'Database awal dibuat', '127.0.0.1');

-- =====================================================================
-- MIGRASI AMAN: peminjaman mandiri anggota (MySQL 8 / MariaDB modern)
-- Jalankan bagian ini pada database aplikasi yang sudah digunakan.
-- ADD COLUMN IF NOT EXISTS menjaga data transaksi yang telah ada.
-- =====================================================================
ALTER TABLE peminjaman
  MODIFY petugas_id INT UNSIGNED NULL,
  MODIFY status ENUM('menunggu','dipinjam','menunggu_pengembalian','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  ADD COLUMN IF NOT EXISTS tgl_pengajuan DATETIME NULL AFTER petugas_id,
  ADD COLUMN IF NOT EXISTS tgl_disetujui DATETIME NULL AFTER tgl_pengajuan,
  ADD COLUMN IF NOT EXISTS tgl_ditolak DATETIME NULL AFTER tgl_disetujui,
  ADD COLUMN IF NOT EXISTS alasan_penolakan VARCHAR(200) NULL AFTER tgl_ditolak,
  ADD COLUMN IF NOT EXISTS tgl_pengajuan_kembali DATETIME NULL AFTER alasan_penolakan,
  ADD COLUMN IF NOT EXISTS tgl_dikonfirmasi_kembali DATETIME NULL AFTER tgl_pengajuan_kembali,
  ADD INDEX IF NOT EXISTS idx_peminjaman_status_anggota (status, anggota_id);

CREATE TABLE IF NOT EXISTS notifikasi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  jenis ENUM('pengajuan_peminjaman','peminjaman_disetujui','peminjaman_ditolak','pengingat_jatuh_tempo','keterlambatan','pengajuan_pengembalian','pengembalian_dikonfirmasi') NOT NULL,
  judul VARCHAR(120) NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  url VARCHAR(160) NULL,
  dibaca_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_notifikasi_user_baca (user_id, dibaca_at, created_at)
) ENGINE=InnoDB;

INSERT INTO pengaturan (kunci, nilai) VALUES ('denda_per_hari', '1000')
ON DUPLICATE KEY UPDATE nilai = VALUES(nilai);

-- =====================================================================
-- MIGRASI AMAN: cover buku
-- Menambah kolom cover pada tabel buku; data buku yang ada tidak berubah.
-- =====================================================================
ALTER TABLE buku
  ADD COLUMN IF NOT EXISTS cover VARCHAR(40) NULL AFTER deskripsi;

-- =====================================================================
-- MIGRASI AMAN: wishlist peminjaman + scan QR buku
-- Hanya membuat tabel baru; data yang ada tidak berubah.
-- =====================================================================
CREATE TABLE IF NOT EXISTS wishlist (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  anggota_id INT UNSIGNED NOT NULL,
  buku_id    INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wishlist (anggota_id, buku_id),
  CONSTRAINT fk_wishlist_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_buku    FOREIGN KEY (buku_id)    REFERENCES buku(id)    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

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

-- =====================================================================
-- MIGRASI AMAN: pembatas login/registrasi + reset password
-- Hanya membuat tabel baru (CREATE TABLE IF NOT EXISTS) sehingga aman di
-- MySQL 8 maupun MariaDB dan tidak mengubah data yang sudah ada.
-- =====================================================================

-- Percobaan login & registrasi (anti brute-force, berbasis database).
-- Dicatat per IP dan per username; jendela geser dihitung saat runtime.
CREATE TABLE IF NOT EXISTS login_attempt (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip         VARCHAR(45)  NOT NULL,
  username   VARCHAR(50)  NOT NULL,
  jenis      ENUM('login','register') NOT NULL DEFAULT 'login',
  sukses     TINYINT(1)   NOT NULL DEFAULT 0,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_la_ip (ip, jenis, created_at),
  INDEX idx_la_user (username, jenis, created_at),
  INDEX idx_la_waktu (created_at)
) ENGINE=InnoDB;

-- Token reset password sekali pakai. Hanya HASH token yang disimpan
-- (SHA-256 hex), bukan token mentah. Kedaluwarsa 1 jam setelah dibuat.
CREATE TABLE IF NOT EXISTS password_reset (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pwreset_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  UNIQUE KEY uq_pwreset_token (token_hash),
  INDEX idx_pwreset_user (user_id)
) ENGINE=InnoDB;
