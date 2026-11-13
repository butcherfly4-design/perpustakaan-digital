<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Inventori: kondisi eksemplar (rusak/hilang/perawatan) + riwayat penyesuaian.
 *  Invarian: stok_total = stok + dipinjam + stok_rusak + stok_hilang + stok_perawatan. */
class Inventori extends Model
{
    public const JENIS = ['rusak', 'hilang', 'perawatan', 'perbaikan', 'ditemukan', 'penyesuaian'];

    public static function daftar(string $q, int $kat, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(b.judul LIKE ? OR b.kode_buku LIKE ? OR b.penulis LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) { $c[] = 'b.kategori_id=?'; $p[] = $kat; }
        $w = $c ? 'WHERE ' . implode(' AND ', $c) : '';
        $total = (int) self::value("SELECT COUNT(*) FROM buku b $w", $p);
        $rows = self::all("SELECT b.*, k.nama_kategori, k.kode_rak, (b.stok_total - b.stok - b.stok_rusak - b.stok_hilang - b.stok_perawatan) AS dipinjam
                           FROM buku b JOIN kategori k ON k.id=b.kategori_id
                           $w ORDER BY b.judul LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    public static function ringkasan(): array
    {
        return self::one("SELECT COALESCE(SUM(stok_total),0) AS total, COALESCE(SUM(stok),0) AS tersedia,
                                 COALESCE(SUM(stok_rusak),0) AS rusak, COALESCE(SUM(stok_hilang),0) AS hilang,
                                 COALESCE(SUM(stok_perawatan),0) AS perawatan,
                                 COALESCE(SUM(stok_total - stok - stok_rusak - stok_hilang - stok_perawatan),0) AS dipinjam
                          FROM buku");
    }

    public static function menipis(int $limit = 10): array
    {
        $min = max(0, (int) setting('stok_minimum', 2));
        return self::all("SELECT id, kode_buku, judul, stok FROM buku WHERE stok <= ? ORDER BY stok ASC, judul LIMIT " . (int) $limit, [$min]);
    }

    private static function pinjamAktif(int $bukuId): int
    {
        return (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE buku_id=? AND status IN ('dipinjam','menunggu_pengembalian')", [$bukuId]);
    }

    public static function sesuaikan(int $bukuId, string $jenis, int $jumlah, string $keterangan, int $userId): void
    {
        if (!in_array($jenis, self::JENIS, true)) {
            throw new RuntimeException('Jenis penyesuaian tidak dikenal.');
        }
        if ($jumlah < 1) {
            throw new RuntimeException('Jumlah minimal 1.');
        }
        $keterangan = trim($keterangan);
        self::begin();
        $b = self::one('SELECT stok, stok_total, stok_rusak, stok_hilang, stok_perawatan FROM buku WHERE id=? FOR UPDATE', [$bukuId]);
        if (!$b) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        $stok = (int) $b['stok'];
        $total = (int) $b['stok_total'];
        $rusak = (int) $b['stok_rusak'];
        $hilang = (int) $b['stok_hilang'];
        $rawat = (int) $b['stok_perawatan'];
        $pinjam = $total - $stok - $rusak - $hilang - $rawat;

        switch ($jenis) {
            case 'rusak':
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat rusak.'); }
                $stok -= $jumlah; $rusak += $jumlah;
                break;
            case 'perawatan':
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat perawatan.'); }
                $stok -= $jumlah; $rawat += $jumlah;
                break;
            case 'perbaikan':
                if ($rusak < $jumlah) { throw new RuntimeException('Jumlah melebihi eksemplar yang tercatat rusak.'); }
                $rusak -= $jumlah; $stok += $jumlah;
                break;
            case 'ditemukan':
                if ($hilang < $jumlah) { throw new RuntimeException('Jumlah melebihi eksemplar yang tercatat hilang.'); }
                $hilang -= $jumlah; $stok += $jumlah;
                break;
            case 'hilang':
                if (self::pinjamAktif($bukuId) > 0) {
                    throw new RuntimeException('Selesaikan transaksi peminjaman aktif buku ini di Sirkulasi terlebih dahulu.');
                }
                if ($stok < $jumlah) { throw new RuntimeException('Eksemplar tersedia tidak cukup untuk dicatat hilang.'); }
                // Eksemplar hilang tetap milik perpustakaan: hanya berpindah dari stok, total tidak berubah.
                $stok -= $jumlah; $hilang += $jumlah;
                break;
            case 'penyesuaian':
                // jumlah = stok_total BARU hasil opname
                if ($jumlah < $pinjam) {
                    throw new RuntimeException("Total tidak boleh kurang dari buku yang sedang dipinjam ($pinjam).");
                }
                $total = $jumlah;
                $stok = $total - $pinjam - $rusak - $hilang - $rawat;
                if ($stok < 0) {
                    throw new RuntimeException('Hasil opname membuat stok negatif. Periksa kembali angka kondisi.');
                }
                break;
        }

        self::run('UPDATE buku SET stok=?, stok_total=?, stok_rusak=?, stok_hilang=?, stok_perawatan=? WHERE id=?',
            [$stok, $total, $rusak, $hilang, $rawat, $bukuId]);
        self::run('INSERT INTO inventori_log (buku_id, user_id, jenis, jumlah, keterangan) VALUES (?,?,?,?,?)',
            [$bukuId, $userId, $jenis, $jumlah, $keterangan !== '' ? $keterangan : null]);
        self::commit();
    }

    public static function riwayat(int $bukuId, int $page, int $per): array
    {
        $w = $bukuId > 0 ? 'WHERE l.buku_id=?' : '';
        $p = $bukuId > 0 ? [$bukuId] : [];
        $total = (int) self::value("SELECT COUNT(*) FROM inventori_log l $w", $p);
        $rows = self::all("SELECT l.*, b.judul, b.kode_buku, u.nama AS petugas
                           FROM inventori_log l JOIN buku b ON b.id=l.buku_id JOIN users u ON u.id=l.user_id
                           $w ORDER BY l.id DESC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }
}