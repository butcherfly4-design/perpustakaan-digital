<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Anggota;

/** Kartu anggota digital (siap cetak). Anggota hanya boleh melihat kartunya sendiri. */
class KartuController extends Controller
{
    public function show(string $id = '0'): void
    {
        $anggotaId = is_role('anggota') ? (int) user()['anggota_id'] : (int) $id;
        $a = Anggota::find($anggotaId);
        if (!$a) {
            throw new HttpException(404, 'Anggota tidak ditemukan.');
        }
        $this->view('kartu/show', ['pageTitle' => 'Kartu Anggota · ' . $a['nama'], 'a' => $a, 'bodyStyle' => 'display:grid;place-items:center;min-height:100vh;gap:1rem;align-content:center'], 'blank');
    }
}
