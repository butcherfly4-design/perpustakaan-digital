<?php
namespace App\Core;

/** Session + flash message. */
class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        // Kosongkan data & ganti ID session (ID lama tidak berlaku lagi); flash sesudahnya tetap terbawa.
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** Tambah flash (dengan $type & $msg) atau ambil + hapus semua flash. */
    public static function flash(?string $type = null, ?string $msg = null): array
    {
        if ($type !== null) {
            $_SESSION['flash'][] = ['t' => $type, 'm' => $msg];
            return [];
        }
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }
}
