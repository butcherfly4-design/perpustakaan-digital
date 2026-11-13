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

/* Baseline sebelum uji: untuk membersihkan data uji di akhir (restore F6 mempertahankan id asli). */
$baseNotif      = (int) UjiDb::value('SELECT COALESCE(MAX(id),0) FROM notifikasi');
$baseNotifLog   = (int) UjiDb::value('SELECT COALESCE(MAX(id),0) FROM notifikasi_log');
$baseReservasi  = (int) UjiDb::value('SELECT COALESCE(MAX(id),0) FROM reservasi');
$basePengumuman = (int) UjiDb::value('SELECT COALESCE(MAX(id),0) FROM pengumuman');
$baseInvLog     = (int) UjiDb::value('SELECT COALESCE(MAX(id),0) FROM inventori_log');
$stok16         = (int) UjiDb::value('SELECT stok FROM buku WHERE id=16');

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
UjiDb::run('UPDATE buku SET stok=0 WHERE id=16');
Reservasi::buat(1, 16);
cek('reservasi masuk antrean', Reservasi::aktif(1, 16));
$dup = false;
try { Reservasi::buat(1, 16); } catch (RuntimeException $e) { $dup = true; }
cek('reservasi ganda ditolak', $dup);
UjiDb::run('UPDATE buku SET stok=1 WHERE id=16');
Reservasi::sweep();
$rows = Reservasi::daftarAnggota(1);
$tersedia = null;
foreach ($rows as $x) { if ((int) $x['buku_id'] === 16 && $x['status'] === 'tersedia') { $tersedia = $x; } }
cek('sweep menjadikan tersedia + expires', $tersedia !== null && $tersedia['expires_at'] !== null);
Reservasi::batal((int) $tersedia['id'], 1);
cek('batal reservasi', !Reservasi::aktif(1, 16));
UjiDb::run('UPDATE buku SET stok=2 WHERE id=16');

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
UjiDb::run("INSERT INTO peminjaman (kode_transaksi, anggota_id, buku_id, tgl_pinjam, tgl_jatuh_tempo, status) VALUES ('QA-NOTIF-1', 1, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dipinjam')");
NotifikasiService::sweep();
$awal = (int) UjiDb::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengingat_jatuh_tempo'");
NotifikasiService::sweep();
$akhir = (int) UjiDb::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengingat_jatuh_tempo'");
cek('pengingat H-1 dibuat & anti-duplikat', $awal >= 1 && $akhir === $awal);
Pengumuman::buat('QA Pengumuman', 'Isi uji', 1);
NotifikasiService::sweep();
cek('pengumuman dibroadcast', (int) UjiDb::value("SELECT COUNT(*) FROM notifikasi WHERE jenis='pengumuman'") >= 1);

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

/* Bersihkan data & berkas uji agar DB uji kembali ke seed dan test dapat dijalankan ulang. */
if (App\Core\Database::pdo()->inTransaction()) { App\Core\Database::pdo()->rollBack(); }
foreach (glob(BackupService::storageDir() . '/backup-*.sql') ?: [] as $f) { @unlink($f); }
UjiDb::run("DELETE FROM peminjaman WHERE kode_transaksi='QA-NOTIF-1'");
UjiDb::run('DELETE FROM notifikasi WHERE id > ' . $baseNotif);
UjiDb::run('DELETE FROM notifikasi_log WHERE id > ' . $baseNotifLog);
UjiDb::run('DELETE FROM reservasi WHERE id > ' . $baseReservasi);
UjiDb::run('DELETE FROM pengumuman WHERE id > ' . $basePengumuman);
UjiDb::run('DELETE FROM inventori_log WHERE id > ' . $baseInvLog);
UjiDb::run('UPDATE buku SET stok=? WHERE id=16', [$stok16]);

echo $gagal === 0 ? "\nSEMUA INTEGRATION TEST LULUS\n" : "\n$gagal TEST GAGAL\n";
exit($gagal === 0 ? 0 : 1);