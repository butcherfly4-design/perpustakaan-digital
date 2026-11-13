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