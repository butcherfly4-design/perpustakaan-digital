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