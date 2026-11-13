<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Anggota;
use App\Models\User;
use RuntimeException;

class ProfilController extends Controller
{
    public function index(): void
    {
        $u = user();
        $this->view('profil/index', [
            'pageTitle' => 'Profil & Password', 'active' => 'profil',
            'extra' => $u['role'] === 'anggota' ? Anggota::profil((int) $u['anggota_id']) : null,
        ]);
    }

    public function password(): void
    {
        $this->attempt(function () {
            $lama  = (string) ($_POST['password_lama'] ?? '');
            $baru  = (string) ($_POST['password_baru'] ?? '');
            $ulang = (string) ($_POST['password_ulang'] ?? '');
            $id    = (int) user()['id'];

            if (strlen($baru) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }
            if ($baru !== $ulang) {
                throw new RuntimeException('Konfirmasi password tidak sama.');
            }
            if (!password_verify($lama, User::passwordHash($id))) {
                throw new RuntimeException('Password lama salah.');
            }
            User::setPassword($id, $baru);
            log_aktivitas('ganti_password');
            $this->flash('success', 'Password berhasil diganti.');
        }, '/profil');
    }

    public function update(): void
    {
        $this->attempt(function () {
            if (!is_role('anggota')) {
                throw new RuntimeException('Hanya profil anggota yang dapat diubah pada halaman ini.');
            }
            $telepon = $this->str('telepon');
            if ($telepon !== '' && !preg_match('/^[0-9+() -]{6,20}$/', $telepon)) {
                throw new RuntimeException('Nomor telepon tidak valid.');
            }
            Anggota::updateTelepon((int) user()['anggota_id'], $telepon);
            log_aktivitas('ubah_profil');
            $this->flash('success', 'Profil anggota berhasil diperbarui.');
        }, '/profil');
    }
}
