<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Wishlist peminjaman: daftar buku yang ingin dipinjam anggota (tidak mengubah stok maupun transaksi). */
class Wishlist extends Model
{
    /** Batas jumlah buku per anggota agar daftar tetap berguna dan tidak bisa dibanjiri. */
    public const MAKS = 30;

    private const AKTIF = "'menunggu','dipinjam','menunggu_pengembalian'";

    /** Isi wishlist + status pinjam aktif (bila anggota sudah mengajukan/meminjam buku itu). */
    public static function daftar(int $aid): array
    {
        return self::all("SELECT w.id, w.created_at, b.id AS buku_id, b.kode_buku, b.judul, b.penulis, b.tahun,
                                 b.stok, b.stok_total, b.cover, k.nama_kategori, k.kode_rak,
                                 (SELECT p.status FROM peminjaman p
                                   WHERE p.anggota_id = w.anggota_id AND p.buku_id = w.buku_id AND p.status IN (" . self::AKTIF . ")
                                   ORDER BY p.id DESC LIMIT 1) AS status_pinjam
                          FROM wishlist w
                          JOIN buku b ON b.id = w.buku_id
                          JOIN kategori k ON k.id = b.kategori_id
                          WHERE w.anggota_id = ?
                          ORDER BY w.id DESC", [$aid]);
    }

    /** ID buku yang ada di wishlist anggota (untuk menandai tombol di E-Catalog). */
    public static function idBuku(int $aid): array
    {
        return array_map('intval', array_column(self::all('SELECT buku_id FROM wishlist WHERE anggota_id = ?', [$aid]), 'buku_id'));
    }

    public static function ada(int $aid, int $bid): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM wishlist WHERE anggota_id = ? AND buku_id = ?', [$aid, $bid]) > 0;
    }

    public static function jumlah(int $aid): int
    {
        return (int) self::value('SELECT COUNT(*) FROM wishlist WHERE anggota_id = ?', [$aid]);
    }

    /** Status pinjam aktif anggota untuk satu buku (menunggu/dipinjam/menunggu_pengembalian) atau null. */
    public static function statusPinjam(int $aid, int $bid): ?string
    {
        $s = self::value("SELECT status FROM peminjaman WHERE anggota_id = ? AND buku_id = ? AND status IN (" . self::AKTIF . ") ORDER BY id DESC LIMIT 1", [$aid, $bid]);
        return $s ? (string) $s : null;
    }

    /** Tambah buku. Idempotent: bila sudah ada, 'baru' = false dan tidak ada yang berubah. */
    public static function tambah(int $aid, int $bid): array
    {
        if ($aid < 1 || $bid < 1) {
            throw new RuntimeException('Buku yang dipilih tidak valid.');
        }
        $buku = self::one('SELECT id, judul FROM buku WHERE id = ?', [$bid]);
        if (!$buku) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        if (self::ada($aid, $bid)) {
            return ['judul' => $buku['judul'], 'baru' => false];
        }
        if (self::jumlah($aid) >= self::MAKS) {
            throw new RuntimeException('Wishlist penuh (maksimal ' . self::MAKS . ' buku). Hapus beberapa buku terlebih dahulu.');
        }
        $st = self::run('INSERT IGNORE INTO wishlist (anggota_id, buku_id) VALUES (?, ?)', [$aid, $bid]);
        return ['judul' => $buku['judul'], 'baru' => $st->rowCount() > 0];
    }

    /** Hapus buku dari wishlist; mengembalikan judul bila ada yang terhapus, selain itu null. */
    public static function hapus(int $aid, int $bid): ?string
    {
        $judul = self::value('SELECT b.judul FROM wishlist w JOIN buku b ON b.id = w.buku_id WHERE w.anggota_id = ? AND w.buku_id = ?', [$aid, $bid]);
        if ($judul === false) {
            return null;
        }
        self::run('DELETE FROM wishlist WHERE anggota_id = ? AND buku_id = ?', [$aid, $bid]);
        return (string) $judul;
    }
}
