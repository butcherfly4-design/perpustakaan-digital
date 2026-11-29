<?php
namespace App\Models;

use App\Core\Model;

/**
 * Token reset password sekali pakai. Hanya HASH (SHA-256) token yang disimpan,
 * bukan token mentah. Kedaluwarsa 1 jam; waktu dihitung memakai NOW() database
 * agar konsisten terlepas dari zona waktu PHP.
 */
class PasswordReset extends Model
{
    /** Buat token baru; hapus token lama milik user. Kembalikan token mentah (untuk link email). */
    public static function buatToken(int $userId): string
    {
        self::begin();
        self::run('DELETE FROM password_reset WHERE user_id = ?', [$userId]);
        $token = bin2hex(random_bytes(32));
        self::run('INSERT INTO password_reset (user_id, token_hash, expires_at) VALUES (?,?, NOW() + INTERVAL 3600 SECOND)',
            [$userId, hash('sha256', $token)]);
        self::commit();
        return $token;
    }

    /** Verifikasi token mentah; kembalikan baris (id, user_id) bila valid, belum dipakai, belum kedaluwarsa. */
    public static function verifikasi(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return self::one('SELECT id, user_id FROM password_reset
                          WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]);
    }

    /** Klaim token sekali pakai; true bila berhasil (belum pernah dipakai). */
    public static function pakai(int $id): bool
    {
        return self::run('UPDATE password_reset SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$id])->rowCount() > 0;
    }

    /** Pangkas token kedaluwarsa atau sudah dipakai. */
    public static function prune(): void
    {
        self::run('DELETE FROM password_reset WHERE expires_at < NOW() OR used_at IS NOT NULL');
    }
}