<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Upload;
use App\Models\Buku;
use App\Models\Kategori;
use RuntimeException;

class BukuController extends Controller
{
    public function index(): void
    {
        $q    = $this->query('q');
        $kat  = (int) ($_GET['kat'] ?? 0);
        $page = page_param();
        [$rows, $total] = Buku::paginate($q, $kat, $page, per_page());

        $this->view('buku/index', [
            'pageTitle' => 'Data Buku', 'active' => 'buku',
            'rows' => $rows, 'total' => $total, 'page' => $page, 'q' => $q, 'kat' => $kat,
            'cats' => Kategori::options(), 'back' => current_path(),
            'extraJs' => ['js/cover.js'],
        ]);
    }

    /** Lembar label QR untuk dicetak dan ditempel di buku/rak. QR digambar di browser (public/assets/js/qr.js). */
    public function qr(): void
    {
        $q    = $this->query('q');
        $kat  = (int) ($_GET['kat'] ?? 0);
        $page = page_param();
        $per  = 48;
        [$rows, $total] = Buku::paginate($q, $kat, $page, $per);

        $this->view('buku/qr', [
            'pageTitle' => 'Label QR Buku', 'active' => 'buku',
            'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'q' => $q, 'kat' => $kat,
            'cats' => Kategori::options(),
            'extraJs' => ['js/qr.js', 'js/qr-label.js'],
        ]);
    }

    public function save(): void
    {
        $back = $this->back('/buku');
        $this->attempt(function () {
            $id   = $this->int('id');
            $d = [
                'kode'      => strtoupper($this->str('kode_buku')),
                'judul'     => $this->str('judul'),
                'penulis'   => $this->str('penulis'),
                'penerbit'  => $this->str('penerbit') ?: null,
                'tahun'     => $this->int('tahun') ?: null,
                'kategori'  => $this->int('kategori_id'),
                'total'     => $this->int('stok_total', -1),
                'deskripsi' => $this->str('deskripsi') ?: null,
            ];

            if ($d['kode'] === '' || $d['judul'] === '' || $d['penulis'] === '' || $d['kategori'] < 1) {
                throw new RuntimeException('Kode, judul, penulis, dan kategori wajib diisi.');
            }
            if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $d['kode'])) {
                throw new RuntimeException('Kode buku hanya boleh huruf, angka, dan tanda minus.');
            }
            if ($d['total'] < 0 || $d['total'] > 9999) {
                throw new RuntimeException('Jumlah eksemplar tidak valid.');
            }
            if ($d['tahun'] !== null && ($d['tahun'] < 1900 || $d['tahun'] > (int) date('Y') + 1)) {
                throw new RuntimeException('Tahun terbit tidak valid.');
            }
            if (Buku::kodeDipakai($d['kode'], $id)) {
                throw new RuntimeException('Kode buku sudah dipakai.');
            }

            // Cover: file baru (opsional) divalidasi dulu; "hapus_cover" = kembali ke sampul bawaan.
            $baru     = Upload::cover('cover');
            $hapus    = $this->int('hapus_cover') === 1;
            $coverLama = $id > 0 ? Buku::coverLama($id) : null;
            if ($baru !== null) {
                $d['cover'] = $baru;
            } elseif ($hapus) {
                $d['cover'] = null;
            }

            try {
                if ($id > 0) {
                    Buku::update($id, $d);
                } else {
                    Buku::create($d);
                }
            } catch (\Throwable $ex) {
                Upload::hapusCover($baru);   // jangan tinggalkan file yatim bila simpan gagal
                throw $ex;
            }

            if ($id > 0 && array_key_exists('cover', $d)) {
                Upload::hapusCover($coverLama);   // cover lama sudah tergantikan / dihapus
            }
            if ($id > 0) {
                log_aktivitas('buku_edit', "{$d['kode']} - {$d['judul']}");
                $this->flash('success', 'Data buku diperbarui.');
            } else {
                log_aktivitas('buku_tambah', "{$d['kode']} - {$d['judul']}");
                $this->flash('success', 'Buku baru ditambahkan.');
            }
        }, $back);
    }

    public function delete(): void
    {
        $this->attempt(function () {
            $id    = $this->int('id');
            $cover = Buku::coverLama($id);
            Buku::delete($id);
            Upload::hapusCover($cover);
            log_aktivitas('buku_hapus', 'ID ' . $id);
            $this->flash('success', 'Buku dihapus.');
        }, $this->back('/buku'), [1451 => 'Data tidak dapat dihapus karena sudah dipakai pada riwayat peminjaman.']);
    }
}
