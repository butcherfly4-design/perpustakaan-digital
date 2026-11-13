<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Rekomendasi;

/** Halaman rekomendasi personal anggota. */
class RekomendasiController extends Controller
{
    public function index(): void
    {
        $this->view('rekomendasi/index', [
            'pageTitle' => 'Rekomendasi', 'active' => 'rekomendasi',
            'sections' => Rekomendasi::untuk((int) user()['anggota_id']),
        ]);
    }
}