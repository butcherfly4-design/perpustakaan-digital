<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Buku;
use App\Models\Wishlist;

/**
 * Wishlist peminjaman anggota + pintu masuk scan QR buku.
 * Wishlist hanya "daftar keinginan": stok dan transaksi baru berubah lewat alur pengajuan yang sudah ada
 * (/peminjaman/ajukan -> persetujuan petugas).
 */
class WishlistController extends Controller
{
    private function anggotaId(): int
    {
        return (int) user()['anggota_id'];
    }

    public function index(): void
    {
        $this->view('wishlist/index', [
            'pageTitle' => 'Wishlist Saya', 'active' => 'wishlist',
            'rows' => Wishlist::daftar($this->anggotaId()),
            'maks' => Wishlist::MAKS,
        ]);
    }

    public function tambah(): void
    {
        $this->attempt(function () {
            $r = Wishlist::tambah($this->anggotaId(), $this->int('buku_id'));
            if ($r['baru']) {
                $this->flash('success', '"' . $r['judul'] . '" disimpan ke wishlist.');
            } else {
                $this->flash('info', '"' . $r['judul'] . '" sudah ada di wishlist Anda.');
            }
        }, $this->back('/wishlist'));
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            $judul = Wishlist::hapus($this->anggotaId(), $this->int('buku_id'));
            $this->flash($judul !== null ? 'success' : 'info', $judul !== null ? '"' . $judul . '" dihapus dari wishlist.' : 'Buku itu sudah tidak ada di wishlist.');
        }, $this->back('/wishlist'));
    }

    /** Halaman pemindai. Input manual (tanpa JavaScript) dikirim lewat ?kode= lalu diteruskan ke /scan/{kode}. */
    public function scanner(): void
    {
        $kode = $this->query('kode');
        if ($kode !== '') {
            $this->redirect('/scan/' . rawurlencode(strtoupper($kode)));
        }
        // jsQR bersifat opsional: bila file-nya ada, ikut dimuat sebagai cadangan untuk browser tanpa BarcodeDetector.
        $js = [];
        if (is_file(ROOT_PATH . '/public/assets/js/vendor/jsQR.js')) {
            $js[] = 'js/vendor/jsQR.js';
        }
        $js[] = 'js/scan.js';
        $this->view('wishlist/scan', ['pageTitle' => 'Scan QR Buku', 'active' => 'scan', 'extraJs' => $js]);
    }

    /** Tujuan isi QR: /scan/{kode_buku}. Anggota melihat bukunya; staf dibawa ke Data Buku. */
    public function scan(string $kode): void
    {
        $kode = strtoupper(trim(rawurldecode($kode)));
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
            throw new HttpException(404, 'Kode buku tidak valid.');
        }
        $buku = Buku::findByKode($kode);
        if (!$buku) {
            $this->flash('error', 'Buku dengan kode ' . $kode . ' tidak ditemukan.');
            $this->redirect(is_role('anggota') ? '/scan' : '/buku');
        }
        if (!is_role('anggota')) {
            $this->redirect('/buku?q=' . rawurlencode($kode));
        }
        $aid = $this->anggotaId();
        $this->view('wishlist/hasil', [
            'pageTitle' => 'Hasil Scan', 'active' => 'scan',
            'buku' => $buku,
            'inWishlist' => Wishlist::ada($aid, (int) $buku['id']),
            'statusPinjam' => Wishlist::statusPinjam($aid, (int) $buku['id']),
            'back' => '/scan/' . $kode,
        ]);
    }
}
