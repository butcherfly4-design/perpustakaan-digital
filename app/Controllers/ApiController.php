<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Anggota;
use App\Models\Buku;

/** API autocomplete internal (anggota & buku) untuk form sirkulasi. Route dilindungi middleware staf. */
class ApiController extends Controller
{
    public function cari(): void
    {
        $type = $this->query('type');
        $q    = $this->query('q');
        $out  = [];

        if ($type === 'anggota') {
            foreach (Anggota::search($q) as $r) {
                $out[] = [
                    'id'       => (int) $r['id'],
                    'label'    => $r['nama'] . ' (' . $r['nis'] . ')',
                    'sub'      => $r['kelas'] . ($r['status'] !== 'aktif' ? ' • NONAKTIF' : ''),
                    'disabled' => $r['status'] !== 'aktif',
                ];
            }
        } elseif ($type === 'buku') {
            foreach (Buku::search($q) as $r) {
                $out[] = [
                    'id'       => (int) $r['id'],
                    'label'    => $r['judul'] . ' [' . $r['kode_buku'] . ']',
                    'sub'      => $r['penulis'] . ' • stok ' . $r['stok'],
                    'disabled' => (int) $r['stok'] < 1,
                ];
            }
        }
        $this->json($out);
    }
}
