<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

class Buku extends Model
{
    /** Susun klausa WHERE dari daftar kondisi. */
    private static function where(array $conds): string
    {
        return $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
    }

    /* ---------- Panel admin ---------- */
    public static function paginate(string $q, int $kat, int $page, int $per): array
    {
        [$w, $par] = self::filter($q, $kat);
        $total = (int) self::value("SELECT COUNT(*) FROM buku b $w", $par);
        $rows  = self::all("SELECT b.*, k.nama_kategori, k.kode_rak FROM buku b JOIN kategori k ON k.id = b.kategori_id
                            $w ORDER BY b.id DESC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $par);
        return [$rows, $total];
    }

    private static function filter(string $q, int $kat): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) {
            $c[] = 'b.kategori_id = ?';
            $p[] = $kat;
        }
        return [self::where($c), $p];
    }

    /* ---------- E-Catalog publik ---------- */
    public static function catalog(string $q, int $kat, bool $onlyAvail, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ? OR b.kode_buku LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) {
            $c[] = 'b.kategori_id = ?';
            $p[] = $kat;
        }
        if ($onlyAvail) {
            $c[] = 'b.stok > 0';
        }
        $w     = self::where($c);
        $total = (int) self::value("SELECT COUNT(*) FROM buku b $w", $p);
        $rows  = self::all("SELECT b.id, b.kode_buku, b.judul, b.penulis, b.penerbit, b.tahun, b.stok, b.stok_total, b.deskripsi, b.cover,
                                   k.nama_kategori, k.kode_rak
                            FROM buku b JOIN kategori k ON k.id = b.kategori_id
                            $w ORDER BY b.judul ASC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    /** Satu buku (beserta kategori/rak) berdasarkan kode — dipakai hasil scan QR. */
    public static function findByKode(string $kode): ?array
    {
        return self::one('SELECT b.id, b.kode_buku, b.judul, b.penulis, b.penerbit, b.tahun, b.stok, b.stok_total, b.deskripsi, b.cover,
                                 k.nama_kategori, k.kode_rak
                          FROM buku b JOIN kategori k ON k.id = b.kategori_id WHERE b.kode_buku = ?', [$kode]);
    }

    /** Autocomplete form sirkulasi. */
    public static function search(string $q): array
    {
        $like = "%$q%";
        return self::all('SELECT id, kode_buku, judul, penulis, stok FROM buku
                          WHERE judul LIKE ? OR kode_buku LIKE ? OR penulis LIKE ? ORDER BY judul LIMIT 8', [$like, $like, $like]);
    }

    public static function stats(): array
    {
        return self::one('SELECT COUNT(*) AS judul, COALESCE(SUM(stok_total),0) AS eks, COALESCE(SUM(stok),0) AS tersedia FROM buku');
    }

    /* ---------- CRUD ---------- */
    public static function kodeDipakai(string $kode, int $exceptId): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM buku WHERE kode_buku = ? AND id <> ?', [$kode, $exceptId]) > 0;
    }

    /** Nama file cover buku saat ini (null bila belum ada / buku tidak ditemukan). */
    public static function coverLama(int $id): ?string
    {
        $c = self::value('SELECT cover FROM buku WHERE id = ?', [$id]);
        return $c ? (string) $c : null;
    }

    public static function create(array $d): void
    {
        self::run('INSERT INTO buku (kode_buku, judul, penulis, penerbit, tahun, kategori_id, stok_total, stok, deskripsi, cover) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['total'], $d['total'], $d['deskripsi'], $d['cover'] ?? null]);
    }

    /**
     * Update dengan menjaga stok tersedia = total - sedang dipinjam.
     * Kunci 'cover' pada $d: ada -> ganti (null = hapus cover); tidak ada -> cover lama dibiarkan.
     */
    public static function update(int $id, array $d): void
    {
        self::begin();
        $o = self::one('SELECT stok_total, stok FROM buku WHERE id = ? FOR UPDATE', [$id]);
        if (!$o) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        $dipinjam = (int) $o['stok_total'] - (int) $o['stok'];
        if ($d['total'] < $dipinjam) {
            throw new RuntimeException("Jumlah eksemplar tidak boleh kurang dari buku yang sedang dipinjam ($dipinjam).");
        }
        $set = 'kode_buku=?, judul=?, penulis=?, penerbit=?, tahun=?, kategori_id=?, stok_total=?, stok=?, deskripsi=?';
        $par = [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['total'], $d['total'] - $dipinjam, $d['deskripsi']];
        if (array_key_exists('cover', $d)) {
            $set .= ', cover=?';
            $par[] = $d['cover'];
        }
        $par[] = $id;
        self::run("UPDATE buku SET $set WHERE id=?", $par);
        self::commit();
    }

    public static function delete(int $id): void
    {
        self::run('DELETE FROM buku WHERE id = ?', [$id]);
    }
}
