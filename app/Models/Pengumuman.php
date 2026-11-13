<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Pengumuman admin yang dibroadcast lewat notifikasi. */
class Pengumuman extends Model
{
    public static function semua(): array
    {
        return self::all('SELECT p.*, u.nama AS pembuat FROM pengumuman p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC');
    }

    public static function buat(string $judul, string $isi, int $userId): void
    {
        $judul = trim($judul);
        $isi = trim($isi);
        if ($judul === '' || mb_strlen($judul) > 120) {
            throw new RuntimeException('Judul wajib diisi (maks 120 karakter).');
        }
        if ($isi === '' || mb_strlen($isi) > 2000) {
            throw new RuntimeException('Isi pengumuman wajib diisi (maks 2000 karakter).');
        }
        self::run('INSERT INTO pengumuman (judul, isi, user_id) VALUES (?,?,?)', [$judul, $isi, $userId]);
    }

    public static function nonaktifkan(int $id): void
    {
        $st = self::run('UPDATE pengumuman SET aktif=0 WHERE id=? AND aktif=1', [$id]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Pengumuman tidak ditemukan atau sudah nonaktif.');
        }
    }
}