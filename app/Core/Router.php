<?php
namespace App\Core;

/** Router sederhana: pola path + method + middleware -> Controller@action. */
class Router
{
    private array $routes = [];

    public function get(string $path, string $handler, array $mw = []): void
    {
        $this->add('GET', $path, $handler, $mw);
    }

    public function post(string $path, string $handler, array $mw = []): void
    {
        $this->add('POST', $path, $handler, $mw);
    }

    private function add(string $method, string $path, string $handler, array $mw): void
    {
        // "/kartu/{id}" -> regex dengan named group
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'mw');
    }

    public function dispatch(string $method, string $path): void
    {
        $method  = strtoupper($method);
        $pathHit = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathHit = true;
            if ($route['method'] !== $method) {
                continue;
            }

            if ($method === 'POST') {
                Csrf::verify();
            }
            $this->runMiddleware($route['mw']);

            [$class, $action] = explode('@', $route['handler']);
            $class  = 'App\\Controllers\\' . $class;
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $class())->$action(...array_values($params));
            return;
        }

        throw new HttpException($pathHit ? 405 : 404, $pathHit ? 'Metode request tidak diizinkan.' : 'Halaman yang Anda cari tidak ada.');
    }

    private function runMiddleware(array $list): void
    {
        foreach ($list as $mw) {
            [$name, $arg] = array_pad(explode(':', $mw, 2), 2, '');
            switch ($name) {
                case 'guest':
                    if (Auth::user()) {
                        redirect('/dashboard');
                    }
                    break;
                case 'auth':
                    Auth::requireLogin();
                    break;
                case 'role':
                    Auth::requireRole(explode(',', $arg));
                    break;
            }
        }
    }
}
