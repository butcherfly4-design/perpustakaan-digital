<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Backup;
use App\Models\BackupService;

/** Backup & restore database — superadmin saja. */
class BackupController extends Controller
{
    public function index(): void
    {
        $this->view('backup/index', [
            'pageTitle' => 'Backup & Restore', 'active' => 'backup',
            'rows' => Backup::daftar(),
        ]);
    }

    public function buat(): void
    {
        $this->attempt(function () {
            $r = BackupService::buat((int) user()['id']);
            log_aktivitas('backup_buat', $r['nama_file'] . ' (' . $r['ukuran'] . ' byte)');
            $this->flash('success', 'Backup dibuat: ' . $r['nama_file']);
        }, $this->back('/backup'));
    }

    public function download(int $id): void
    {
        $b = Backup::get($id);
        if (!$b || $b['status'] !== 'sukses' || !preg_match('/^backup-[0-9\-]+-[a-f0-9]{6}\.sql$/', (string) $b['nama_file'])) {
            $this->flash('error', 'Berkas backup tidak ditemukan.');
            $this->redirect('/backup');
        }
        $path = BackupService::storageDir() . '/' . $b['nama_file'];
        if (!is_file($path)) {
            $this->flash('error', 'Berkas backup hilang dari server.');
            $this->redirect('/backup');
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $b['nama_file'] . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function hapus(): void
    {
        $this->attempt(function () {
            $b = Backup::get($this->int('id'));
            if ($b && preg_match('/^backup-[0-9\-]+-[a-f0-9]{6}\.sql$/', (string) $b['nama_file'])) {
                @unlink(BackupService::storageDir() . '/' . $b['nama_file']);
            }
            Backup::hapus($this->int('id'));
            log_aktivitas('backup_hapus', 'ID ' . $this->int('id'));
            $this->flash('success', 'Backup dihapus.');
        }, $this->back('/backup'));
    }

    public function restore(): void
    {
        $this->attempt(function () {
            if (empty($_FILES['berkas']['tmp_name']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK) {
                throw new \RuntimeException('Unggah berkas .sql backup terlebih dahulu.');
            }
            if ($_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                throw new \RuntimeException('Berkas melebihi 20 MB.');
            }
            $isi = (string) file_get_contents($_FILES['berkas']['tmp_name']);
            $hasil = BackupService::restore($isi, (int) user()['id']);
            log_aktivitas('backup_restore', $hasil['ok'] ? 'sukses' : 'gagal: ' . $hasil['pesan']);
            if (!$hasil['ok']) {
                throw new \RuntimeException($hasil['pesan']);
            }
            $this->flash('success', 'Restore selesai. ' . $hasil['pesan']);
        }, $this->back('/backup'));
    }
}