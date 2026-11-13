<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Wishlist;

/** E-Catalog publik (tanpa login) + API JSON untuk live search. */
class CatalogController extends Controller
{
    public function index(): void
    {
        $this->view('catalog/index', [
            'kategori' => Kategori::withCount(), 'u' => user(), 'pageTitle' => 'E-Catalog', 'extraJs' => ['js/catalog.js'],
            // Menandai buku yang sudah ada di wishlist (hanya untuk anggota yang login).
            'wishlistIds' => is_role('anggota') ? Wishlist::idBuku((int) user()['anggota_id']) : [],
        ], 'public');
    }

    public function api(): void
    {
        $per  = 12;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Buku::catalog(
            $this->query('q'),
            (int) ($_GET['kategori'] ?? 0),
            ($_GET['tersedia'] ?? '') === '1',
            $page,
            $per
        );
        foreach ($rows as &$r) {
            $r['cover_url'] = cover_url($r['cover'] ?? null);
            unset($r['cover']);
        }
        unset($r);
        $this->json([
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / $per)),
            'data'  => $rows,
        ]);
    }
}
