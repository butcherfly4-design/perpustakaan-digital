<?php
namespace App\Core;

use PDO;
use PDOStatement;

/** Model dasar: pembungkus kecil di atas PDO (semua query memakai prepared statement). */
abstract class Model
{
    protected static function db(): PDO
    {
        return Database::pdo();
    }

    protected static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::db()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    protected static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    protected static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected static function value(string $sql, array $params = [])
    {
        return self::run($sql, $params)->fetchColumn();
    }

    public static function begin(): void
    {
        if (!self::db()->inTransaction()) {
            self::db()->beginTransaction();
        }
    }

    public static function commit(): void
    {
        if (self::db()->inTransaction()) {
            self::db()->commit();
        }
    }

    public static function rollback(): void
    {
        if (self::db()->inTransaction()) {
            self::db()->rollBack();
        }
    }

    /** Offset untuk pagination. */
    protected static function offset(int $page, int $per): int
    {
        return (max(1, $page) - 1) * $per;
    }
}
