<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use RuntimeException;

/** Manajemen akun staf (admin & superadmin) — khusus Superadmin. */
class UserController extends Controller
{
    public function index(): void
    {
        $this->view('users/index', ['pageTitle' => 'Akun Staf', 'active' => 'users', 'rows' => User::staff()]);
    }

    public function save(): void
    {
        $this->attempt(function () {
            $me       = (int) user()['id'];
            $id       = $this->int('id');
            $nama     = $this->str('nama');
            $username = $this->str('username');
            $password = (string) ($_POST['password'] ?? '');
            $role     = $_POST['role'] ?? '';
            $status   = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

            if ($nama === '' || $username === '') {
                throw new RuntimeException('Nama dan username wajib diisi.');
            }
            if (!in_array($role, ['superadmin', 'admin'], true)) {
                throw new RuntimeException('Role tidak valid.');
            }
            if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) {
                throw new RuntimeException('Username 4-30 karakter (huruf, angka, titik, underscore).');
            }
            if (($id === 0 && strlen($password) < 6) || ($password !== '' && strlen($password) < 6)) {
                throw new RuntimeException('Password minimal 6 karakter.');
            }
            if ($id === $me && ($role !== 'superadmin' || $status !== 'aktif')) {
                throw new RuntimeException('Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.');
            }

            if ($id > 0) {
                if (!User::staffExists($id)) {
                    throw new RuntimeException('Akun tidak ditemukan.');
                }
                User::updateStaff($id, $nama, $username, $role, $status, $password);
                log_aktivitas('user_edit', "$username ($role)");
                $this->flash('success', 'Akun diperbarui.');
            } else {
                User::createStaff($nama, $username, $password, $role, $status);
                log_aktivitas('user_tambah', "$username ($role)");
                $this->flash('success', 'Akun baru dibuat.');
            }
        }, '/users', [1062 => 'Username sudah dipakai.']);
    }

    public function delete(): void
    {
        $this->attempt(function () {
            $id = $this->int('id');
            if ($id === (int) user()['id']) {
                throw new RuntimeException('Anda tidak dapat menghapus akun Anda sendiri.');
            }
            User::deleteStaff($id);
            log_aktivitas('user_hapus', 'ID ' . $id);
            $this->flash('success', 'Akun dihapus.');
        }, '/users', [1451 => 'Akun sudah tercatat pada transaksi. Nonaktifkan saja, jangan dihapus.']);
    }
}
