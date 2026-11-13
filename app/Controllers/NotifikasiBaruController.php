<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notifikasi;
use App\Models\NotifikasiService;
use App\Models\Pengaturan;
use RuntimeException;

/** Halaman daftar notifikasi + preferensi (NotifikasiController lama tidak diubah). */
class NotifikasiBaruController extends Controller
{
    public function index(): void
    {
        NotifikasiService::sweep();
        $uid = (int) user()['id'];
        $belum = $this->query('belum') === '1';
        $page = page_param();
        $per = per_page();
        [$rows, $total] = NotifikasiService::daftarUser($uid, $belum, $page, $per);
        $this->view('notifikasi/index', [
            'pageTitle' => 'Notifikasi', 'active' => 'notifikasi',
            'rows' => $rows, 'total' => $total, 'belum' => $belum,
            'belumCount' => Notifikasi::belumDibaca($uid),
            'isStaf' => is_role('admin', 'superadmin'),
            'pager' => pager($total, $page, $per, $belum ? ['belum' => 1] : []),
        ]);
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            NotifikasiService::hapusMilik($this->int('id'), (int) user()['id']);
            $this->flash('success', 'Notifikasi dihapus.');
        }, $this->back('/notifikasi'));
    }

    public function pengaturan(): void
    {
        $uid = (int) user()['id'];
        $this->view('notifikasi/pengaturan', [
            'pageTitle' => 'Pengaturan Notifikasi', 'active' => 'notifikasi',
            'pref' => NotifikasiService::pref($uid), 'isSuper' => is_role('superadmin'),
            'smtp' => [
                'host' => setting('smtp_host', ''), 'port' => setting('smtp_port', '587'),
                'user' => setting('smtp_user', ''), 'from' => setting('smtp_from', ''),
            ],
        ]);
    }

    public function simpanPengaturan(): void
    {
        $this->attempt(function () {
            $uid = (int) user()['id'];
            $alamat = $this->str('email_alamat');
            if ($alamat !== '' && !filter_var($alamat, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Alamat email tidak valid.');
            }
            NotifikasiService::simpanPref($uid, $alamat !== '' ? $alamat : null, isset($_POST['email']), isset($_POST['inapp']));
            if (is_role('superadmin')) {
                $pass = $this->str('smtp_pass');
                Pengaturan::saveMany([
                    'smtp_host' => $this->str('smtp_host'),
                    'smtp_port' => (string) max(1, (int) ($this->str('smtp_port') ?: 587)),
                    'smtp_user' => $this->str('smtp_user'),
                    'smtp_pass' => $pass !== '' ? $pass : setting('smtp_pass', ''),
                    'smtp_from' => $this->str('smtp_from'),
                ]);
            }
            $this->flash('success', 'Pengaturan notifikasi disimpan.');
        }, $this->back('/notifikasi/pengaturan'));
    }

    public function badge(): void
    {
        $this->json(['belum' => Notifikasi::belumDibaca((int) user()['id'])]);
    }
}