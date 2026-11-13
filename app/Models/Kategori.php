<?php
namespace App\Models;

use App\Core\Model;

class Kategori extends Model
{
    public static function options(): array
    {
        return self::all('SELECT id, nama_kategori, kode_rak FROM kategori ORDER BY nama_kategori');
    }

    /** LEFT JOIN + GROUP BY: jumlah judul per kategori (untuk chip filter E-Catalog). */
    public static function withCount(): array
    {
        return self::all('SELECT k.id, k.nama_kategori, COUNT(b.id) AS jml
                          FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
                          GROUP BY k.id, k.nama_kategori ORDER BY k.nama_kategori');
    }

    /** JOIN + GROUP BY: jumlah judul & eksemplar per kategori. */
    public static function withStats(): array
    {
        return self::all('SELECT k.*, COUNT(b.id) AS judul, COALESCE(SUM(b.stok_total),0) AS eks
                          FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
                          GROUP BY k.id, k.nama_kategori, k.kode_rak, k.keterangan
                          ORDER BY k.kode_rak, k.nama_kategori');
    }

    public static function create(string $nama, string $rak, ?string $ket): void
    {
        self::run('INSERT INTO kategori (nama_kategori, kode_rak, keterangan) VALUES (?,?,?)', [$nama, $rak, $ket]);
    }

    public static function update(int $id, string $nama, string $rak, ?string $ket): void
    {
        self::run('UPDATE kategori SET nama_kategori=?, kode_rak=?, keterangan=? WHERE id=?', [$nama, $rak, $ket, $id]);
    }

    public static function delete(int $id): void
    {
        self::run('DELETE FROM kategori WHERE id = ?', [$id]);
    }
}
