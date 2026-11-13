<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Pengumuman;

/** Kelola pengumuman (staf). Broadcast terjadi lewat NotifikasiService::sweep. */
class PengumumanController extends Controller
{
    public function index(): void
    {
        $this->view('pengumuman/index', [
            'pageTitle' => 'Pengumuman', 'active' => 'notifikasi',
            'rows' => Pengumuman::semua(),
        ]);
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            Pengumuman::buat($this->str('judul'), $this->str('isi'), (int) user()['id']);
            log_aktivitas('pengumuman_buat', $this->str('judul'));
            $this->flash('success', 'Pengumuman dibuat dan akan dikirim ke semua pengguna aktif.');
        }, $this->back('/pengumuman'));
    }

    public function nonaktifkan(): void
    {
        $this->attempt(function () {
            Pengumuman::nonaktifkan($this->int('id'));
            log_aktivitas('pengumuman_nonaktif', 'ID ' . $this->int('id'));
            $this->flash('success', 'Pengumuman dinonaktifkan.');
        }, $this->back('/pengumuman'));
    }
}