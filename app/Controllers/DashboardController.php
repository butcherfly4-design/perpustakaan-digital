<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Notifikasi;
use App\Models\Peminjaman;

class DashboardController extends Controller
{
    public function index(): void
    {
        $today = date('Y-m-d');
        $tarif = (int) setting('denda_per_hari', 1000);

        if (is_role('anggota')) {
            $this->anggota($today, $tarif);
            return;
        }
        $this->staf($today, $tarif);
    }

    private function anggota(string $today, int $tarif): void
    {
        $aid   = (int) user()['anggota_id'];
        $aktif = Peminjaman::aktifAnggota($aid);
        $sum   = Peminjaman::ringkasanAnggota($aid);

        $late = 0;
        $dendaBerjalan = 0;
        foreach ($aktif as $r) {
            $t = hari_telat($r['tgl_jatuh_tempo'], $today);
            if ($t > 0) {
                $late++;
                $dendaBerjalan += $t * $tarif;
            }
        }
        $this->view('dashboard/anggota', [
            'pageTitle' => 'Dashboard', 'active' => 'dashboard',
            'today' => $today, 'tarif' => $tarif,
            'aktif' => $aktif, 'sum' => $sum, 'late' => $late, 'dendaBerjalan' => $dendaBerjalan,
            'pengajuan' => Peminjaman::pengajuanAnggota($aid),
            'notifikasi' => Notifikasi::terbaru((int) user()['id']),
            'notifikasiBelum' => Notifikasi::belumDibaca((int) user()['id']),
        ]);
    }

    private function staf(string $today, int $tarif): void
    {
        $trend = Peminjaman::trenEnamBulan();
        $this->view('dashboard/staf', [
            'pageTitle' => 'Dashboard', 'active' => 'dashboard',
            'today' => $today, 'tarif' => $tarif,
            'buku'    => Buku::stats(),
            'anggota' => Anggota::countAktif(),
            'stat'    => Peminjaman::ringkasanStaf($today),
            'trend'   => $trend,
            'maxT'    => max(1, max($trend)),
            'recent'  => Peminjaman::terbaru(6),
            'overdue' => Peminjaman::terlambat($today, 6),
            'pengajuan' => Peminjaman::menungguPersetujuan(),
            'notifikasi' => Notifikasi::terbaru((int) user()['id']),
            'notifikasiBelum' => Notifikasi::belumDibaca((int) user()['id']),
        ]);
    }
}
