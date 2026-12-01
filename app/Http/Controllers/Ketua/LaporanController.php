<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Penjualan;
use App\Models\Setoran;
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
        // 1. Ringkasan Laporan Setoran
        $persenNasabah = (int) config('metanoia.setoran.bagian_nasabah_persen', 90);
        $fallbackNasabahExpr = DB::getDriverName() === 'sqlite'
            ? "(CAST((setoran.total_nilai * {$persenNasabah}) / 10000 AS INTEGER) * 100)"
            : "(FLOOR((setoran.total_nilai * {$persenNasabah}) / 10000) * 100)";

        $jumlahTransaksi = Setoran::count();
        $totalBerat = (float) Setoran::sum('berat');
        $nilaiSetoran = (int) Setoran::sum('total_nilai');
        $bagianNasabah = (int) Setoran::sum(DB::raw("COALESCE(setoran.bagian_nasabah, {$fallbackNasabahExpr})"));

        // 2. Kategori Setoran: Nilai & Berat
        $kategoriAggregates = DB::table('setoran')
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->select(
                'jenis_sampah.kategori',
                DB::raw('COUNT(setoran.id) as jumlah_transaksi'),
                DB::raw('SUM(setoran.berat) as total_berat'),
                DB::raw('SUM(setoran.total_nilai) as total_nilai')
            )
            ->groupBy('jenis_sampah.kategori')
            ->get()
            ->keyBy('kategori');

        $categories = ['Plastik', 'Kertas', 'Logam', 'Kaca', 'Lainnya'];
        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];

        $nilaiKategori = [];
        $beratKategori = [];
        $persenBeratKategori = [];

        $lainnyaNilai = 0;
        $lainnyaBerat = 0.0;
        foreach ($kategoriAggregates as $kat => $row) {
            if (in_array($kat, $known, true)) {
                $nilaiKategori[$kat] = (int) $row->total_nilai;
                $beratKategori[$kat] = (float) $row->total_berat;
            } else {
                $lainnyaNilai += (int) $row->total_nilai;
                $lainnyaBerat += (float) $row->total_berat;
            }
        }
        $nilaiKategori['Lainnya'] = $lainnyaNilai;
        $beratKategori['Lainnya'] = $lainnyaBerat;

        foreach ($categories as $kat) {
            $nilaiKategori[$kat] = $nilaiKategori[$kat] ?? 0;
            $beratKategori[$kat] = $beratKategori[$kat] ?? 0.0;
            $persenBeratKategori[$kat] = $totalBerat > 0 ? round(($beratKategori[$kat] / $totalBerat) * 100) : 0;
        }

        $maxNilaiKategori = max(array_values($nilaiKategori)) ?: 1;

        // 3. Tabel Rincian Setoran
        $rincianJenis = DB::table('setoran')
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->select(
                'jenis_sampah.id',
                'jenis_sampah.kode',
                'jenis_sampah.nama',
                'jenis_sampah.kategori',
                DB::raw('COUNT(setoran.id) as jumlah_transaksi'),
                DB::raw('SUM(setoran.berat) as total_berat'),
                DB::raw('ROUND(AVG(setoran.harga_per_kg)) as harga_per_kg'),
                DB::raw('SUM(setoran.total_nilai) as nilai_setoran'),
                DB::raw("SUM(COALESCE(setoran.bagian_nasabah, {$fallbackNasabahExpr})) as bagian_nasabah"),
                DB::raw("SUM(COALESCE(setoran.bagian_bsse, setoran.total_nilai - {$fallbackNasabahExpr})) as bagian_bsse")
            )
            ->groupBy('jenis_sampah.id', 'jenis_sampah.kode', 'jenis_sampah.nama', 'jenis_sampah.kategori')
            ->orderBy('jenis_sampah.nama')
            ->get();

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

        // 4. Tab Penjualan ke BSI
        $batasMinimumKg = (float) config('metanoia.penjualan.batas_minimum_kg', 100);
        $totalBeratSetoran = (float) Setoran::sum('berat');
        $totalBeratPenjualan = (float) Penjualan::sum('total_berat');

        $stokSaatIni = max(0.0, round($totalBeratSetoran - $totalBeratPenjualan, 2));
        $progresPersen = $batasMinimumKg > 0 ? min(100.0, round(($stokSaatIni / $batasMinimumKg) * 100, 1)) : 0.0;
        $kurangKg = max(0.0, round($batasMinimumKg - $stokSaatIni, 2));

        $rincianStok = [
            'Plastik' => (float) ($beratKategori['Plastik'] ?? 0.0),
            'Kertas' => (float) ($beratKategori['Kertas'] ?? 0.0),
            'Logam' => (float) ($beratKategori['Logam'] ?? 0.0),
            'Kaca' => (float) ($beratKategori['Kaca'] ?? 0.0),
            'Lainnya' => (float) ($beratKategori['Lainnya'] ?? 0.0),
        ];

        $penjualanList = Penjualan::latest('tanggal_pengangkutan')->latest('id')->get();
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
