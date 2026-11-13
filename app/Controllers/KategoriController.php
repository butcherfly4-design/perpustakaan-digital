<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Kategori;
use RuntimeException;

class KategoriController extends Controller
{
    public function index(): void
    {
        $this->view('kategori/index', [
            'pageTitle' => 'Kategori & Rak', 'active' => 'kategori',
            'rows' => Kategori::withStats(),
        ]);
    }

    public function save(): void
    {
        $this->attempt(function () {
            $id   = $this->int('id');
            $nama = $this->str('nama_kategori');
            $rak  = strtoupper($this->str('kode_rak'));
            $ket  = $this->str('keterangan') ?: null;

            if ($nama === '' || $rak === '') {
                throw new RuntimeException('Nama kategori dan kode rak wajib diisi.');
            }
            if (!preg_match('/^[A-Z0-9\-]{1,10}$/', $rak)) {
                throw new RuntimeException('Kode rak hanya huruf/angka (maks. 10 karakter).');
            }
            if ($id > 0) {
                Kategori::update($id, $nama, $rak, $ket);
                log_aktivitas('kategori_edit', $nama);
                $this->flash('success', 'Kategori diperbarui.');
            } else {
                Kategori::create($nama, $rak, $ket);
                log_aktivitas('kategori_tambah', $nama);
                $this->flash('success', 'Kategori ditambahkan.');
            }
        }, '/kategori', [1062 => 'Nama kategori sudah ada.']);
    }

    public function delete(): void
    {
        $this->attempt(function () {
            $id = $this->int('id');
            Kategori::delete($id);
            log_aktivitas('kategori_hapus', 'ID ' . $id);
            $this->flash('success', 'Kategori dihapus.');
        }, '/kategori', [1451 => 'Kategori tidak bisa dihapus karena masih dipakai oleh buku.']);
    }
}
