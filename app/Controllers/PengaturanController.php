<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Pengaturan;
use RuntimeException;

class PengaturanController extends Controller
{
    /** kunci => [tipe, min, maks] */
    private const RULES = [
        'nama_sekolah'    => ['str', 3, 100],
        'nama_perpus'     => ['str', 3, 100],
        'denda_per_hari'  => ['int', 0, 1000000],
        'lama_pinjam'     => ['int', 1, 90],
        'maks_pinjam'     => ['int', 1, 20],
        'maks_perpanjang' => ['int', 0, 5],
    ];

    public function index(): void
    {
        $this->view('pengaturan/index', ['pageTitle' => 'Pengaturan Sistem', 'active' => 'pengaturan']);
    }

    public function update(): void
    {
        $this->attempt(function () {
            $vals = [];
            foreach (self::RULES as $key => [$type, $min, $max]) {
                $v = $this->str($key);
                if ($type === 'int') {
                    if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
                        throw new RuntimeException("Nilai '$key' harus angka $min - $max.");
                    }
                } elseif (mb_strlen($v) < $min || mb_strlen($v) > $max) {
                    throw new RuntimeException("Nilai '$key' wajib diisi ($min-$max karakter).");
                }
                $vals[$key] = $v;
            }
            Pengaturan::saveMany($vals);
            log_aktivitas('pengaturan', 'Pengaturan sistem diubah');
            $this->flash('success', 'Pengaturan disimpan.');
        }, '/pengaturan');
    }
}
