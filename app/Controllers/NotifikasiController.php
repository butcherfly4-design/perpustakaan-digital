<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notifikasi;

class NotifikasiController extends Controller
{
    public function baca(): void
    {
        $this->attempt(function () {
            Notifikasi::tandaiDibaca($this->int('id'), (int) user()['id']);
        }, $this->back('/dashboard'));
    }

    public function semuaBaca(): void
    {
        $this->attempt(function () {
            Notifikasi::semuaDibaca((int) user()['id']);
        }, $this->back('/dashboard'));
    }
}
