<?php
namespace App\Core;

/** Perlindungan CSRF untuk semua request POST. */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::token() . '">';
    }

    public static function verify(): void
    {
        $expected = (string) ($_SESSION['csrf'] ?? '');
        if ($expected === '' || !hash_equals($expected, (string) ($_POST['csrf'] ?? ''))) {
            throw new HttpException(419, 'Token CSRF salah atau kedaluwarsa. Silakan kembali dan muat ulang halaman.');
        }
    }
}
