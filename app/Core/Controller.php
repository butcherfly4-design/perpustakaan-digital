<?php
namespace App\Core;

/** Controller dasar: helper view, redirect, JSON, input. */
abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'panel'): void
    {
        View::render($view, $data, $layout);
    }

    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected function redirect(string $path): void
    {
        redirect($path);
    }

    protected function flash(string $type, string $msg): void
    {
        Session::flash($type, $msg);
    }

    /** Tujuan redirect setelah POST; hanya path internal (anti open-redirect). */
    protected function back(string $default): string
    {
        return $this->safePath($_POST['back'] ?? '', $default);
    }

    /** Path internal yang aman dipakai untuk redirect (anti open-redirect); selain itu pakai $default. */
    protected function safePath($path, string $default): string
    {
        return (is_string($path) && preg_match('#^/[A-Za-z0-9_\-/]*(\?[A-Za-z0-9_=&%.+\-\[\]]*)?$#', $path) && strpos($path, '//') === false) ? $path : $default;
    }

    /**
     * Jalankan aksi POST dengan penanganan error seragam lalu redirect ke $back.
     *  - RuntimeException  -> pesan aturan bisnis/validasi ditampilkan apa adanya
     *  - PDOException      -> dipetakan lewat $dbErrors [kodeMySQL => pesan], default pesan umum
     * Transaksi yang masih terbuka otomatis di-rollback.
     */
    protected function attempt(callable $action, string $back, array $dbErrors = []): void
    {
        try {
            $action();
        } catch (\PDOException $ex) {
            Model::rollback();
            $code = (int) ($ex->errorInfo[1] ?? 0);
            $this->flash('error', $dbErrors[$code] ?? 'Terjadi kesalahan database.');
        } catch (\RuntimeException $ex) {
            if ($ex instanceof HttpException) {
                throw $ex;
            }
            Model::rollback();
            $this->flash('error', $ex->getMessage());
        }
        $this->redirect($back);
    }

    protected function str(string $key, string $default = ''): string
    {
        return trim((string) ($_POST[$key] ?? $default));
    }

    protected function int(string $key, int $default = 0): int
    {
        return (int) ($_POST[$key] ?? $default);
    }

    protected function query(string $key, string $default = ''): string
    {
        return trim((string) ($_GET[$key] ?? $default));
    }
}
