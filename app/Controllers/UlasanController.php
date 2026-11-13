<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Buku;
use App\Models\Ulasan;

/** Rating & review: halaman detail buku publik + kelola ulasan. */
class UlasanController extends Controller
{
    public function detail(string $kode): void
    {
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
            $this->flash('error', 'Kode buku tidak valid.');
            $this->redirect('/');
        }
        $buku = Buku::findByKode($kode);
        if (!$buku) {
            $this->flash('error', 'Buku tidak ditemukan.');
            $this->redirect('/');
        }
        $sort = $this->query('sort') === 'rating' ? 'rating' : 'terbaru';
        $u = user();
        $milik = ($u && $u['role'] === 'anggota') ? Ulasan::milik((int) $buku['id'], (int) $u['anggota_id']) : null;
        $this->view('ulasan/detail', [
            'pageTitle' => $buku['judul'], 'active' => 'katalog',
            'buku' => $buku, 'u' => $u, 'milik' => $milik, 'sort' => $sort,
            'ulasan' => Ulasan::daftar((int) $buku['id'], $sort),
            'ringkas' => Ulasan::ringkas((int) $buku['id']),
            'extraJs' => ['js/ulasan.js'],
        ], 'public');
    }

    public function simpan(): void
    {
        $this->attempt(function () {
            Ulasan::simpan((int) user()['anggota_id'], $this->int('buku_id'), $this->int('rating'), $this->str('komentar'));
            log_aktivitas('ulasan_simpan', 'buku #' . $this->int('buku_id'));
            $this->flash('success', 'Ulasan Anda tersimpan.');
        }, $this->back('/'));
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            Ulasan::hapus($this->int('id'), (int) user()['anggota_id']);
            log_aktivitas('ulasan_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'Ulasan dihapus.');
        }, $this->back('/'));
    }

    public function admin(): void
    {
        $status = $this->query('status', '');
        [$rows, $total] = Ulasan::admin($status, page_param(), per_page());
        $this->view('ulasan/admin', [
            'pageTitle' => 'Moderasi Ulasan', 'active' => 'ulasan',
            'rows' => $rows, 'total' => $total, 'status' => $status,
            'pager' => pager($total, page_param(), per_page(), ['status' => $status]),
        ]);
    }

    public function moderasi(): void
    {
        $this->attempt(function () {
            Ulasan::moderasi($this->int('id'), $this->str('aksi'));
            log_aktivitas('ulasan_moderasi', $this->str('aksi') . ' ID ' . $this->int('id'));
            $this->flash('success', 'Ulasan diperbarui.');
        }, $this->back('/ulasan/admin'));
    }

    public function api(int $bukuId): void
    {
        $this->json(Ulasan::ringkas($bukuId));
    }
}