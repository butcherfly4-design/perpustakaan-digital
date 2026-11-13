<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\LogAktivitas;

class LogController extends Controller
{
    public function index(): void
    {
        $per  = per_page() * 2;
        $page = page_param();
        $this->view('log/index', [
            'pageTitle' => 'Log Aktivitas', 'active' => 'log',
            'total' => LogAktivitas::count(), 'rows' => LogAktivitas::paginate($page, $per),
            'page' => $page, 'per' => $per,
        ]);
    }
}
