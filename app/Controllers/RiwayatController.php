<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Peminjaman;

class RiwayatController extends Controller
{
    public function index(): void
    {
        $isStaff = is_role('superadmin', 'admin');
        $f = [
            'q'      => $this->query('q'),
            'status' => $this->query('status'),
            'dari'   => valid_date($_GET['dari'] ?? '') ? $_GET['dari'] : '',
            'sampai' => valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : '',
        ];
        $page = page_param();
        // anggota hanya boleh melihat datanya sendiri
        [$rows, $total] = Peminjaman::riwayat($f, $isStaff ? null : (int) user()['anggota_id'], $page, per_page());

        $this->view('riwayat/index', [
            'pageTitle' => $isStaff ? 'Riwayat Transaksi' : 'Pinjaman Saya', 'active' => 'riwayat',
            'isStaff' => $isStaff, 'today' => date('Y-m-d'),
            'f' => $f, 'rows' => $rows, 'total' => $total, 'page' => $page, 'back' => current_path(),
        ]);
    }
}
