<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Nasabah;
use App\Models\Setoran;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan statistik, chart, dan transaksi terbaru pada dashboard pengelola.
     */
    public function index(): View
    {
        $totalNasabah = Nasabah::count();
        $pekan = Periode::pekan(0);

        $ringkasan = RekapSetoran::ringkasanRentang($pekan['start_date'], $pekan['end_date']);
        $totalSetoranPekanIni = $ringkasan['jumlah_transaksi'];
        $totalBeratSampah = $ringkasan['total_berat'];
        $totalNilaiSetoran = $ringkasan['nilai_setoran'];

        // Grafik 1: Kategori Sampah Masuk Pekan Ini (sumber dan periode identik dengan Laporan)
        $kategoriData = RekapSetoran::kategoriDalamRentang($pekan['start_date'], $pekan['end_date']);
        $kategoriLabels = array_keys($kategoriData['berat']);
        $kategoriNilai = array_values($kategoriData['berat']);

        // Grafik 2: Ringkasan Sampah Masuk Bulan Berjalan (locale id) per pekan
        $bulanan = RekapSetoran::ringkasanBulananPerPekan();
        $namaBulan = $bulanan['nama_bulan'];
        $ringkasanBulanLabels = array_map(fn ($p) => "Pekan {$p}", array_keys($bulanan['total_per_pekan']));
        $ringkasanBulanData = array_values($bulanan['total_per_pekan']);

        // Transaksi Terbaru: 5 baris setoran nyata terbaru (tanggal desc, created_at desc, id desc)
        $transaksiTerbaru = Setoran::terkonfirmasi()
            ->with(['nasabah', 'jenisSampah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        return view('dashboard.dashboard-pengelola', compact(
            'totalNasabah',
            'totalSetoranPekanIni',
            'totalBeratSampah',
            'totalNilaiSetoran',
            'kategoriLabels',
            'kategoriNilai',
            'namaBulan',
            'ringkasanBulanLabels',
            'ringkasanBulanData',
            'transaksiTerbaru'
        ));
    }
}
