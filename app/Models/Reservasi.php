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