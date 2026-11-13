<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Ebook;
use App\Models\Kategori;
use RuntimeException;

/** Katalog e-book (semua login), pembaca PDF, dan kelola e-book (staf). */
class EbookController extends Controller
{
    public function index(): void
    {
        [$rows, $total] = Ebook::paginate($this->query('q'), (int) ($this->query('kategori') ?: 0), page_param(), per_page());
        $this->view('ebook/index', [
            'pageTitle' => 'E-Book', 'active' => 'ebook',
            'rows' => $rows, 'total' => $total,
            'q' => $this->query('q'), 'kategori' => Kategori::withCount(),
            'katAktif' => (int) ($this->query('kategori') ?: 0),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q'), 'kategori' => (int) ($this->query('kategori') ?: 0)]),
        ]);
    }

    public function detail(int $id): void
    {
        $e = Ebook::find($id);
        if (!$e) { $this->flash('error', 'E-book tidak ditemukan.'); $this->redirect('/ebook'); }
        $this->view('ebook/detail', ['pageTitle' => $e['judul'], 'active' => 'ebook', 'e' => $e]);
    }

    public function baca(int $id): void
    {
        $e = Ebook::find($id);
        if (!$e) { $this->flash('error', 'E-book tidak ditemukan.'); $this->redirect('/ebook'); }
        $this->view('ebook/baca', ['pageTitle' => 'Baca: ' . $e['judul'], 'active' => 'ebook', 'e' => $e]);
    }

    public function stream(int $id): void
    {
        Ebook::catatBaca($id, (int) user()['id']);
        Ebook::stream($id);
    }

    public function admin(): void
    {
        [$rows, $total] = Ebook::paginate($this->query('q'), 0, page_param(), per_page());
        $this->view('ebook/admin', [
            'pageTitle' => 'Kelola E-Book', 'active' => 'ebook',
            'rows' => $rows, 'total' => $total, 'q' => $this->query('q'),
            'kategori' => Kategori::withCount(),
            'maksMb' => (int) setting('ebook_maks_mb', 20),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q')]),
        ]);
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            $id     = $this->int('id');
            $kode   = strtoupper($this->str('kode'));
            $judul  = $this->str('judul');
            $penulis = $this->str('penulis');
            if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
                throw new RuntimeException('Kode e-book tidak valid (huruf besar/angka/strip, 2-20 karakter).');
            }
            if ($judul === '' || $penulis === '') {
                throw new RuntimeException('Judul dan penulis wajib diisi.');
            }
            if (Ebook::kodeDipakai($kode, $id)) {
                throw new RuntimeException('Kode e-book sudah dipakai.');
            }
            $d = [
                'kode' => $kode, 'judul' => $judul, 'penulis' => $penulis,
                'penerbit' => $this->str('penerbit'), 'tahun' => (int) ($this->str('tahun') ?: 0) ?: null,
                'kategori' => $this->int('kategori'), 'deskripsi' => $this->str('deskripsi'),
            ];
            if ($this->int('kategori') < 1) {
                throw new RuntimeException('Pilih kategori e-book.');
            }

            $fileBaru = null;
            if (!empty($_FILES['file_pdf']['tmp_name']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
                $maks = max(1, (int) setting('ebook_maks_mb', 20)) * 1024 * 1024;
                if ($_FILES['file_pdf']['size'] > $maks) {
                    throw new RuntimeException('Ukuran PDF melebihi batas ' . setting('ebook_maks_mb', 20) . ' MB.');
                }
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($_FILES['file_pdf']['tmp_name']) !== 'application/pdf') {
                    throw new RuntimeException('Berkas harus berupa PDF asli.');
                }
                if (substr(file_get_contents($_FILES['file_pdf']['tmp_name'], false, null, 0, 5), 0, 5) !== '%PDF-') {
                    throw new RuntimeException('Berkas bukan PDF yang valid.');
                }
                $fileBaru = bin2hex(random_bytes(16)) . '.pdf';
                if (!move_uploaded_file($_FILES['file_pdf']['tmp_name'], Ebook::storageDir() . '/' . $fileBaru)) {
                    throw new RuntimeException('Gagal menyimpan berkas PDF.');
                }
                $d['file'] = $fileBaru;
                $d['ukuran'] = (int) $_FILES['file_pdf']['size'];
            } elseif ($id === 0) {
                throw new RuntimeException('Unggah berkas PDF untuk e-book baru.');
            }

            if ($id > 0) {
                $lama = Ebook::fileLama($id);
                Ebook::update($id, $d);
                if ($fileBaru && $lama && preg_match('/^[a-f0-9]{32}\.pdf$/', $lama)) {
                    @unlink(Ebook::storageDir() . '/' . $lama);
                }
            } else {
                Ebook::create($d);
            }
            log_aktivitas($id > 0 ? 'ebook_ubah' : 'ebook_tambah', $kode . ': ' . $judul);
            $this->flash('success', 'E-book tersimpan.');
        }, $this->back('/ebook/admin'));
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            Ebook::delete($this->int('id'));
            log_aktivitas('ebook_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'E-book dihapus.');
        }, $this->back('/ebook/admin'));
    }
}