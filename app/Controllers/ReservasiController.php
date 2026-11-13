<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Reservasi;

/** Reservasi buku: anggota (antrean sendiri) & staf (kelola antrean). */
class ReservasiController extends Controller
{
    public function index(): void
    {
        $this->view('reservasi/index', [
            'pageTitle' => 'Reservasi Saya', 'active' => 'reservasi',
            'rows' => Reservasi::daftarAnggota((int) user()['anggota_id']),
        ]);
    }

    public function buat(): void
    {
        $this->attempt(function () {
            $r = Reservasi::buat((int) user()['anggota_id'], $this->int('buku_id'));
            log_aktivitas('reservasi_buat', $r['judul']);
            $this->flash('success', 'Reservasi "' . $r['judul'] . '" masuk antrean.');
        }, $this->back('/'));
    }

    public function batal(): void
    {
        $this->attempt(function () {
            Reservasi::batal($this->int('id'), (int) user()['anggota_id']);
            log_aktivitas('reservasi_batal', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi dibatalkan.');
        }, $this->back('/reservasi'));
    }

    public function admin(): void
    {
        $this->view('reservasi/admin', [
            'pageTitle' => 'Reservasi Buku', 'active' => 'reservasi',
            'status' => $this->query('status', ''),
            'rows' => Reservasi::admin($this->query('status', '')),
        ]);
    }

    public function tandaiDiambil(): void
    {
        $this->attempt(function () {
            Reservasi::tandaiDiambil($this->int('id'));
            log_aktivitas('reservasi_diambil', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi ditandai diambil.');
        }, $this->back('/reservasi/admin'));
    }

    public function tandaiKedaluwarsa(): void
    {
        $this->attempt(function () {
            Reservasi::tandaiKedaluwarsa($this->int('id'));
            log_aktivitas('reservasi_kedaluwarsa', 'ID ' . $this->int('id'));
            $this->flash('success', 'Reservasi ditandai kedaluwarsa.');
        }, $this->back('/reservasi/admin'));
    }
}