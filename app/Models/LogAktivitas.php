<?php
namespace App\Models;

use App\Core\Auth;
use App\Core\Model;
use Throwable;

class LogAktivitas extends Model
{
    public static function add(string $aksi, string $detail = ''): void
    {
        try {
            self::run('INSERT INTO log_aktivitas (user_id, aksi, detail, ip) VALUES (?,?,?,?)',
                [Auth::id(), $aksi, mb_substr($detail, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (Throwable $e) {
            // log tidak boleh menggagalkan proses utama
        }
    }

    public static function count(): int
    {
        return (int) self::value('SELECT COUNT(*) FROM log_aktivitas');
    }

    public static function paginate(int $page, int $per): array
    {
        return self::all('SELECT l.*, u.username FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id
                          ORDER BY l.id DESC LIMIT ' . (int) $per . ' OFFSET ' . self::offset($page, $per));
    }
}
