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

    /** Unduh rincian transaksi periode terpilih sebagai CSV (UTF-8 + BOM agar ramah Excel). */
    public function export(): void
    {
        $today  = date('Y-m-d');
        $dari   = valid_date($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01', strtotime('-2 months'));
        $sampai = valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : $today;
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $detail = Peminjaman::laporan($dari, $sampai)['detail'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan-sirkulasi-' . $dari . '-sd-' . $sampai . '.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Kode Transaksi', 'Nama Anggota', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo',
            'Tanggal Kembali', 'Status', 'Hari Telat', 'Denda (Rp)', 'Status Denda', 'Catatan'], ',', '"', '');

        $status = ['dipinjam' => 'Dipinjam', 'dikembalikan' => 'Dikembalikan'];
        $denda  = ['tidak_ada' => 'Tidak ada', 'belum_bayar' => 'Belum bayar', 'lunas' => 'Lunas'];
        foreach ($detail as $r) {
            fputcsv($out, [
                self::sel($r['kode_transaksi']),
                self::sel($r['nama']),
                self::sel($r['judul']),
                $r['tgl_pinjam'],
                $r['tgl_jatuh_tempo'],
                $r['tgl_kembali'] ?? '',
                $status[$r['status']] ?? $r['status'],
                (int) $r['hari_telat'],
                (int) $r['denda'],
                $denda[$r['status_denda']] ?? $r['status_denda'],
                self::sel((string) ($r['catatan'] ?? '')),
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Awali sel berawalan =, +, -, @ dengan kutip agar tidak dieksekusi sebagai formula (CSV injection). */
    private static function sel(string $v): string
    {
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    }
}
