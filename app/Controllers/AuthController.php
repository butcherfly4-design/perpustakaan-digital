<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Anggota;
use App\Models\LoginRateLimiter;
use App\Models\Mailer;
use App\Models\NotifikasiService;
use App\Models\PasswordReset;
use App\Models\User;
use RuntimeException;

class AuthController extends Controller
{
    public function form(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Login', 'bodyClass' => 'login', 'flashes' => flash()], 'blank');
    }

    public function registerForm(): void
    {
        $this->view('auth/register', ['pageTitle' => 'Daftar Anggota', 'bodyClass' => 'login', 'flashes' => flash()], 'blank');
    }

    public function register(): void
    {
        $this->attempt(function () {
            $ip = LoginRateLimiter::ip();
            $sisa = LoginRateLimiter::sisaKunciRegister($ip);
            if ($sisa > 0) {
                throw new RuntimeException('Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam ' . (int) ceil($sisa / 60) . ' menit.');
            }
            $nama = $this->str('nama');
            $username = $this->str('username');
            $password = (string) ($_POST['password'] ?? '');
            $ulang = (string) ($_POST['password_ulang'] ?? '');
            $nis = $this->str('nis');
            $kelas = $this->str('kelas');
            $telepon = $this->str('telepon');
            if ($nama === '' || $nis === '' || $kelas === '' || $username === '' || $password === '') {
                throw new RuntimeException('Semua kolom wajib selain nomor telepon.');
            }
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                throw new RuntimeException('Username hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.');
            }
            if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $nis)) {
                throw new RuntimeException('NIS tidak valid.');
            }
            if (strlen($password) < 6 || $password !== $ulang) {
                throw new RuntimeException('Password minimal 6 karakter dan konfirmasinya harus sama.');
            }
            if ($telepon !== '' && !preg_match('/^[0-9+() -]{6,20}$/', $telepon)) {
                throw new RuntimeException('Nomor telepon tidak valid.');
            }
            Anggota::daftarAnggota($nama, $username, $password, $nis, $kelas, $telepon);
            LoginRateLimiter::catatRegister($ip);
            log_aktivitas('registrasi_anggota', 'Username: ' . $username);
            $this->flash('success', 'Pendaftaran berhasil. Silakan masuk menggunakan akun baru Anda.');
        }, '/register', [1062 => 'Username atau NIS sudah digunakan.']);
    }

    public function login(): void
    {
        $ip       = LoginRateLimiter::ip();
        $username = $this->str('username');

        // Pembatasan percobaan login berbasis database (per IP & username):
        // 5 kegagalan dalam 15 menit mengunci selama 15 menit.
        $sisa = LoginRateLimiter::sisaKunciLogin($ip, $username);
        if ($sisa > 0) {
            $this->flash('error', 'Terlalu banyak percobaan login. Coba lagi dalam ' . (int) ceil($sisa / 60) . ' menit.');
            $this->redirect('/login');
        }

        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            $this->flash('error', 'Username dan password wajib diisi.');
            $this->redirect('/login');
        }

        $u = User::findByUsername($username);
        if (!$u || !password_verify($password, $u['password'])) {
            LoginRateLimiter::catatLoginGagal($ip, $username);
            log_aktivitas('login_gagal', 'Username: ' . $username);
            $this->flash('error', 'Username atau password salah.');
            $this->redirect('/login');
        }

        if ($u['status'] !== 'aktif') {
            $this->flash('error', 'Akun Anda dinonaktifkan. Hubungi petugas perpustakaan.');
            $this->redirect('/login');
        }

        $anggotaId = null;
        if ($u['role'] === 'anggota') {
            $ang = Anggota::findByUser((int) $u['id']);
            if (!$ang || $ang['status'] !== 'aktif') {
                $this->flash('error', 'Keanggotaan Anda tidak aktif.');
                $this->redirect('/login');
            }
            $anggotaId = (int) $ang['id'];
        }

        $tujuan = $this->safePath(Session::get('intended', ''), '/dashboard');
        Session::forget('intended');

        Auth::login($u, $anggotaId);
        LoginRateLimiter::bersihkanLogin($username);
        log_aktivitas('login', 'Login sebagai ' . $u['role']);
        $this->flash('success', 'Selamat datang, ' . $u['nama'] . '!');
        $this->redirect($tujuan);
    }

    public function logout(): void
    {
        if (Auth::user()) {
            log_aktivitas('logout');
        }
        Session::destroy();
        $this->flash('success', 'Anda telah logout.');
        $this->redirect('/login');
    }

    /* ---------- Lupa / reset password ---------- */

    public function lupaForm(): void
    {
        $this->view('auth/lupa_password', [
            'pageTitle' => 'Lupa Password', 'bodyClass' => 'login',
            'flashes' => flash(), 'smtpAktif' => trim((string) setting('smtp_host', '')) !== '',
        ], 'blank');
    }

    public function kirimReset(): void
    {
        $this->attempt(function () {
            if (trim((string) setting('smtp_host', '')) === '') {
                throw new RuntimeException('Layanan email belum dikonfigurasi. Reset password dilakukan oleh petugas perpustakaan — silakan hubungi petugas.');
            }
            $username = $this->str('username');
            if ($username === '') {
                throw new RuntimeException('Masukkan username Anda.');
            }
            $u     = User::findByUsername($username);
            $email = $u ? trim((string) (NotifikasiService::pref((int) $u['id'])['email_alamat'] ?? '')) : '';
            // Pesan netral: tidak membocorkan apakah username terdaftar (anti-enumerasi).
            if (!$u || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Tidak dapat mengirim link reset. Pastikan akun memiliki email terdaftar di Preferensi Notifikasi, atau hubungi petugas perpustakaan.');
            }
            $token = PasswordReset::buatToken((int) $u['id']);
            $isi   = "Halo {$u['nama']},\n\n"
                . "Kami menerima permintaan reset password untuk akun \"{$u['username']}\".\n"
                . "Buka link berikut untuk membuat password baru (berlaku 1 jam, hanya sekali pakai):\n\n"
                . $this->resetUrl($token) . "\n\n"
                . "Jika Anda tidak meminta reset password, abaikan email ini.\n\n"
                . '— ' . setting('nama_perpus', 'Perpustakaan');
            if (!Mailer::kirim($email, 'Reset Password ' . setting('nama_perpus', 'Perpustakaan'), $isi)) {
                throw new RuntimeException('Gagal mengirim email reset. Hubungi petugas perpustakaan untuk reset password.');
            }
            log_aktivitas('reset_password_minta', 'Username: ' . $username);
            $this->flash('success', 'Link reset password telah dikirim ke email terdaftar Anda. Link berlaku 1 jam.');
        }, '/lupa-password');
    }

    public function resetForm(string $token): void
    {
        $this->view('auth/reset_password', [
            'pageTitle' => 'Reset Password', 'bodyClass' => 'login',
            'flashes' => flash(), 'token' => $token, 'valid' => PasswordReset::verifikasi($token) !== null,
        ], 'blank');
    }

    public function resetPassword(): void
    {
        $token = $this->str('token');
        $reset = PasswordReset::verifikasi($token);
        if (!$reset) {
            $this->flash('error', 'Link reset tidak valid atau sudah kedaluwarsa. Silakan minta link baru.');
            $this->redirect('/lupa-password');
        }
        $password = (string) ($_POST['password'] ?? '');
        $ulang    = (string) ($_POST['password_ulang'] ?? '');
        if (strlen($password) < 6 || $password !== $ulang) {
            $this->flash('error', 'Password minimal 6 karakter dan konfirmasinya harus sama.');
            $this->redirect('/reset-password/' . $token);
        }
        PasswordReset::begin();
        try {
            if (!PasswordReset::pakai((int) $reset['id'])) {
                throw new RuntimeException('Link reset sudah digunakan. Silakan minta link baru.');
            }
            User::setPassword((int) $reset['user_id'], $password);
            PasswordReset::commit();
        } catch (\Throwable $e) {
            PasswordReset::rollback();
            $this->flash('error', $e->getMessage() ?: 'Gagal mengubah password. Coba lagi.');
            $this->redirect('/lupa-password');
        }
        log_aktivitas('reset_password_sukses', 'User ID ' . $reset['user_id']);
        $this->flash('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        $this->redirect('/login');
    }

    /** URL absolut untuk link email (SERVER_NAME dikendalikan server, bukan header Host klien). */
    private function resetUrl(string $token): string
    {
        $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host  = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $port  = (int) ($_SERVER['SERVER_PORT'] ?? 80);
        if ($port !== 80 && $port !== 443) {
            $host .= ':' . $port;
        }
        return $skema . '://' . $host . url('/reset-password/' . $token);
    }
}
