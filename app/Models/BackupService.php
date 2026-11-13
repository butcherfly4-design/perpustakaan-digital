<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;
use Throwable;

/** Dump & restore murni PHP. Restore HANYA menerima dump buatan sistem ini (bertanda tangan). */
class BackupService extends Model
{
    public const TANDA = '-- PERPUSTAKAAN BACKUP v1';

    public static function storageDir(): string
    {
        $dir = ROOT_PATH . '/storage/backups';
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        if (!is_file($dir . '/.htaccess')) { file_put_contents($dir . '/.htaccess', "Require all denied\n"); }
        return $dir;
    }

    public static function buat(int $userId): array
    {
        $pdo = self::db();
        $tabel = array_map(static fn ($r) => (string) $r[0], $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM));
        $sql = self::TANDA . "\n-- Dibuat: " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tabel as $t) {
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = $pdo->query('SHOW CREATE TABLE ' . $q)->fetch(\PDO::FETCH_NUM);
            $sql .= "\nDROP TABLE IF EXISTS $q;\n" . $create[1] . ";\n";
            $st = $pdo->query('SELECT * FROM ' . $q);
            $batch = [];
            $flush = static function () use (&$batch, &$sql, $q): void {
                if ($batch) {
                    $sql .= "INSERT INTO $q VALUES\n" . implode(",\n", $batch) . ";\n";
                    $batch = [];
                }
            };
            while ($row = $st->fetch(\PDO::FETCH_NUM)) {
                $vals = array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 100) { $flush(); }
            }
            $flush();
        }
        $sql .= "\nSET FOREIGN_KEY_CHECKS=1;\n";

        $nama = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
        $path = self::storageDir() . '/' . $nama;
        if (file_put_contents($path, $sql) === false) {
            throw new RuntimeException('Gagal menulis berkas backup.');
        }
        $ukuran = (int) filesize($path);
        Backup::tambah(['nama_file' => $nama, 'ukuran' => $ukuran, 'dibuat_oleh' => $userId, 'status' => 'sukses', 'keterangan' => null]);
        return ['nama_file' => $nama, 'ukuran' => $ukuran];
    }

    /** Daftar pesan error; kosong = valid. */
    public static function validasi(string $isi): array
    {
        $err = [];
        if (!str_starts_with(ltrim($isi), self::TANDA)) {
            $err[] = 'Bukan berkas backup yang dibuat sistem ini.';
        }
        if (strlen($isi) > 20 * 1024 * 1024) {
            $err[] = 'Berkas melebihi 20 MB.';
        }
        $upper = strtoupper($isi);
        foreach (['DROP DATABASE', 'TRUNCATE', 'GRANT', 'INTO OUTFILE', 'LOAD_FILE', 'CREATE USER', 'CREATE DATABASE', 'ALTER USER', 'RENAME TABLE'] as $h) {
            if (str_contains($upper, $h)) {
                $err[] = 'Berisi pernyataan terlarang: ' . $h;
            }
        }
        return $err;
    }

    /** Pisahkan statement SQL dengan sadar-quote (string boleh berisi ';' dan newline). */
    private static function statements(string $isi): array
    {
        $out = [];
        $cur = '';
        $i = 0;
        $n = strlen($isi);
        while ($i < $n) {
            $c = $isi[$i];
            if ($c === '-' && substr($isi, $i, 2) === '--') {
                $i = strpos($isi, "\n", $i);
                if ($i === false) { break; }
                $i++;
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $q = $c;
                $cur .= $c;
                $i++;
                while ($i < $n) {
                    $cur .= $isi[$i];
                    if ($isi[$i] === '\\' && $i + 1 < $n) {
                        $cur .= $isi[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($isi[$i] === $q) { $i++; break; }
                    $i++;
                }
                continue;
            }
            if ($c === ';') {
                $s = trim($cur);
                if ($s !== '') { $out[] = $s; }
                $cur = '';
                $i++;
                continue;
            }
            $cur .= $c;
            $i++;
        }
        if (trim($cur) !== '') { $out[] = trim($cur); }
        return $out;
    }

    public static function restore(string $isi, int $userId): array
    {
        $err = self::validasi($isi);
        if ($err) {
            return ['ok' => false, 'pesan' => implode(' ', $err)];
        }
        // Wajib: backup pengaman sebelum menimpa.
        try {
            self::buat($userId);
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Gagal membuat backup pengaman: ' . $e->getMessage()];
        }

        $pdo = self::db();
        $n = 0;
        try {
            foreach (self::statements($isi) as $s) {
                $u = strtoupper(ltrim($s));
                $boleh = str_starts_with($u, 'SET ')
                    || str_starts_with($u, 'DROP TABLE IF EXISTS ')
                    || str_starts_with($u, 'CREATE TABLE')
                    || str_starts_with($u, 'INSERT INTO')
                    || str_starts_with($u, 'ALTER TABLE')
                    || str_starts_with($u, 'UPDATE ')
                    || str_starts_with($u, 'DELETE FROM');
                if (!$boleh) {
                    return ['ok' => false, 'pesan' => 'Pernyataan tidak diizinkan: ' . mb_substr($s, 0, 60)];
                }
                $pdo->exec($s);
                $n++;
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => "Gagal setelah $n pernyataan: " . $e->getMessage() . ' Gunakan backup pengaman untuk memulihkan.'];
        }
        return ['ok' => true, 'pesan' => "$n pernyataan berhasil dipulihkan."];
    }
}