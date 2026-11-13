<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Anggota;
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
            log_aktivitas('registrasi_anggota', 'Username: ' . $username);
            $this->flash('success', 'Pendaftaran berhasil. Silakan masuk menggunakan akun baru Anda.');
        }, '/register', [1062 => 'Username atau NIS sudah digunakan.']);
    }

    public function login(): void
    {
        // Pembatasan percobaan login (anti brute-force sederhana)
        if (Session::get('login_lock', 0) > time()) {
            $this->flash('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . (Session::get('login_lock') - time()) . ' detik.');
            $this->redirect('/login');
        }

        $username = $this->str('username');
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            $this->flash('error', 'Username dan password wajib diisi.');
            $this->redirect('/login');
        }

        $u = User::findByUsername($username);
        if (!$u || !password_verify($password, $u['password'])) {
            $fail = (int) Session::get('login_fail', 0) + 1;
            if ($fail >= 5) {
                Session::set('login_lock', time() + 60);
                $fail = 0;
            }
            Session::set('login_fail', $fail);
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
}
