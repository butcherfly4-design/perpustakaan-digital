<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Peminjaman;

class LaporanController extends Controller
{
    public function index(): void
    {
        $today  = date('Y-m-d');
        $dari   = valid_date($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01', strtotime('-2 months'));
        $sampai = valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : $today;
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $this->view('laporan/index', [
            'pageTitle' => 'Laporan & Rekap', 'active' => 'laporan',
            'today' => $today, 'dari' => $dari, 'sampai' => $sampai,
        ] + Peminjaman::laporan($dari, $sampai));
    }
}
