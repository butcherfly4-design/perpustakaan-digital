<?php
namespace App\Models;

use App\Core\HttpException;
use App\Core\Model;
use RuntimeException;

/** E-book PDF: metadata + penyimpanan aman di luar docroot + streaming guarded. */
class Ebook extends Model
{
    public static function storageDir(): string
    {
        $dir = ROOT_PATH . '/storage/ebooks';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!is_file($dir . '/.htaccess')) {
            file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    public static function paginate(string $q, int $kat, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($q !== '') {
            $c[] = '(e.judul LIKE ? OR e.penulis LIKE ? OR e.kode_ebook LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($kat > 0) { $c[] = 'e.kategori_id=?'; $p[] = $kat; }
        $w = $c ? 'WHERE ' . implode(' AND ', $c) : '';
        $total = (int) self::value("SELECT COUNT(*) FROM ebook e $w", $p);
        $rows = self::all("SELECT e.id, e.kode_ebook, e.judul, e.penulis, e.penerbit, e.tahun, e.deskripsi, e.jumlah_baca, e.kategori_id, e.ukuran, k.nama_kategori
                           FROM ebook e JOIN kategori k ON k.id=e.kategori_id
                           $w ORDER BY e.judul LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    public static function find(int $id): ?array
    {
        return self::one('SELECT e.*, k.nama_kategori FROM ebook e JOIN kategori k ON k.id=e.kategori_id WHERE e.id=?', [$id]);
    }

    public static function kodeDipakai(string $kode, int $exceptId): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM ebook WHERE kode_ebook=? AND id<>?', [$kode, $exceptId]) > 0;
    }

    public static function create(array $d): int
    {
        self::run('INSERT INTO ebook (kode_ebook, judul, penulis, penerbit, tahun, kategori_id, deskripsi, file_pdf, ukuran) VALUES (?,?,?,?,?,?,?,?,?)',
            [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['deskripsi'], $d['file'], $d['ukuran']]);
        return (int) self::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $set = 'kode_ebook=?, judul=?, penulis=?, penerbit=?, tahun=?, kategori_id=?, deskripsi=?';
        $par = [$d['kode'], $d['judul'], $d['penulis'], $d['penerbit'], $d['tahun'], $d['kategori'], $d['deskripsi']];
        if (array_key_exists('file', $d)) {
            $set .= ', file_pdf=?, ukuran=?';
            $par[] = $d['file'];
            $par[] = $d['ukuran'];
        }
        $par[] = $id;
        self::run("UPDATE ebook SET $set WHERE id=?", $par);
    }

    public static function delete(int $id): void
    {
        $e = self::find($id);
        if ($e && preg_match('/^[a-f0-9]{32}\.pdf$/', (string) $e['file_pdf'])) {
            @unlink(self::storageDir() . '/' . $e['file_pdf']);
        }
        self::run('DELETE FROM ebook WHERE id=?', [$id]);
    }

    public static function fileLama(int $id): ?string
    {
        $f = self::value('SELECT file_pdf FROM ebook WHERE id=?', [$id]);
        return $f ? (string) $f : null;
    }

    public static function catatBaca(int $ebookId, int $userId): void
    {
        self::run('INSERT INTO ebook_baca (ebook_id, user_id) VALUES (?,?)', [$ebookId, $userId]);
        self::run('UPDATE ebook SET jumlah_baca = jumlah_baca + 1 WHERE id=?', [$ebookId]);
    }

    /** Stream PDF dengan header aman. Dipanggil hanya lewat route ber-middleware auth. */
    public static function stream(int $id): void
    {
        $e = self::find($id);
        if (!$e) {
            throw new HttpException(404, 'E-book tidak ditemukan.');
        }
        $f = (string) $e['file_pdf'];
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $f)) {
            throw new HttpException(403, 'Akses berkas ditolak.');
        }
        $path = self::storageDir() . '/' . $f;
        if (!is_file($path)) {
            throw new HttpException(404, 'Berkas PDF tidak ditemukan di server.');
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $e['kode_ebook'] . '.pdf"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }
}