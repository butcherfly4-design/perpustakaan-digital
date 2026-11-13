<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Inventori;
use App\Models\Kategori;

/** Inventori buku: kondisi eksemplar, penyesuaian, riwayat, stok menipis. */
class InventoriController extends Controller
{
    public function index(): void
    {
        [$rows, $total] = Inventori::daftar($this->query('q'), (int) ($this->query('kategori') ?: 0), page_param(), per_page());
        $this->view('inventori/index', [
            'pageTitle' => 'Inventori', 'active' => 'inventori',
            'rows' => $rows, 'total' => $total,
            'q' => $this->query('q'), 'kategori' => Kategori::withCount(),
            'katAktif' => (int) ($this->query('kategori') ?: 0),
            'ringkasan' => Inventori::ringkasan(),
            'menipis' => Inventori::menipis(),
            'stokMin' => (int) setting('stok_minimum', 2),
            'pager' => pager($total, page_param(), per_page(), ['q' => $this->query('q'), 'kategori' => (int) ($this->query('kategori') ?: 0)]),
        ]);
    }

    public function sesuaikan(): void
    {
        $this->attempt(function () {
            Inventori::sesuaikan($this->int('buku_id'), $this->str('jenis'), $this->int('jumlah'), $this->str('keterangan'), (int) user()['id']);
            log_aktivitas('inventori_sesuaikan', $this->str('jenis') . ' x' . $this->int('jumlah') . ' buku #' . $this->int('buku_id'));
            $this->flash('success', 'Inventori diperbarui dan tercatat di riwayat.');
        }, $this->back('/inventori'));
    }

    public function riwayat(): void
    {
        $bukuId = (int) ($this->query('buku') ?: 0);
        [$rows, $total] = Inventori::riwayat($bukuId, page_param(), per_page());
        $this->view('inventori/riwayat', [
            'pageTitle' => 'Riwayat Inventori', 'active' => 'inventori',
            'rows' => $rows, 'total' => $total, 'bukuId' => $bukuId,
            'pager' => pager($total, page_param(), per_page(), ['buku' => $bukuId]),
        ]);
    }
}