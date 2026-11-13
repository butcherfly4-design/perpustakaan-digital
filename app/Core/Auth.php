<?php
namespace App\Core;

/** Autentikasi & otorisasi berbasis role (dipakai Router sebagai middleware). */
class Auth
{
    public const LABELS = ['superadmin' => 'Superadmin', 'admin' => 'Admin / Petugas', 'anggota' => 'Anggota'];

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return self::user() !== null && in_array(self::user()['role'], $roles, true);
    }

    public static function login(array $user, ?int $anggotaId): void
    {
        Session::regenerate();
        $_SESSION['login_fail'] = 0;
        $_SESSION['user'] = [
            'id'         => (int) $user['id'],
            'nama'       => $user['nama'],
            'username'   => $user['username'],
            'role'       => $user['role'],
            'anggota_id' => $anggotaId,
        ];
    }

    /** Middleware: harus sudah login. */
    public static function requireLogin(): void
    {
        if (!self::user()) {
            // Ingat halaman yang dituju (hanya GET non-API) agar setelah login pengguna kembali ke sana,
            // mis. setelah memindai QR buku saat belum login.
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $tujuan = current_path();
                if (strpos($tujuan, '/api/') !== 0) {
                    Session::set('intended', $tujuan);
                }
            }
            Session::flash('error', 'Silakan login terlebih dahulu.');
            redirect('/login');
        }
    }

    /** Middleware: hanya role tertentu. */
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::user()['role'], $roles, true)) {
            Session::flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
            redirect('/dashboard');
        }
    }

    public static function label(string $role): string
    {
        return self::LABELS[$role] ?? $role;
    }
}
