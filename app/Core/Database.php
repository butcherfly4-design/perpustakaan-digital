<?php
namespace App\Core;

use PDO;
use PDOException;

/** Koneksi PDO tunggal (singleton). */
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c   = Config::get('database');
            $dsn = $c['dsn'] ?: "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
            $cls = $c['pdo_class'];
            try {
                self::$pdo = new $cls($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new HttpException(500, 'Koneksi database gagal. Pastikan database.sql sudah diimport dan kredensial di app/Config/database.php benar.');
            }
        }
        return self::$pdo;
    }
}
