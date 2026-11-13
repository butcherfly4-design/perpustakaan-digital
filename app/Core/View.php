<?php
namespace App\Core;

/** Render view (app/Views/*.php) di dalam sebuah layout (app/Views/layouts/*.php). */
class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'panel'): void
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        echo self::capture('layouts/' . $layout, $data + ['content' => $content]);
    }

    /** Render potongan view (partial) dan kembalikan sebagai string. */
    public static function capture(string $view, array $data = []): string
    {
        $file = APP_PATH . '/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new HttpException(500, "View '$view' tidak ditemukan.");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
