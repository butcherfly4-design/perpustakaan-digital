<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Anggota;
use App\Models\User;
use RuntimeException;

class AnggotaController extends Controller
{
    public function index(): void
    {
        $q    = $this->query('q');
        $page = page_param();
        [$rows, $total] = Anggota::paginate($q, $page, per_page());

        $impor = Session::get('impor_anggota');
        Session::forget('impor_anggota');

        $this->view('anggota/index', [
            'pageTitle' => 'Data Anggota', 'active' => 'anggota',
            'rows' => $rows, 'total' => $total, 'page' => $page, 'q' => $q, 'back' => current_path(),
            'impor' => $impor,
        ]);
    }

    public function save(): void
    {
        $this->attempt(function () {
            $id = $this->int('id');
            $d = [
                'nis'      => $this->str('nis'),
                'nama'     => $this->str('nama'),
                'kelas'    => $this->str('kelas'),
                'telepon'  => $this->str('telepon') ?: null,
                'username' => $this->str('username'),
                'password' => (string) ($_POST['password'] ?? ''),
                'status'   => ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
            ];

            if ($d['nis'] === '' || $d['nama'] === '' || $d['kelas'] === '' || $d['username'] === '') {
                throw new RuntimeException('NIS, nama, kelas, dan username wajib diisi.');
            }
            if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $d['username'])) {
                throw new RuntimeException('Username 4-30 karakter (huruf, angka, titik, underscore).');
            }
            if ($d['telepon'] !== null && !preg_match('/^[0-9+\-\s]{6,20}$/', $d['telepon'])) {
                throw new RuntimeException('Nomor telepon tidak valid.');
            }
            if ($id === 0 && strlen($d['password']) < 6) {
                throw new RuntimeException('Password minimal 6 karakter.');
            }
            if ($id > 0 && $d['password'] !== '' && strlen($d['password']) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }

            if ($id > 0) {
                Anggota::update($id, $d);
                log_aktivitas('anggota_edit', "{$d['nis']} - {$d['nama']}");
                $this->flash('success', 'Data anggota diperbarui.');
            } else {
                Anggota::create($d);
                log_aktivitas('anggota_tambah', "{$d['nis']} - {$d['nama']}");
                $this->flash('success', 'Anggota baru ditambahkan.');
            }
        }, $this->back('/anggota'), [1062 => 'NIS atau username sudah terdaftar.']);
    }

    public function delete(): void
    {
        $this->attempt(function () {
            $nama = Anggota::delete($this->int('id'));
            if ($nama !== null) {
                log_aktivitas('anggota_hapus', $nama);
                $this->flash('success', 'Anggota dihapus.');
            }
        }, $this->back('/anggota'), [1451 => 'Anggota memiliki riwayat peminjaman. Nonaktifkan saja, jangan dihapus.']);
    }

    /** Impor anggota massal dari CSV: validasi per baris, laporan kegagalan, satu transaksi. */
    public function import(): void
    {
        $back = $this->back('/anggota');
        try {
            $f = $_FILES['berkas'] ?? null;
            if (!is_array($f) || (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                throw new RuntimeException('Tidak ada berkas yang diunggah.');
            }
            if ((int) $f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException($this->pesanUpload((int) $f['error']));
            }
            if ((int) $f['size'] > 1048576) {
                throw new RuntimeException('Ukuran berkas melebihi batas 1 MB.');
            }
            if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'csv') {
                throw new RuntimeException('Berkas harus berformat .csv.');
            }
            if (!is_uploaded_file((string) $f['tmp_name'])) {
                throw new RuntimeException('Berkas unggahan tidak sah.');
            }

            [$valid, $gagal] = $this->parseCsvAnggota((string) $f['tmp_name']);

            if ($valid) {
                Anggota::importBatch($valid);
                log_aktivitas('anggota_impor', count($valid) . ' anggota via CSV');
            }

            Session::set('impor_anggota', ['sukses' => $valid, 'gagal' => $gagal]);
            if ($valid) {
                $msg = count($valid) . ' anggota berhasil diimpor.';
                if ($gagal) {
                    $msg .= ' ' . count($gagal) . ' baris dilewati.';
                }
                $this->flash('success', $msg);
            } else {
                $this->flash('info', 'Tidak ada baris yang diimpor. Periksa laporan baris dilewati di bawah.');
            }
        } catch (\PDOException $ex) {
            Anggota::rollback();
            $code = (int) ($ex->errorInfo[1] ?? 0);
            $this->flash('error', $code === 1062 ? 'NIS atau username sudah terdaftar. Impor dibatalkan.' : 'Terjadi kesalahan database saat impor.');
        } catch (RuntimeException $ex) {
            Anggota::rollback();
            $this->flash('error', $ex->getMessage());
        }
        $this->redirect($back);
    }

    /** Unduh template CSV impor (header + satu contoh baris). */
    public function template(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template-impor-anggota.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['nama', 'nis', 'kelas', 'telepon', 'username'], ',', '"', '');
        fputcsv($out, ['Budi Santoso', '12345', 'XI PPLG 1', '081234567890', 'budi.santoso'], ',', '"', '');
        fclose($out);
        exit;
    }

    /** Baca & validasi CSV; kembalikan [baris valid, baris gagal]. Baris valid sudah berisi password acak. */
    private function parseCsvAnggota(string $tmp): array
    {
        $h = fopen($tmp, 'r');
        if ($h === false) {
            throw new RuntimeException('Berkas tidak dapat dibaca.');
        }
        try {
            $first = fgets($h);
            if ($first === false || trim($first) === '') {
                throw new RuntimeException('Berkas CSV kosong.');
            }
            $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            rewind($h);

            $header = fgetcsv($h, 0, $delim, '"', '');
            if (!is_array($header)) {
                throw new RuntimeException('Baris header tidak terbaca.');
            }
            $map = [];
            foreach ($header as $i => $col) {
                $nama = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $col)));
                if ($nama !== '' && !isset($map[$nama])) {
                    $map[$nama] = $i;
                }
            }
            foreach (['nama', 'nis', 'kelas', 'username'] as $wajib) {
                if (!isset($map[$wajib])) {
                    throw new RuntimeException('Header harus memuat kolom nama, nis, kelas, telepon, username. Kolom "' . $wajib . '" tidak ditemukan.');
                }
            }
            $adaTelepon = isset($map['telepon']);

            $valid = [];
            $gagal = [];
            $lihatUser = [];
            $lihatNis  = [];
            $baris = 1;
            while (($row = fgetcsv($h, 0, $delim, '"', '')) !== false) {
                $baris++;
                if ($row === [null]) {
                    continue;
                }
                $get = fn(string $k): string => isset($map[$k]) ? trim((string) ($row[$map[$k]] ?? '')) : '';
                $nama     = $get('nama');
                $nis      = $get('nis');
                $kelas    = $get('kelas');
                $telepon  = $adaTelepon ? $get('telepon') : '';
                $username = $get('username');

                if ($nama === '' && $nis === '' && $kelas === '' && $telepon === '' && $username === '') {
                    continue;
                }

                $err = [];
                if ($nama === '') { $err[] = 'nama kosong'; } elseif (mb_strlen($nama) > 100) { $err[] = 'nama lebih dari 100 karakter'; }
                if ($nis === '') { $err[] = 'NIS kosong'; } elseif (mb_strlen($nis) > 20) { $err[] = 'NIS lebih dari 20 karakter'; }
                if ($kelas === '') { $err[] = 'kelas kosong'; } elseif (mb_strlen($kelas) > 30) { $err[] = 'kelas lebih dari 30 karakter'; }
                if ($telepon !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $telepon)) { $err[] = 'telepon tidak valid'; }
                if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) { $err[] = 'username 4-30 karakter (huruf, angka, titik, underscore)'; }

                $uKey = strtolower($username);
                if ($username !== '' && isset($lihatUser[$uKey])) { $err[] = 'username duplikat dalam berkas'; }
                if ($nis !== '' && isset($lihatNis[$nis])) { $err[] = 'NIS duplikat dalam berkas'; }
                if ($username !== '' && !isset($lihatUser[$uKey]) && User::findByUsername($username)) { $err[] = 'username sudah terdaftar'; }
                if ($nis !== '' && !isset($lihatNis[$nis]) && Anggota::findByNis($nis)) { $err[] = 'NIS sudah terdaftar'; }

                if ($err) {
                    $gagal[] = [
                        'baris'    => $baris,
                        'identitas' => $nama !== '' ? $nama : ($username !== '' ? $username : ($nis !== '' ? $nis : '(kosong)')),
                        'alasan'   => implode('; ', $err),
                    ];
                    continue;
                }

                $lihatUser[$uKey] = true;
                $lihatNis[$nis]   = true;
                $valid[] = [
                    'nama' => $nama, 'nis' => $nis, 'kelas' => $kelas,
                    'telepon' => $telepon !== '' ? $telepon : null,
                    'username' => $username, 'password' => $this->acakPassword(),
                ];
            }
            return [$valid, $gagal];
        } finally {
            fclose($h);
        }
    }

    private function acakPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $p = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < 10; $i++) {
            $p .= $alphabet[random_int(0, $max)];
        }
        return $p;
    }

    private function pesanUpload(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas yang diizinkan server.',
            UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan berkas unggahan.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh ekstensi PHP.',
            default => 'Gagal mengunggah berkas.',
        };
    }
}
