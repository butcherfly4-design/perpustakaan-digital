<?php
namespace App\Models;

use App\Core\Model;

/** Query agregat dashboard analitik staf. Semua angka dari data asli. */
class Analitik extends Model
{
    public const PERIODE = ['bulanan' => '%Y-%m', 'mingguan' => '%x-W%v', 'tahunan' => '%Y'];

    public static function rentang(string $dari, string $sampai): array
    {
        if (!valid_date($dari))   $dari   = date('Y-m-01', strtotime('-6 months'));
        if (!valid_date($sampai)) $sampai = date('Y-m-d');
        if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }
        return [$dari, $sampai];
    }

    public static function kpi(string $dari, string $sampai): array
    {
        return self::one("SELECT
            (SELECT COUNT(*) FROM buku) AS buku,
            (SELECT COUNT(*) FROM anggota WHERE status='aktif') AS anggota,
            (SELECT COALESCE(SUM(stok),0) FROM buku) AS tersedia,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam') AS dipinjam,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dikembalikan' AND tgl_kembali BETWEEN ? AND ?) AS kembali,
            (SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < ?) AS terlambat",
            [$dari, $sampai, $sampai]);
    }

    public static function seri(string $dari, string $sampai, string $periode): array
    {
        $fmt = self::PERIODE[$periode] ?? self::PERIODE['bulanan'];
        $pinjam = self::all("SELECT DATE_FORMAT(tgl_pinjam, '$fmt') AS k, COUNT(*) AS n
                             FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ? GROUP BY k ORDER BY k", [$dari, $sampai]);
        $kembali = self::all("SELECT DATE_FORMAT(tgl_kembali, '$fmt') AS k, COUNT(*) AS n
                              FROM peminjaman WHERE tgl_kembali BETWEEN ? AND ? GROUP BY k ORDER BY k", [$dari, $sampai]);
        $labels = [];
        foreach (array_merge($pinjam, $kembali) as $r) { $labels[$r['k']] = true; }
        ksort($labels);
        $pMap = array_column($pinjam, 'n', 'k');
        $kMap = array_column($kembali, 'n', 'k');
        return [
            'labels'  => array_keys($labels),
            'pinjam'  => array_map(static fn ($l) => (int) ($pMap[$l] ?? 0), array_keys($labels)),
            'kembali' => array_map(static fn ($l) => (int) ($kMap[$l] ?? 0), array_keys($labels)),
        ];
    }

    public static function kategori(string $dari, string $sampai): array
    {
        return self::all("SELECT k.nama_kategori, COUNT(DISTINCT b.id) AS judul, COUNT(p.id) AS pinjam
                          FROM kategori k
                          LEFT JOIN buku b ON b.kategori_id = k.id
                          LEFT JOIN peminjaman p ON p.buku_id = b.id AND p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY k.id, k.nama_kategori ORDER BY pinjam DESC, k.nama_kategori", [$dari, $sampai]);
    }

    public static function topBuku(string $dari, string $sampai, int $limit): array
    {
        return self::all("SELECT b.judul, b.kode_buku, COUNT(p.id) AS n
                          FROM peminjaman p JOIN buku b ON b.id = p.buku_id
                          WHERE p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY b.id, b.judul, b.kode_buku ORDER BY n DESC, b.judul LIMIT " . (int) $limit, [$dari, $sampai]);
    }

    public static function topAnggota(string $dari, string $sampai, int $limit): array
    {
        return self::all("SELECT a.nama, a.kelas, COUNT(p.id) AS n
                          FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id
                          WHERE p.tgl_pinjam BETWEEN ? AND ?
                          GROUP BY a.id, a.nama, a.kelas ORDER BY n DESC, a.nama LIMIT " . (int) $limit, [$dari, $sampai]);
    }
}