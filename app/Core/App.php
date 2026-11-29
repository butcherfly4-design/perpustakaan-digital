<?php
namespace App\Core;

use Throwable;

/**
 * Bootstrap aplikasi: autoload, konfigurasi, session, error handling, dispatch router.
 */
class App
{
    public function __construct()
    {
        spl_autoload_register(function (string $class): void {
            if (strpos($class, 'App\\') !== 0) {
                return;
            }
            $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });

        require APP_PATH . '/Core/helpers.php';

        date_default_timezone_set(Config::get('app.timezone', 'Asia/Jakarta'));
        $this->defineBaseUrl();
        Session::start();
    }

    /** BASE_URL otomatis: aman di root server maupun subfolder (mis. /perpustakaan-mvc). */
    private function defineBaseUrl(): void
    {
        $base = '';
        if (PHP_SAPI !== 'cli-server') {
            $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $base = preg_replace('#/public$#', '', $base);   // bila diakses lewat rewrite dari root proyek
        }
        define('BASE_URL', $base);
    }

    /** Path request relatif terhadap BASE_URL, contoh: "/buku". */
    private function requestPath(): string
    {
        $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        foreach ([BASE_URL . '/public', BASE_URL] as $prefix) {
            if ($prefix !== '' && strpos($uri, $prefix) === 0) {
                $uri = substr($uri, strlen($prefix));
                break;
            }
        }
        $uri = '/' . trim($uri, '/');
        return $uri === '/index.php' ? '/' : $uri;
    }

    public function run(): void
    {
        $this->securityHeaders($this->requestPath());
        $router = new Router();
        $r = $router;
        require APP_PATH . '/Config/routes.php';

        try {
            $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $this->requestPath());
        } catch (HttpException $e) {
            $this->renderError($e->getCode(), $e->getMessage(), $e->json);
        } catch (Throwable $e) {
            if (Config::get('app.debug')) {
                http_response_code(500);
                echo '<pre>' . e($e) . '</pre>';
                return;
            }
            error_log((string) $e);
            $this->renderError(500, 'Terjadi kesalahan pada server. Pastikan database sudah diimport dan konfigurasi di app/Config/database.php benar.');
        }
    }

    /**
     * Header keamanan dasar untuk semua respons HTML/API.
     * CSP mengizinkan skrip & gaya inline karena view memakai window.APP,
     * window.WISHLIST, dan handler onclick/onchange/onsubmit inline. Semua
     * aset (font, gambar, skrip) dimuat dari origin sendiri — tanpa CDN.
     * Respons biner (PDF e-book & unduhan backup) dilewati dari CSP agar
     * penampil PDF bawaan browser dan pengunduhan berkas tidak terganggu.
     */
    private function securityHeaders(string $path): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');

        if (preg_match('#^/(ebook/stream|backup/download)/#', $path)) {
            return;
        }

        $csp = "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: blob:; "
            . "font-src 'self'; "
            . "connect-src 'self'; "
            . "frame-src 'self'; "
            . "frame-ancestors 'self'; "
            . "base-uri 'self'; "
            . "form-action 'self'; "
            . "object-src 'none'";
        header('Content-Security-Policy: ' . $csp);
    }

    private function renderError(int $code, string $message, bool $json = false): void
    {
        http_response_code($code ?: 500);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
            return;
        }
        $titles = [403 => 'Akses ditolak', 404 => 'Halaman tidak ditemukan', 419 => 'Sesi kedaluwarsa', 500 => 'Kesalahan server'];
        View::render('errors/error', [
            'code'      => $code,
            'title'     => $titles[$code] ?? 'Terjadi kesalahan',
            'message'   => $message,
            'pageTitle' => $titles[$code] ?? 'Error',
            'bodyClass' => 'public',
        ], 'blank');
    }
}
