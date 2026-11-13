<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Anggota;
use RuntimeException;

class AnggotaController extends Controller
{
    public function index(): void
    {
        $q    = $this->query('q');
        $page = page_param();
        [$rows, $total] = Anggota::paginate($q, $page, per_page());

        $this->view('anggota/index', [
            'pageTitle' => 'Data Anggota', 'active' => 'anggota',
            'rows' => $rows, 'total' => $total, 'page' => $page, 'q' => $q, 'back' => current_path(),
        ]);
    }

    public function save(): void
    {
        $this->attempt(function () {
            $id = $this->int('id');
            $d = [
                'nis'      => $this->str('nis'),
                'nama'     => $this->str('nama'),
                'kelas'    => $this->str('kelas'),
                'telepon'  => $this->str('telepon') ?: null,
                'username' => $this->str('username'),
                'password' => (string) ($_POST['password'] ?? ''),
                'status'   => ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
            ];

            if ($d['nis'] === '' || $d['nama'] === '' || $d['kelas'] === '' || $d['username'] === '') {
                throw new RuntimeException('NIS, nama, kelas, dan username wajib diisi.');
            }
            if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $d['username'])) {
                throw new RuntimeException('Username 4-30 karakter (huruf, angka, titik, underscore).');
            }
            if ($d['telepon'] !== null && !preg_match('/^[0-9+\-\s]{6,20}$/', $d['telepon'])) {
                throw new RuntimeException('Nomor telepon tidak valid.');
            }
            if ($id === 0 && strlen($d['password']) < 6) {
                throw new RuntimeException('Password minimal 6 karakter.');
            }
            if ($id > 0 && $d['password'] !== '' && strlen($d['password']) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }

            if ($id > 0) {
                Anggota::update($id, $d);
                log_aktivitas('anggota_edit', "{$d['nis']} - {$d['nama']}");
                $this->flash('success', 'Data anggota diperbarui.');
            } else {
                Anggota::create($d);
                log_aktivitas('anggota_tambah', "{$d['nis']} - {$d['nama']}");
                $this->flash('success', 'Anggota baru ditambahkan.');
            }
        }, $this->back('/anggota'), [1062 => 'NIS atau username sudah terdaftar.']);
    }

    public function delete(): void
    {
        $this->attempt(function () {
            $nama = Anggota::delete($this->int('id'));
            if ($nama !== null) {
                log_aktivitas('anggota_hapus', $nama);
                $this->flash('success', 'Anggota dihapus.');
            }
        }, $this->back('/anggota'), [1451 => 'Anggota memiliki riwayat peminjaman. Nonaktifkan saja, jangan dihapus.']);
    }
}
