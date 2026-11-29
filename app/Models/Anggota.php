<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

class Anggota extends Model
{
    public static function paginate(string $q, int $page, int $per): array
    {
        $w = '';
        $p = [];
        if ($q !== '') {
            $w = 'WHERE (a.nama LIKE ? OR a.nis LIKE ? OR a.kelas LIKE ? OR u.username LIKE ?)';
            $p = ["%$q%", "%$q%", "%$q%", "%$q%"];
        }
        $total = (int) self::value("SELECT COUNT(*) FROM anggota a JOIN users u ON u.id = a.user_id $w", $p);
        $rows  = self::all("SELECT a.*, u.username,
                    (SELECT COUNT(*) FROM peminjaman p WHERE p.anggota_id = a.id AND p.status = 'dipinjam') AS aktif
                    FROM anggota a JOIN users u ON u.id = a.user_id $w
                    ORDER BY a.nama LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    public static function find(int $id): ?array
    {
        return self::one('SELECT * FROM anggota WHERE id = ?', [$id]);
    }

    public static function findByNis(string $nis): ?array
    {
        return self::one('SELECT id FROM anggota WHERE nis = ?', [$nis]);
    }

    public static function profil(int $id): ?array
    {
        return self::one('SELECT nis, kelas, telepon FROM anggota WHERE id = ?', [$id]);
    }

    public static function updateTelepon(int $id, string $telepon): void
    {
        self::run('UPDATE anggota SET telepon=? WHERE id=?', [$telepon ?: null, $id]);
    }

    public static function findByUser(int $userId): ?array
    {
        return self::one('SELECT id, status FROM anggota WHERE user_id = ?', [$userId]);
    }

    /** Pendaftaran publik: akun anggota dan biodata selalu tersimpan atomik. */
    public static function daftarAnggota(string $nama, string $username, string $password, string $nis, string $kelas, string $telepon): void
    {
        self::begin();
        if (self::one('SELECT id FROM anggota WHERE nis=?', [$nis])) {
            throw new RuntimeException('NIS sudah terdaftar.');
        }
        if (User::findByUsername($username)) {
            throw new RuntimeException('Username sudah digunakan.');
        }
        $uid = User::createAnggotaAccount($nama, $username, $password, 'aktif');
        self::run('INSERT INTO anggota (user_id, nis, nama, kelas, telepon, status) VALUES (?,?,?,?,?,\'aktif\')', [$uid, $nis, $nama, $kelas, $telepon ?: null]);
        self::commit();
    }

    public static function countAktif(): int
    {
        return (int) self::value("SELECT COUNT(*) FROM anggota WHERE status='aktif'");
    }

    /** Autocomplete form sirkulasi. */
    public static function search(string $q): array
    {
        $like = "%$q%";
        return self::all('SELECT id, nis, nama, kelas, status FROM anggota WHERE nama LIKE ? OR nis LIKE ? ORDER BY nama LIMIT 8', [$like, $like]);
    }

    /** Buat anggota + akun login dalam satu transaksi. */
    public static function create(array $d): void
    {
        self::begin();
        $uid = User::createAnggotaAccount($d['nama'], $d['username'], $d['password'], $d['status']);
        self::run('INSERT INTO anggota (user_id, nis, nama, kelas, telepon, status) VALUES (?,?,?,?,?,?)',
            [$uid, $d['nis'], $d['nama'], $d['kelas'], $d['telepon'], $d['status']]);
        self::commit();
    }

    /** Impor banyak anggota yang sudah tervalidasi dalam SATU transaksi (semua atau tidak sama sekali). */
    public static function importBatch(array $rows): void
    {
        self::begin();
        try {
            foreach ($rows as $d) {
                $uid = User::createAnggotaAccount($d['nama'], $d['username'], $d['password'], 'aktif');
                self::run("INSERT INTO anggota (user_id, nis, nama, kelas, telepon, status) VALUES (?,?,?,?,?,'aktif')",
                    [$uid, $d['nis'], $d['nama'], $d['kelas'], $d['telepon']]);
            }
            self::commit();
        } catch (\Throwable $ex) {
            self::rollback();
            throw $ex;
        }
    }

    public static function update(int $id, array $d): void
    {
        self::begin();
        $a = self::find($id);
        if (!$a) {
            throw new RuntimeException('Anggota tidak ditemukan.');
        }
        User::updateAnggotaAccount((int) $a['user_id'], $d['nama'], $d['username'], $d['status'], $d['password']);
        self::run('UPDATE anggota SET nis=?, nama=?, kelas=?, telepon=?, status=? WHERE id=?',
            [$d['nis'], $d['nama'], $d['kelas'], $d['telepon'], $d['status'], $id]);
        self::commit();
    }

    /** Gagal (FK RESTRICT) bila anggota punya riwayat peminjaman. Mengembalikan nama anggota atau null. */
    public static function delete(int $id): ?string
    {
        $a = self::find($id);
        if (!$a) {
            return null;
        }
        self::begin();
        self::run('DELETE FROM anggota WHERE id = ?', [$id]);
        User::deleteById((int) $a['user_id']);
        self::commit();
        return $a['nama'];
    }
}
