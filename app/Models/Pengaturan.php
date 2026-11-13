<?php
namespace App\Models;

use App\Core\Model;

class Pengaturan extends Model
{
    private static ?array $cache = null;

    private static function load(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = self::db()->query('SELECT kunci, nilai FROM pengaturan')->fetchAll(\PDO::FETCH_KEY_PAIR);
            } catch (\Throwable $e) {
                self::$cache = [];   // DB belum siap: pakai nilai default (agar halaman error tetap tampil)
            }
        }
        return self::$cache;
    }

    public static function get(string $key, $default = '')
    {
        return self::load()[$key] ?? $default;
    }

    /** Simpan banyak pengaturan sekaligus (upsert). */
    public static function saveMany(array $vals): void
    {
        $st = self::db()->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?,?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        foreach ($vals as $k => $v) {
            $st->execute([$k, $v]);
        }
        self::$cache = null;
    }
}
