<?php
namespace App\Models;

use App\Core\Model;
use Throwable;

/** Otomasi notifikasi: dipanggil sekali per request dari panel.php. Anti-duplikat via notifikasi_log. */
class NotifikasiService extends Model
{
    public static function sweep(): void
    {
        try {
            self::pengingatJatuhTempo();
            self::keterlambatan();
            self::dendaBaru();
            Reservasi::sweep();
            self::pengumumanBaru();
        } catch (Throwable $e) {
            error_log('NotifikasiService::sweep gagal: ' . $e->getMessage());
        }
    }

    public static function daftarUser(int $userId, bool $belum, int $page, int $per): array
    {
        $w = $belum ? 'AND dibaca_at IS NULL' : '';
        $total = (int) self::value('SELECT COUNT(*) FROM notifikasi WHERE user_id=? ' . $w, [$userId]);
        $rows = self::all('SELECT * FROM notifikasi WHERE user_id=? ' . $w . ' ORDER BY id DESC LIMIT ' . (int) $per . ' OFFSET ' . self::offset($page, $per), [$userId]);
        return [$rows, $total];
    }

    public static function hapusMilik(int $id, int $userId): void
    {
        self::run('DELETE FROM notifikasi WHERE id=? AND user_id=?', [$id, $userId]);
    }

    public static function pref(int $userId): array
    {
        return self::one('SELECT * FROM notifikasi_pref WHERE user_id=?', [$userId]) ?? [];
    }

    public static function simpanPref(int $userId, ?string $alamat, bool $email, bool $inapp): void
    {
        self::run('INSERT INTO notifikasi_pref (user_id, email_alamat, email, inapp) VALUES (?,?,?,?)
                   ON DUPLICATE KEY UPDATE email_alamat=VALUES(email_alamat), email=VALUES(email), inapp=VALUES(inapp)',
            [$userId, $alamat, $email ? 1 : 0, $inapp ? 1 : 0]);
    }

    private static function sudah(string $kunci): bool
    {
        return (int) self::value('SELECT COUNT(*) FROM notifikasi_log WHERE kunci=?', [$kunci]) > 0;
    }

    private static function catat(string $kunci): void
    {
        self::run('INSERT IGNORE INTO notifikasi_log (kunci) VALUES (?)', [$kunci]);
    }

    /** Buat notifikasi sesuai preferensi user (in-app dan/atau email). */
    private static function kirim(int $userId, string $jenis, string $judul, string $pesan, string $url): void
    {
        $pref = self::one('SELECT email_alamat, email, inapp FROM notifikasi_pref WHERE user_id=?', [$userId]);
        $inapp = $pref ? (int) $pref['inapp'] : 1;
        if ($inapp) {
            // Kolom notifikasi: judul VARCHAR(120), pesan VARCHAR(255); judul buku bisa 200 karakter.
            Notifikasi::buat($userId, $jenis, mb_substr($judul, 0, 120), mb_substr($pesan, 0, 255), $url);
        }
        if ($pref && (int) $pref['email'] && $pref['email_alamat']) {
            Mailer::kirim((string) $pref['email_alamat'], $judul, $pesan);
        }
    }

    private static function pengingatJatuhTempo(): void
    {
        $rows = self::all("SELECT p.id, p.tgl_jatuh_tempo, a.user_id, b.judul
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id
                           WHERE p.status='dipinjam' AND p.tgl_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 1 DAY)");
        foreach ($rows as $r) {
            $kunci = 'reminder-' . $r['id'] . '-' . $r['tgl_jatuh_tempo'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            self::kirim((int) $r['user_id'], 'pengingat_jatuh_tempo', 'Jatuh tempo besok',
                'Buku "' . $r['judul'] . '" jatuh tempo besok (' . tgl($r['tgl_jatuh_tempo']) . '). Segera kembalikan atau perpanjang.', '/riwayat');
        }
    }

    private static function keterlambatan(): void
    {
        $tarif = (int) setting('denda_per_hari', 1000);
        $rows = self::all("SELECT p.id, p.tgl_jatuh_tempo, a.user_id, b.judul
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id JOIN buku b ON b.id=p.buku_id
                           WHERE p.status='dipinjam' AND p.tgl_jatuh_tempo < CURDATE()");
        foreach ($rows as $r) {
            $kunci = 'overdue-' . $r['id'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            $telat = hari_telat($r['tgl_jatuh_tempo']);
            self::kirim((int) $r['user_id'], 'keterlambatan', 'Peminjaman terlambat',
                'Buku "' . $r['judul'] . '" terlambat ' . $telat . ' hari. Denda berjalan ' . rupiah($telat * $tarif) . '.', '/riwayat');
        }
    }

    private static function dendaBaru(): void
    {
        $rows = self::all("SELECT p.id, p.kode_transaksi, p.denda, a.user_id
                           FROM peminjaman p JOIN anggota a ON a.id=p.anggota_id
                           WHERE p.status='dikembalikan' AND p.denda > 0 AND p.status_denda='belum_bayar'");
        foreach ($rows as $r) {
            $kunci = 'denda-' . $r['id'];
            if (self::sudah($kunci)) { continue; }
            self::catat($kunci);
            self::kirim((int) $r['user_id'], 'denda_diperbarui', 'Denda pengembalian',
                'Pengembalian ' . $r['kode_transaksi'] . ' dikenakan denda ' . rupiah((int) $r['denda']) . '. Silakan lunasi di perpustakaan.', '/riwayat');
        }
    }

    private static function pengumumanBaru(): void
    {
        $rows = self::all("SELECT id, judul, isi FROM pengumuman WHERE aktif=1");
        if (!$rows) { return; }
        $users = self::all("SELECT id FROM users WHERE status='aktif'");
        foreach ($rows as $p) {
            $pesan = mb_substr((string) $p['isi'], 0, 240);
            foreach ($users as $u) {
                $kunci = 'pengumuman-' . $p['id'] . '-' . $u['id'];
                if (self::sudah($kunci)) { continue; }
                self::catat($kunci);
                self::kirim((int) $u['id'], 'pengumuman', (string) $p['judul'], $pesan, '/notifikasi');
            }
        }
    }
}