<?php
namespace App\Models;

use App\Core\Model;

/** Akses tabel riwayat backup. */
class Backup extends Model
{
    public static function daftar(): array
    {
        return self::all('SELECT b.*, u.nama AS pembuat FROM backup b JOIN users u ON u.id=b.dibuat_oleh ORDER BY b.id DESC');
    }

    public static function get(int $id): ?array
    {
        return self::one('SELECT * FROM backup WHERE id=?', [$id]);
    }

    public static function tambah(array $d): void
    {
        self::run('INSERT INTO backup (nama_file, ukuran, dibuat_oleh, status, keterangan) VALUES (?,?,?,?,?)',
            [$d['nama_file'], $d['ukuran'], $d['dibuat_oleh'], $d['status'], $d['keterangan'] ?? null]);
    }

    public static function hapus(int $id): void
    {
        self::run('DELETE FROM backup WHERE id=?', [$id]);
    }
}