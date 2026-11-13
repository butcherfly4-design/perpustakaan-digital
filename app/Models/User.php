<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Akun login (superadmin, admin, anggota). */
class User extends Model
{
    public static function findByUsername(string $username): ?array
    {
        return self::one('SELECT id, nama, username, password, role, status FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    public static function passwordHash(int $id): string
    {
        return (string) self::value('SELECT password FROM users WHERE id = ?', [$id]);
    }

    public static function setPassword(int $id, string $plain): void
    {
        self::run('UPDATE users SET password = ? WHERE id = ?', [password_hash($plain, PASSWORD_DEFAULT), $id]);
    }

    /** Daftar akun staf (superadmin & admin). */
    public static function staff(): array
    {
        return self::all("SELECT id, nama, username, role, status, created_at FROM users
                          WHERE role IN ('superadmin','admin') ORDER BY FIELD(role,'superadmin','admin'), nama");
    }

    public static function staffExists(int $id): bool
    {
        return (bool) self::one("SELECT id FROM users WHERE id = ? AND role <> 'anggota'", [$id]);
    }

    public static function createStaff(string $nama, string $username, string $password, string $role, string $status): void
    {
        self::run('INSERT INTO users (nama, username, password, role, status) VALUES (?,?,?,?,?)',
            [$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
    }

    public static function updateStaff(int $id, string $nama, string $username, string $role, string $status, string $password = ''): void
    {
        self::run('UPDATE users SET nama=?, username=?, role=?, status=? WHERE id=?', [$nama, $username, $role, $status, $id]);
        if ($password !== '') {
            self::setPassword($id, $password);
        }
    }

    public static function deleteStaff(int $id): void
    {
        self::run("DELETE FROM users WHERE id = ? AND role <> 'anggota'", [$id]);
    }

    /** Dipakai AnggotaModel di dalam transaksi. */
    public static function createAnggotaAccount(string $nama, string $username, string $password, string $status): int
    {
        self::run("INSERT INTO users (nama, username, password, role, status) VALUES (?,?,?,'anggota',?)",
            [$nama, $username, password_hash($password, PASSWORD_DEFAULT), $status]);
        return (int) self::db()->lastInsertId();
    }

    public static function updateAnggotaAccount(int $uid, string $nama, string $username, string $status, string $password = ''): void
    {
        self::run('UPDATE users SET nama=?, username=?, status=? WHERE id=?', [$nama, $username, $status, $uid]);
        if ($password !== '') {
            self::setPassword($uid, $password);
        }
    }

    public static function deleteById(int $id): void
    {
        self::run('DELETE FROM users WHERE id = ?', [$id]);
    }
}
