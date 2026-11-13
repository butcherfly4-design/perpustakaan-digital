<?php
namespace App\Models;

use App\Core\Model;
use RuntimeException;

/** Transaksi sirkulasi + semua query laporan/dashboard yang bersumber dari tabel peminjaman. */
class Peminjaman extends Model
{
    private const FROM = 'FROM peminjaman p JOIN anggota a ON a.id = p.anggota_id JOIN buku b ON b.id = p.buku_id';

    /* =============== Query baca =============== */

    /** Pinjaman aktif untuk halaman sirkulasi. */
    public static function aktif(): array
    {
        return self::all("SELECT p.id, p.kode_transaksi, p.tgl_pinjam, p.tgl_jatuh_tempo, p.perpanjangan,
                                 a.nama, a.nis, a.kelas, b.judul, b.kode_buku
                          " . self::FROM . "
                          WHERE p.status IN ('dipinjam', 'menunggu_pengembalian')
                          ORDER BY p.tgl_jatuh_tempo ASC, p.id ASC");
    }

    /** Riwayat dengan filter; $anggotaId != null membatasi ke satu anggota. */
    public static function riwayat(array $f, ?int $anggotaId, int $page, int $per): array
    {
        $c = [];
        $p = [];
        if ($anggotaId !== null) {
            $c[] = 'p.anggota_id = ?';
            $p[] = $anggotaId;
        }
        if ($f['q'] !== '') {
            $c[] = '(a.nama LIKE ? OR a.nis LIKE ? OR b.judul LIKE ? OR p.kode_transaksi LIKE ?)';
            array_push($p, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%");
        }
        if (in_array($f['status'], ['menunggu', 'dipinjam', 'menunggu_pengembalian', 'ditolak', 'dikembalikan'], true)) {
            $c[] = 'p.status = ?';
            $p[] = $f['status'];
        } elseif ($f['status'] === 'denda') {
            $c[] = "p.status_denda = 'belum_bayar'";
        }
        if ($f['dari'])   { $c[] = 'p.tgl_pinjam >= ?'; $p[] = $f['dari']; }
        if ($f['sampai']) { $c[] = 'p.tgl_pinjam <= ?'; $p[] = $f['sampai']; }
        $w = $c ? 'WHERE ' . implode(' AND ', $c) : '';

        $total = (int) self::value('SELECT COUNT(*) ' . self::FROM . " $w", $p);
        $rows  = self::all('SELECT p.*, a.nama, a.nis, b.judul, b.cover ' . self::FROM . " $w ORDER BY p.id DESC LIMIT " . (int) $per . ' OFFSET ' . self::offset($page, $per), $p);
        return [$rows, $total];
    }

    /* ---------- Dashboard anggota ---------- */
    public static function aktifAnggota(int $aid): array
    {
        return self::all("SELECT p.*, b.judul, b.kode_buku, b.cover FROM peminjaman p JOIN buku b ON b.id = p.buku_id
                          WHERE p.anggota_id = ? AND p.status IN ('dipinjam', 'menunggu_pengembalian') ORDER BY p.tgl_jatuh_tempo", [$aid]);
    }

    public static function ringkasanAnggota(int $aid): array
    {
        return self::one("SELECT COUNT(*) AS total,
                                 COALESCE(SUM(CASE WHEN status_denda='belum_bayar' THEN denda END),0) AS denda_belum
                          FROM peminjaman WHERE anggota_id = ?", [$aid]);
    }

    public static function pengajuanAnggota(int $aid, int $limit = 8): array
    {
        return self::all("SELECT p.*, b.judul, b.kode_buku, b.cover FROM peminjaman p JOIN buku b ON b.id = p.buku_id
                          WHERE p.anggota_id = ? AND p.status IN ('menunggu', 'menunggu_pengembalian', 'ditolak')
                          ORDER BY p.id DESC LIMIT " . (int) $limit, [$aid]);
    }

    public static function menungguPersetujuan(int $limit = 12): array
    {
        return self::all("SELECT p.*, a.nama, a.nis, a.kelas, b.judul, b.kode_buku " . self::FROM . "
                          WHERE p.status IN ('menunggu', 'menunggu_pengembalian') ORDER BY p.id ASC LIMIT " . (int) $limit);
    }

    /* ---------- Dashboard staf ---------- */
    public static function ringkasanStaf(string $today): array
    {
        return [
            'aktif'  => (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'"),
            'telat'  => (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < ?", [$today]),
            'unpaid' => (int) self::value("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE status_denda='belum_bayar'"),
            'menunggu' => (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE status IN ('menunggu','menunggu_pengembalian')"),
        ];
    }

    /** Tren peminjaman 6 bulan terakhir: ['2026-05' => n, ...]. */
    public static function trenEnamBulan(): array
    {
        $from = date('Y-m-01', strtotime('-5 months'));
        $map  = self::run("SELECT DATE_FORMAT(tgl_pinjam,'%Y-%m') AS ym, COUNT(*) AS n FROM peminjaman WHERE tgl_pinjam >= ? GROUP BY ym", [$from])
            ->fetchAll(\PDO::FETCH_KEY_PAIR);
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
            $trend[$ym] = (int) ($map[$ym] ?? 0);
        }
        return $trend;
    }

    public static function terbaru(int $limit = 6): array
    {
        return self::all('SELECT p.kode_transaksi, p.status, p.tgl_pinjam, a.nama, b.judul ' . self::FROM . ' ORDER BY p.id DESC LIMIT ' . (int) $limit);
    }

    /** Buat pengajuan anggota tanpa mengurangi stok. */
    public static function ajukan(int $aid, int $bid): array
    {
        if ($aid < 1 || $bid < 1) {
            throw new RuntimeException('Buku yang dipilih tidak valid.');
        }
        self::begin();
        $buku = self::one('SELECT id, judul, stok FROM buku WHERE id = ? FOR UPDATE', [$bid]);
        $ang = self::one('SELECT id, nama, status FROM anggota WHERE id = ? FOR UPDATE', [$aid]);
        if (!$buku || (int) $buku['stok'] < 1) {
            throw new RuntimeException('Buku tidak tersedia untuk dipinjam.');
        }
        if (!$ang || $ang['status'] !== 'aktif') {
            throw new RuntimeException('Akun anggota tidak aktif.');
        }
        $maks = max(1, (int) setting('maks_pinjam', 3));
        $berjalan = (int) self::value("SELECT COUNT(*) FROM peminjaman WHERE anggota_id=? AND status IN ('menunggu','dipinjam','menunggu_pengembalian')", [$aid]);
        if ($berjalan >= $maks) {
            throw new RuntimeException("Batas peminjaman tercapai: maksimal $maks buku sekaligus.");
        }
        if ((int) self::value("SELECT COUNT(*) FROM peminjaman WHERE anggota_id=? AND buku_id=? AND status IN ('menunggu','dipinjam','menunggu_pengembalian')", [$aid, $bid]) > 0) {
            throw new RuntimeException('Anda sudah mengajukan atau meminjam buku ini.');
        }
        $unpaid = (int) self::value("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE anggota_id=? AND status_denda='belum_bayar'", [$aid]);
        if ($unpaid > 0) {
            throw new RuntimeException('Lunasi denda terlebih dahulu sebelum mengajukan peminjaman.');
        }
        $kode = 'REQ-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        self::run("INSERT INTO peminjaman (kode_transaksi, anggota_id, buku_id, tgl_pinjam, tgl_jatuh_tempo, status, tgl_pengajuan) VALUES (?,?,?,CURDATE(),CURDATE(),'menunggu',NOW())", [$kode, $aid, $bid]);
        self::commit();
        return ['kode' => $kode, 'judul' => $buku['judul']];
    }

    /** Setujui pengajuan dan kurangi stok tepat satu kali. */
    public static function setujui(int $id, int $petugasId): array
    {
        $lama = max(1, (int) setting('lama_pinjam', 7));
        self::begin();
        $p = self::one("SELECT p.*, a.nama, a.status AS anggota_status, a.user_id, b.judul, b.stok FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id WHERE p.id=? FOR UPDATE", [$id]);
        if (!$p || $p['status'] !== 'menunggu') {
            throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
        }
        if ($p['anggota_status'] !== 'aktif' || (int) $p['stok'] < 1) {
            throw new RuntimeException('Pengajuan tidak dapat disetujui karena anggota tidak aktif atau stok habis.');
        }
        $maks = max(1, (int) setting('maks_pinjam', 3));
        if ((int) self::value("SELECT COUNT(*) FROM peminjaman WHERE anggota_id=? AND status IN ('dipinjam','menunggu_pengembalian')", [$p['anggota_id']]) >= $maks) {
            throw new RuntimeException("Anggota sudah mencapai batas $maks buku aktif.");
        }
        $tglP = date('Y-m-d');
        $tglJ = date('Y-m-d', strtotime("+$lama days"));
        self::run("UPDATE peminjaman SET status='dipinjam', petugas_id=?, tgl_pinjam=?, tgl_jatuh_tempo=?, tgl_disetujui=NOW() WHERE id=?", [$petugasId, $tglP, $tglJ, $id]);
        self::run('UPDATE buku SET stok=stok-1 WHERE id=? AND stok>0', [$p['buku_id']]);
        self::commit();
        return ['nama' => $p['nama'], 'judul' => $p['judul'], 'user_id' => (int) $p['user_id'], 'jatuh_tempo' => $tglJ];
    }

    public static function tolak(int $id, int $petugasId): array
    {
        self::begin();
        $p = self::one("SELECT p.id, p.status, a.nama, a.user_id, b.judul FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id WHERE p.id=? FOR UPDATE", [$id]);
        if (!$p || $p['status'] !== 'menunggu') {
            throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
        }
        self::run("UPDATE peminjaman SET status='ditolak', petugas_id=?, tgl_ditolak=NOW() WHERE id=?", [$petugasId, $id]);
        self::commit();
        return ['nama' => $p['nama'], 'judul' => $p['judul'], 'user_id' => (int) $p['user_id']];
    }

    public static function ajukanKembali(int $id, int $aid): array
    {
        self::begin();
        $p = self::one("SELECT p.id, p.status, b.judul FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.id=? AND p.anggota_id=? FOR UPDATE", [$id, $aid]);
        if (!$p || $p['status'] !== 'dipinjam') {
            throw new RuntimeException('Pinjaman tidak dapat diajukan untuk dikembalikan.');
        }
        self::run("UPDATE peminjaman SET status='menunggu_pengembalian', tgl_pengajuan_kembali=NOW() WHERE id=?", [$id]);
        self::commit();
        return ['judul' => $p['judul']];
    }

    public static function terlambat(string $today, int $limit = 6): array
    {
        return self::all("SELECT p.id, p.tgl_jatuh_tempo, a.nama, a.kelas, b.judul " . self::FROM . "
                          WHERE p.status='dipinjam' AND p.tgl_jatuh_tempo < ? ORDER BY p.tgl_jatuh_tempo LIMIT " . (int) $limit, [$today]);
    }

    /* ---------- Laporan ---------- */
    public static function laporan(string $dari, string $sampai): array
    {
        $r = [$dari, $sampai];
        return [
            'ringkasan' => self::one("SELECT COUNT(*) AS total,
                    COALESCE(SUM(status='dikembalikan'),0) AS kembali,
                    COALESCE(SUM(status='dipinjam'),0) AS aktif,
                    COALESCE(SUM(denda),0) AS denda,
                    COALESCE(SUM(CASE WHEN status_denda='lunas' THEN denda END),0) AS lunas,
                    COALESCE(SUM(CASE WHEN status_denda='belum_bayar' THEN denda END),0) AS belum
                    FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ?", $r),
            // Rekap bulanan (GROUP BY)
            'bulanan' => self::all("SELECT DATE_FORMAT(tgl_pinjam,'%Y-%m') AS ym, COUNT(*) AS total,
                    SUM(status='dikembalikan') AS kembali, SUM(status='dipinjam') AS aktif,
                    SUM(hari_telat > 0) AS telat, COALESCE(SUM(denda),0) AS denda
                    FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ?
                    GROUP BY ym ORDER BY ym", $r),
            // Buku terpopuler (INNER JOIN + GROUP BY)
            'top' => self::all("SELECT b.judul, k.nama_kategori, COUNT(*) AS n
                    FROM peminjaman p INNER JOIN buku b ON b.id = p.buku_id INNER JOIN kategori k ON k.id = b.kategori_id
                    WHERE p.tgl_pinjam BETWEEN ? AND ?
                    GROUP BY b.id, b.judul, k.nama_kategori ORDER BY n DESC, b.judul LIMIT 5", $r),
            // Anggota dengan denda terbanyak
            'topDenda' => self::all("SELECT a.nama, a.kelas, COUNT(*) AS n, SUM(p.denda) AS denda
                    FROM peminjaman p INNER JOIN anggota a ON a.id = p.anggota_id
                    WHERE p.tgl_pinjam BETWEEN ? AND ? AND p.denda > 0
                    GROUP BY a.id, a.nama, a.kelas ORDER BY denda DESC LIMIT 5", $r),
            'detail' => self::all("SELECT p.*, a.nama, b.judul FROM peminjaman p
                    INNER JOIN anggota a ON a.id = p.anggota_id INNER JOIN buku b ON b.id = p.buku_id
                    WHERE p.tgl_pinjam BETWEEN ? AND ? ORDER BY p.tgl_pinjam, p.id", $r),
        ];
    }

    /* =============== Logika bisnis sirkulasi =============== */
    /* Semua method di bawah memakai transaksi: BEGIN … SELECT … FOR UPDATE … COMMIT.
       Aturan yang dilanggar melempar RuntimeException (pesan ditampilkan ke pengguna). */

    public static function pinjam(int $aid, int $bid, string $tglP, string $catatan, int $petugasId): array
    {
        $lama = max(1, (int) setting('lama_pinjam', 7));
        $maks = max(1, (int) setting('maks_pinjam', 3));

        if ($aid < 1 || $bid < 1) {
            throw new RuntimeException('Pilih anggota dan buku dari daftar pencarian.');
        }
        if (!valid_date($tglP) || $tglP > date('Y-m-d')) {
            throw new RuntimeException('Tanggal pinjam tidak valid.');
        }
        $tglJ = date('Y-m-d', strtotime("$tglP +$lama days"));

        self::begin();

        $buku = self::one('SELECT id, judul, stok FROM buku WHERE id = ? FOR UPDATE', [$bid]);
        if (!$buku) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }
        if ((int) $buku['stok'] < 1) {
            throw new RuntimeException('Stok buku "' . $buku['judul'] . '" habis. Transaksi ditolak.');
        }

        $ang = self::one('SELECT id, nama, status FROM anggota WHERE id = ?', [$aid]);
        if (!$ang || $ang['status'] !== 'aktif') {
            throw new RuntimeException('Anggota tidak ditemukan atau tidak aktif.');
        }

        if ((int) self::value("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND status = 'dipinjam'", [$aid]) >= $maks) {
            throw new RuntimeException("Batas peminjaman tercapai: maksimal $maks buku sekaligus.");
        }
        if ((int) self::value("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND buku_id = ? AND status = 'dipinjam'", [$aid, $bid]) > 0) {
            throw new RuntimeException('Anggota masih meminjam judul yang sama.');
        }
        $unpaid = (int) self::value("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE anggota_id = ? AND status_denda = 'belum_bayar'", [$aid]);
        if ($unpaid > 0) {
            throw new RuntimeException('Anggota masih memiliki denda belum dibayar sebesar ' . rupiah($unpaid) . '.');
        }

        $kode = 'TRX-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        self::run("INSERT INTO peminjaman (kode_transaksi, anggota_id, buku_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, status, tgl_disetujui, catatan) VALUES (?,?,?,?,?,?, 'dipinjam', NOW(), ?)",
            [$kode, $aid, $bid, $petugasId, $tglP, $tglJ, $catatan ?: null]);
        self::run('UPDATE buku SET stok = stok - 1 WHERE id = ?', [$bid]);
        self::commit();

        return ['kode' => $kode, 'jatuh_tempo' => $tglJ, 'nama' => $ang['nama'], 'judul' => $buku['judul']];
    }

    public static function kembali(int $id, bool $lunas): array
    {
        $tarif = (int) setting('denda_per_hari', 1000);

        self::begin();
        $p = self::one("SELECT p.id, p.kode_transaksi, p.buku_id, p.anggota_id, p.tgl_jatuh_tempo, a.user_id FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id WHERE p.id = ? AND p.status IN ('dipinjam','menunggu_pengembalian') FOR UPDATE", [$id]);
        if (!$p) {
            throw new RuntimeException('Transaksi tidak ditemukan atau sudah dikembalikan.');
        }
        $today = date('Y-m-d');
        $telat = hari_telat($p['tgl_jatuh_tempo'], $today);
        $denda = $telat * $tarif;
        $sd    = $denda === 0 ? 'tidak_ada' : ($lunas ? 'lunas' : 'belum_bayar');

        self::run("UPDATE peminjaman SET status='dikembalikan', tgl_kembali=?, tgl_dikonfirmasi_kembali=NOW(), hari_telat=?, denda=?, status_denda=? WHERE id=?",
            [$today, $telat, $denda, $sd, $id]);
        self::run('UPDATE buku SET stok = stok + 1 WHERE id = ?', [$p['buku_id']]);
        self::commit();

        return ['kode' => $p['kode_transaksi'], 'telat' => $telat, 'denda' => $denda, 'status_denda' => $sd, 'user_id' => (int) $p['user_id']];
    }

    public static function perpanjang(int $id): array
    {
        $lama = max(1, (int) setting('lama_pinjam', 7));
        $maks = (int) setting('maks_perpanjang', 1);

        self::begin();
        $p = self::one("SELECT id, kode_transaksi, tgl_jatuh_tempo, perpanjangan FROM peminjaman WHERE id = ? AND status = 'dipinjam' FOR UPDATE", [$id]);
        if (!$p) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }
        if (hari_telat($p['tgl_jatuh_tempo']) > 0) {
            throw new RuntimeException('Peminjaman yang sudah terlambat tidak dapat diperpanjang. Kembalikan terlebih dahulu.');
        }
        if ((int) $p['perpanjangan'] >= $maks) {
            throw new RuntimeException("Batas perpanjangan ($maks kali) sudah tercapai.");
        }
        $baru = date('Y-m-d', strtotime($p['tgl_jatuh_tempo'] . " +$lama days"));
        self::run('UPDATE peminjaman SET tgl_jatuh_tempo=?, perpanjangan=perpanjangan+1 WHERE id=?', [$baru, $id]);
        self::commit();

        return ['kode' => $p['kode_transaksi'], 'jatuh_tempo' => $baru];
    }

    public static function bayarDenda(int $id): void
    {
        $st = self::run("UPDATE peminjaman SET status_denda='lunas' WHERE id=? AND status_denda='belum_bayar'", [$id]);
        if ($st->rowCount() === 0) {
            throw new RuntimeException('Tidak ada denda yang perlu dibayar pada transaksi ini.');
        }
    }
}
