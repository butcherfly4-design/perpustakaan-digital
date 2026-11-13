<?php
namespace App\Core;

/** Akses konfigurasi: Config::get('database.host'). */
class Config
{
    private static array $cache = [];

    public static function get(string $key, $default = null)
    {
        [$file, $item] = array_pad(explode('.', $key, 2), 2, null);
        if (!isset(self::$cache[$file])) {
            $path = APP_PATH . "/Config/$file.php";
            self::$cache[$file] = is_file($path) ? require $path : [];
        }
        return $item === null ? self::$cache[$file] : (self::$cache[$file][$item] ?? $default);
    }
}
