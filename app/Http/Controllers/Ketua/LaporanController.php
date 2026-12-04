<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Penjualan;
use App\Models\Setoran;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /**
     * Tampilkan Laporan Ketua (DFD 6.4 - Read-Only: Tab Setoran & Penjualan).
     */
    public function index(): View
    {
        $pekan = Periode::pekan(0);

        // 1. Ringkasan Laporan Setoran Pekan Berjalan (identik dengan Dashboard & Laporan Pengelola)
        $ringkasan = RekapSetoran::ringkasanRentang($pekan['start_date'], $pekan['end_date']);
        $jumlahTransaksi = $ringkasan['jumlah_transaksi'];
        $totalBerat = $ringkasan['total_berat'];
        $nilaiSetoran = $ringkasan['nilai_setoran'];
        $bagianNasabah = $ringkasan['bagian_nasabah'];

        // 2. Kategori Setoran Pekan Berjalan: Nilai & Berat
        $katData = RekapSetoran::kategoriDalamRentang($pekan['start_date'], $pekan['end_date']);
        $categories = RekapSetoran::KATEGORI_STANDAR;
        $nilaiKategori = $katData['nilai'];
        $beratKategori = $katData['berat'];
        $persenBeratKategori = [];

        foreach ($categories as $kat) {
            $persenBeratKategori[$kat] = $totalBerat > 0 ? round(($beratKategori[$kat] / $totalBerat) * 100) : 0;
        }

        $maxNilaiKategori = max(array_values($nilaiKategori)) ?: 1;

        // 3. Tabel Rincian Setoran Pekan Berjalan
        $rincianJenis = RekapSetoran::rincianPerJenis($pekan['start_date'], $pekan['end_date']);

        $laporanSetoranJson = $rincianJenis->map(function ($row) {
            return [
                'jenis' => "{$row->nama} ({$row->kode})",
                'kategori' => $row->kategori,
                'transaksi' => (int) $row->jumlah_transaksi,
                'berat' => number_format((float) $row->total_berat, 1, ',', '.'),
                'harga' => number_format((float) $row->harga_per_kg, 0, ',', '.'),
                'nilai' => number_format((float) $row->nilai_setoran, 0, ',', '.'),
                'nasabah' => number_format((float) $row->bagian_nasabah, 0, ',', '.'),
                'bsse' => number_format((float) $row->bagian_bsse, 0, ',', '.'),
            ];
        })->values();

        // 4. Tab Penjualan ke BSI (Stok Gudang Kumulatif)
        $ringkasanStok = RekapSetoran::ringkasanStokGudang();
        $batasMinimumKg = $ringkasanStok['batasMinimumKg'];
        $stokSaatIni = $ringkasanStok['stokSaatIni'];
        $progresPersen = $ringkasanStok['progresPersen'];
        $kurangKg = $ringkasanStok['kurangKg'];
        $rincianStok = $ringkasanStok['rincianStok'];

        $penjualanList = Penjualan::orderByDesc('tanggal_pengangkutan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $laporanPenjualanJson = $penjualanList->map(function ($p) {
            return [
                'noTransaksi' => $p->nomor,
                'tanggal' => $p->tanggal_pengangkutan ? Carbon::parse($p->tanggal_pengangkutan)->format('d/m/Y') : '-',
                'berat' => number_format((float) $p->total_berat, 1, ',', '.'),
                'nilai' => number_format((float) $p->total_nilai, 0, ',', '.'),
            ];
        })->values();

        return view('ketua.laporan-ketua', compact(
            'jumlahTransaksi',
            'totalBerat',
            'nilaiSetoran',
            'bagianNasabah',
            'nilaiKategori',
            'maxNilaiKategori',
            'beratKategori',
            'persenBeratKategori',
            'laporanSetoranJson',
            'batasMinimumKg',
            'stokSaatIni',
            'progresPersen',
            'kurangKg',
            'rincianStok',
            'laporanPenjualanJson'
        ));
    }
}
