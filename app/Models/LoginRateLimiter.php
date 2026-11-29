<?php
namespace App\Models;

use App\Core\Model;

/**
 * Pembatas percobaan login & registrasi berbasis database (pengganti hitungan session).
 * Dicatat per IP dan per username dengan jendela geser:
 *  - login: 5 kegagalan dalam 15 menit -> kunci 15 menit (per IP ATAU username).
 *  - register: 5 pendaftaran sukses per jam per IP.
 * Semua query memakai prepared statement; konstanta jendela diinterpolasi sebagai integer.
 */
class LoginRateLimiter extends Model
{
    private const MAKS_LOGIN     = 5;
    private const KUNCI_LOGIN    = 900;    // 15 menit
    private const MAKS_REGISTER  = 5;
    private const KUNCI_REGISTER = 3600;   // 1 jam

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** Sisa detik kunci login untuk IP/username ini (0 = tidak dikunci). */
    public static function sisaKunciLogin(string $ip, string $username): int
    {
        return self::sisaKunci(self::MAKS_LOGIN, self::KUNCI_LOGIN,
            "jenis='login' AND sukses=0 AND (ip = ? OR username = ?)", [$ip, $username]);
    }

    /** Sisa detik kunci registrasi untuk IP ini (0 = tidak dikunci). */
    public static function sisaKunciRegister(string $ip): int
    {
        return self::sisaKunci(self::MAKS_REGISTER, self::KUNCI_REGISTER,
            "jenis='register' AND ip = ?", [$ip]);
    }

    /**
     * Hitung percobaan dalam jendela; bila >= batas, kunci sampai percobaan
     * terakhir berumur $window detik. Karena percobaan baru tidak dicatat saat
     * terkunci, kunci berakhir tepat $window detik setelah percobaan ke-$maks.
     */
    private static function sisaKunci(int $maks, int $window, string $where, array $params): int
    {
        $row = self::one(
            "SELECT COUNT(*) AS n, UNIX_TIMESTAMP(MAX(created_at)) AS terakhir
             FROM login_attempt
             WHERE created_at > (NOW() - INTERVAL $window SECOND) AND $where",
            $params
        );
        if ((int) ($row['n'] ?? 0) >= $maks && !empty($row['terakhir'])) {
            return max(0, (int) $row['terakhir'] + $window - time());
        }
        return 0;
    }

    public static function catatLoginGagal(string $ip, string $username): void
    {
        self::run("INSERT INTO login_attempt (ip, username, jenis, sukses) VALUES (?,?,'login',0)",
            [$ip, mb_substr($username, 0, 50)]);
        self::prune();
    }

    /** Dipanggil hanya setelah pendaftaran berhasil (membatasi 5 registrasi/jam/IP). */
    public static function catatRegister(string $ip): void
    {
        self::run("INSERT INTO login_attempt (ip, username, jenis, sukses) VALUES (?,?,'register',1)", [$ip, '']);
        self::prune();
    }

    /** Login sukses menghapus riwayat kegagalan username tersebut. */
    public static function bersihkanLogin(string $username): void
    {
        self::run("DELETE FROM login_attempt WHERE jenis='login' AND username = ?", [$username]);
    }

    /** Pangkas catatan lebih lama dari 1 hari agar tabel tidak membengkak. */
    private static function prune(): void
    {
        self::run('DELETE FROM login_attempt WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}