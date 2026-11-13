<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Analitik;

/** Halaman analitik (staf) + API JSON untuk chart interaktif. */
class AnalitikController extends Controller
{
    public function index(): void
    {
        $this->view('analitik/index', [
            'pageTitle' => 'Analitik', 'active' => 'analitik',
            'extraJs' => ['js/analytics.js'],
        ]);
    }

    public function api(): void
    {
        [$dari, $sampai] = Analitik::rentang($this->query('dari'), $this->query('sampai'));
        $periode = $this->query('periode');
        if (!isset(Analitik::PERIODE[$periode])) { $periode = 'bulanan'; }
        $this->json([
            'dari' => $dari, 'sampai' => $sampai, 'periode' => $periode,
            'kpi' => Analitik::kpi($dari, $sampai),
            'seri' => Analitik::seri($dari, $sampai, $periode),
            'kategori' => Analitik::kategori($dari, $sampai),
            'topBuku' => Analitik::topBuku($dari, $sampai, 5),
            'topAnggota' => Analitik::topAnggota($dari, $sampai, 5),
        ]);
    }
}