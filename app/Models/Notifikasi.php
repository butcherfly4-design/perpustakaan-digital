<?php
namespace App\Models;

use App\Core\Model;

/** Notifikasi dalam aplikasi; tidak pernah mengungkapkan data milik pengguna lain. */
class Notifikasi extends Model
{
    public static function buat(int $userId, string $jenis, string $judul, string $pesan, string $url = '/dashboard'): void
    {
        self::run('INSERT INTO notifikasi (user_id, jenis, judul, pesan, url) VALUES (?,?,?,?,?)', [$userId, $jenis, $judul, $pesan, $url]);
    }

    public static function terbaru(int $userId, int $limit = 8): array
    {
        return self::all('SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit, [$userId]);
    }

    public static function belumDibaca(int $userId): int
    {
        return (int) self::value('SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca_at IS NULL', [$userId]);
    }

    public static function tandaiDibaca(int $id, int $userId): void
    {
        self::run('UPDATE notifikasi SET dibaca_at=COALESCE(dibaca_at, NOW()) WHERE id=? AND user_id=?', [$id, $userId]);
    }

    public static function semuaDibaca(int $userId): void
    {
        self::run('UPDATE notifikasi SET dibaca_at=NOW() WHERE user_id=? AND dibaca_at IS NULL', [$userId]);
    }

    public static function userIdsStaf(): array
    {
        return array_map('intval', array_column(self::all("SELECT id FROM users WHERE role IN ('admin','superadmin') AND status='aktif'"), 'id'));
    }
}
