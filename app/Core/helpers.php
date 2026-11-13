<?php
/** Fungsi bantu global (dipakai di Controller & View). */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;

const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/* ---------- Output & URL ---------- */
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL aset statis + ?v=<waktu ubah file>, supaya browser selalu memuat CSS/JS terbaru setelah diperbarui. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ROOT_PATH . '/public/assets/' . $path;
    $v    = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . $path) . $v;
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

/** Path + query string request saat ini (relatif BASE_URL) — dipakai sebagai tujuan "kembali" setelah POST. */
function current_path(): string
{
    $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    foreach ([BASE_URL . '/public', BASE_URL] as $prefix) {
        if ($prefix !== '' && strpos($uri, $prefix) === 0) {
            $uri = substr($uri, strlen($prefix));
            break;
        }
    }
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    return '/' . trim($uri, '/') . ($qs !== '' ? '?' . $qs : '');
}

/* ---------- Auth / session ---------- */
function user(): ?array
{
    return Auth::user();
}

function is_role(string ...$roles): bool
{
    return Auth::is(...$roles);
}

function role_label(string $role): string
{
    return Auth::label($role);
}

function csrf_field(): string
{
    return Csrf::field();
}

function flash(?string $type = null, ?string $msg = null): array
{
    return Session::flash($type, $msg);
}

/* ---------- Format ---------- */
function rupiah($n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function tgl(?string $d): string
{
    if (!$d) {
        return '-';
    }
    $t = strtotime($d);
    return date('j', $t) . ' ' . substr(BULAN[(int) date('n', $t)], 0, 3) . ' ' . date('Y', $t);
}

function bulan_tahun(string $ym): string
{
    [$y, $m] = explode('-', $ym);
    return BULAN[(int) $m] . ' ' . $y;
}

function valid_date(?string $d): bool
{
    if (!$d) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/** Jumlah hari terlambat (0 bila belum lewat jatuh tempo). */
function hari_telat(string $jatuhTempo, ?string $sampai = null): int
{
    $a = new DateTime($jatuhTempo);
    $b = new DateTime($sampai ?: date('Y-m-d'));
    return $b > $a ? (int) $a->diff($b)->days : 0;
}

function initials(string $s): string
{
    $s = trim(preg_replace('/[^\p{L}\p{N} ]/u', '', $s));
    $w = preg_split('/\s+/', $s);
    $r = mb_substr($w[0] ?? '?', 0, 1);
    if (count($w) > 1) {
        $r .= mb_substr($w[1], 0, 1);
    }
    return mb_strtoupper($r);
}

/* ---------- Cover buku ---------- */
/** URL publik cover, atau null bila buku belum punya cover / nama file tidak valid. */
function cover_url(?string $file): ?string
{
    return ($file && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $file)) ? url('uploads/covers/' . $file) : null;
}

/**
 * Thumbnail cover untuk tabel/daftar. Memakai gambar bila ada; bila tidak ada (atau gagal dimuat)
 * jatuh ke sampul gradien berisi inisial — sama dengan tampilan E-Catalog.
 * $b boleh baris buku (kunci id) atau baris peminjaman (kunci buku_id).
 */
function cover_thumb(array $b, string $class = 'sm'): string
{
    $url = cover_url($b['cover'] ?? null);
    $hue = ((int) ($b['buku_id'] ?? $b['id'] ?? 0) * 47) % 360;
    $out = '<div class="cover ' . e($class) . ($url ? ' has-img' : '') . '" style="--h:' . $hue . '"><span class="ini">' . e(initials((string) ($b['judul'] ?? ''))) . '</span>';
    if ($url) {
        $out .= '<img src="' . e($url) . '" alt="" loading="lazy" decoding="async" onerror="this.parentNode.classList.remove(\'has-img\');this.remove()">';
    }
    return $out . '</div>';
}

/* ---------- Pengaturan & log ---------- */
function setting(string $key, $default = '')
{
    return Pengaturan::get($key, $default);
}

function log_aktivitas(string $aksi, string $detail = ''): void
{
    LogAktivitas::add($aksi, $detail);
}

/* ---------- Pagination ---------- */
function per_page(): int
{
    return (int) Config::get('app.per_page', 10);
}

function page_param(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

function pager(int $total, int $page, int $per, array $query = []): string
{
    $pages = max(1, (int) ceil($total / $per));
    if ($pages <= 1) {
        return '';
    }
    $link = function (int $p, string $label, bool $active = false, bool $disabled = false) use ($query) {
        if ($disabled) {
            return '<span class="pg disabled">' . $label . '</span>';
        }
        $q = http_build_query(array_merge($query, ['page' => $p]));
        return '<a class="pg' . ($active ? ' active' : '') . '" href="?' . e($q) . '">' . $label . '</a>';
    };
    $out = '<nav class="pager" aria-label="Halaman">';
    $out .= $link($page - 1, '&lsaquo;', false, $page <= 1);
    $from = max(1, $page - 2);
    $to   = min($pages, $page + 2);
    if ($from > 1) {
        $out .= $link(1, '1') . ($from > 2 ? '<span class="pg gap">…</span>' : '');
    }
    for ($i = $from; $i <= $to; $i++) {
        $out .= $link($i, (string) $i, $i === $page);
    }
    if ($to < $pages) {
        $out .= ($to < $pages - 1 ? '<span class="pg gap">…</span>' : '') . $link($pages, (string) $pages);
    }
    $out .= $link($page + 1, '&rsaquo;', false, $page >= $pages);
    return $out . '</nav>';
}
