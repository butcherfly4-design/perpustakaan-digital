<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notifikasi;
use App\Models\Peminjaman;

/** Pinjam, kembali (hitung denda), perpanjang, bayar denda. Aturan bisnis ada di Model Peminjaman. */
class SirkulasiController extends Controller
{
    private const DB_ERR = [];

    public function index(): void
    {
        $this->view('sirkulasi/index', [
            'pageTitle' => 'Peminjaman & Pengembalian', 'active' => 'sirkulasi',
            'today'    => date('Y-m-d'),
            'tarif'    => (int) setting('denda_per_hari', 1000),
            'lama'     => (int) setting('lama_pinjam', 7),
            'maksPerp' => (int) setting('maks_perpanjang', 1),
            'aktif'    => Peminjaman::aktif(),
        ]);
    }

    public function pinjam(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::pinjam(
                $this->int('anggota_id'),
                $this->int('buku_id'),
                (string) ($_POST['tgl_pinjam'] ?? date('Y-m-d')),
                $this->str('catatan'),
                (int) user()['id']
            );
            log_aktivitas('pinjam', "{$r['kode']}: {$r['nama']} meminjam {$r['judul']}");
            $this->flash('success', "Peminjaman berhasil ({$r['kode']}). Jatuh tempo " . tgl($r['jatuh_tempo']) . '.');
        }, $this->back('/sirkulasi'), self::DB_ERR);
    }

    public function kembali(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::kembali($this->int('id'), isset($_POST['lunas']));
            Notifikasi::buat($r['user_id'], 'pengembalian_dikonfirmasi', 'Pengembalian dikonfirmasi', 'Pengembalian buku telah dikonfirmasi petugas.', '/riwayat');
            log_aktivitas('kembali', $r['kode'] . ($r['denda'] ? " denda {$r['denda']} ({$r['status_denda']})" : ''));
            $this->flash('success', 'Buku dikembalikan.' . ($r['denda']
                ? " Terlambat {$r['telat']} hari, denda " . rupiah($r['denda']) . ($r['status_denda'] === 'lunas' ? ' (lunas).' : ' (belum dibayar).')
                : ''));
        }, $this->back('/sirkulasi'), self::DB_ERR);
    }

    public function perpanjang(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::perpanjang($this->int('id'));
            log_aktivitas('perpanjang', $r['kode'] . ' → ' . $r['jatuh_tempo']);
            $this->flash('success', 'Diperpanjang sampai ' . tgl($r['jatuh_tempo']) . '.');
        }, $this->back('/sirkulasi'), self::DB_ERR);
    }

    public function bayar(): void
    {
        $this->attempt(function () {
            $id = $this->int('id');
            Peminjaman::bayarDenda($id);
            log_aktivitas('bayar_denda', 'ID transaksi ' . $id);
            $this->flash('success', 'Denda ditandai lunas.');
        }, $this->back('/riwayat'), self::DB_ERR);
    }

    /** Pengajuan selalu memakai anggota_id dari sesi, bukan input browser. */
    public function ajukan(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::ajukan((int) user()['anggota_id'], $this->int('buku_id'));
            foreach (Notifikasi::userIdsStaf() as $userId) {
                Notifikasi::buat($userId, 'pengajuan_peminjaman', 'Pengajuan peminjaman baru', user()['nama'] . ' mengajukan "' . $r['judul'] . '".', '/dashboard');
            }
            log_aktivitas('ajukan_pinjam', $r['kode'] . ': ' . $r['judul']);
            $this->flash('success', 'Pengajuan peminjaman dikirim dan menunggu persetujuan petugas.');
        }, $this->back('/'));
    }

    public function setujui(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::setujui($this->int('id'), (int) user()['id']);
            Notifikasi::buat($r['user_id'], 'peminjaman_disetujui', 'Peminjaman disetujui', 'Buku "' . $r['judul'] . '" dapat dipinjam sampai ' . tgl($r['jatuh_tempo']) . '.', '/dashboard');
            log_aktivitas('setujui_pinjam', $r['nama'] . ': ' . $r['judul']);
            $this->flash('success', 'Pengajuan peminjaman disetujui.');
        }, $this->back('/dashboard'));
    }

    public function tolak(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::tolak($this->int('id'), (int) user()['id']);
            Notifikasi::buat($r['user_id'], 'peminjaman_ditolak', 'Peminjaman ditolak', 'Pengajuan "' . $r['judul'] . '" ditolak. Silakan hubungi petugas untuk informasi lebih lanjut.', '/riwayat');
            log_aktivitas('tolak_pinjam', $r['nama'] . ': ' . $r['judul']);
            $this->flash('success', 'Pengajuan peminjaman ditolak.');
        }, $this->back('/dashboard'));
    }

    public function ajukanKembali(): void
    {
        $this->attempt(function () {
            $r = Peminjaman::ajukanKembali($this->int('id'), (int) user()['anggota_id']);
            foreach (Notifikasi::userIdsStaf() as $userId) {
                Notifikasi::buat($userId, 'pengajuan_pengembalian', 'Pengajuan pengembalian', user()['nama'] . ' mengajukan pengembalian "' . $r['judul'] . '".', '/sirkulasi');
            }
            log_aktivitas('ajukan_kembali', $r['judul']);
            $this->flash('success', 'Pengajuan pengembalian dikirim. Serahkan buku kepada petugas untuk dikonfirmasi.');
        }, $this->back('/dashboard'));
    }
}
