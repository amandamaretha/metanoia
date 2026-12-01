<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Petugas;
use App\Models\Setoran;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Ketua (DFD 6.3 - Read-Only).
     */
    public function index(): View
    {
        $totalNasabah = Nasabah::count();

        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $setoranPekanIniQuery = Setoran::whereBetween('tanggal', [$startOfWeek, $endOfWeek]);
        $totalSetoranPekanIni = (clone $setoranPekanIniQuery)->count();
        $totalBeratSampah = (float) ((clone $setoranPekanIniQuery)->sum('berat') ?? 0);
        $totalNilaiSetoran = (int) ((clone $setoranPekanIniQuery)->sum('total_nilai') ?? 0);

        // 1. Kategori Sampah Masuk Pekan Ini (Horizontal Bar Chart)
        $categories = ['Plastik', 'Kertas', 'Logam', 'Kaca', 'Lainnya'];
        $kategoriPekanIni = DB::table('setoran')
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->whereBetween('setoran.tanggal', [$startOfWeek, $endOfWeek])
            ->select('jenis_sampah.kategori', DB::raw('SUM(setoran.berat) as total_berat'))
            ->groupBy('jenis_sampah.kategori')
            ->pluck('total_berat', 'jenis_sampah.kategori')
            ->toArray();

        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];
        $lainnyaBerat = 0.0;
        foreach ($kategoriPekanIni as $kat => $val) {
            if (! in_array($kat, $known, true)) {
                $lainnyaBerat += (float) $val;
            }
        }

        $kategoriData = [
            'Plastik' => (float) ($kategoriPekanIni['Plastik'] ?? 0),
            'Kertas' => (float) ($kategoriPekanIni['Kertas'] ?? 0),
            'Logam' => (float) ($kategoriPekanIni['Logam'] ?? 0),
            'Kaca' => (float) ($kategoriPekanIni['Kaca'] ?? 0),
            'Lainnya' => $lainnyaBerat,
        ];
        $maxKategori = max(array_values($kategoriData)) ?: 100;

        // 2. Ringkasan Sampah Masuk Bulan Berjalan (Vertical Bar Chart Pekan 1 - 5)
        $namaBulan = now()->translatedFormat('F');
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $ringkasanBulanan = [];
        $maxBulanan = 0;
        for ($pekan = 1; $pekan <= 5; $pekan++) {
            $pekanStart = (clone $startOfMonth)->addDays(($pekan - 1) * 7);
            $pekanEnd = (clone $startOfMonth)->addDays($pekan * 7 - 1);
            if ($pekanEnd->greaterThan($endOfMonth)) {
                $pekanEnd = clone $endOfMonth;
            }

            if ($pekanStart->greaterThan($endOfMonth)) {
                $ringkasanBulanan[$pekan] = ['Plastik' => 0, 'Kertas' => 0, 'Logam' => 0, 'Kaca' => 0, 'Lainnya' => 0];
                continue;
            }

            $pekanData = DB::table('setoran')
                ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
                ->whereBetween('setoran.tanggal', [$pekanStart->toDateString(), $pekanEnd->toDateString()])
                ->select('jenis_sampah.kategori', DB::raw('SUM(setoran.berat) as total_berat'))
                ->groupBy('jenis_sampah.kategori')
                ->pluck('total_berat', 'jenis_sampah.kategori')
                ->toArray();

            $pLainnya = 0.0;
            foreach ($pekanData as $k => $v) {
                if (! in_array($k, $known, true)) {
                    $pLainnya += (float) $v;
                }
            }

            $rowPekan = [
                'Plastik' => (float) ($pekanData['Plastik'] ?? 0),
                'Kertas' => (float) ($pekanData['Kertas'] ?? 0),
                'Logam' => (float) ($pekanData['Logam'] ?? 0),
                'Kaca' => (float) ($pekanData['Kaca'] ?? 0),
                'Lainnya' => $pLainnya,
            ];
            $ringkasanBulanan[$pekan] = $rowPekan;
            $maxBulanan = max($maxBulanan, max(array_values($rowPekan)));
        }
        $maxBulanan = $maxBulanan ?: 100;

        // 3. Aktivitas Terbaru (Setoran, Penarikan, Perubahan Petugas)
        $aktivitas = collect();

        $setoranTerbaru = Setoran::with(['nasabah', 'jenisSampah'])
            ->latest('tanggal')
            ->latest('id')
            ->take(10)
            ->get();

        foreach ($setoranTerbaru as $s) {
            $nama = e($s->nasabah->nama ?? '-');
            $kode = e($s->jenisSampah->kode ?? '-');
            $jenis = e($s->jenisSampah->nama ?? '-');
            $berat = (float) $s->berat;
            $nilai = number_format($s->total_nilai ?? 0, 0, ',', '.');
            $tglStr = $s->tanggal ? Carbon::parse($s->tanggal)->translatedFormat('l, d F Y') : '-';
            $ts = $s->created_at ? $s->created_at->timestamp : ($s->tanggal ? Carbon::parse($s->tanggal)->timestamp : 0);

            $aktivitas->push([
                'icon' => 'fa-circle-plus',
                'color' => 'bg-green-100 text-green-600',
                'text' => "Setoran baru dari {$nama} sebesar <strong class=\"font-bold text-gray-900\">Rp{$nilai} ({$berat} kg · {$kode}- {$jenis})</strong>",
                'tanggal' => $tglStr,
                'timestamp' => $ts,
            ]);
        }

        $penarikanTerbaru = Penarikan::with('nasabah')
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->take(10)
            ->get();

        foreach ($penarikanTerbaru as $p) {
            $nama = e($p->nasabah->nama ?? '-');
            $nominal = number_format($p->nominal, 0, ',', '.');
            $tglStr = $p->tanggal_pengajuan ? Carbon::parse($p->tanggal_pengajuan)->translatedFormat('l, d F Y') : '-';
            $ts = $p->created_at ? $p->created_at->timestamp : ($p->tanggal_pengajuan ? Carbon::parse($p->tanggal_pengajuan)->timestamp : 0);

            $aktivitas->push([
                'icon' => 'fa-wallet',
                'color' => 'bg-amber-100 text-amber-600',
                'text' => "Pengajuan penarikan saldo dari <strong class=\"font-bold text-gray-900\">{$nama}</strong> sebesar <strong class=\"font-bold text-gray-900\">Rp. {$nominal}</strong>",
                'tanggal' => $tglStr,
                'timestamp' => $ts,
            ]);
        }

        $petugasTerbaru = Petugas::latest('updated_at')->take(5)->get();
        foreach ($petugasTerbaru as $pt) {
            $tglStr = $pt->updated_at ? Carbon::parse($pt->updated_at)->translatedFormat('l, d F Y') : '-';
            $ts = $pt->updated_at ? $pt->updated_at->timestamp : 0;

            $aktivitas->push([
                'icon' => 'fa-users',
                'color' => 'bg-blue-100 text-blue-600',
                'text' => "Pembaharuan data petugas <strong class=\"font-bold text-gray-900\">".e($pt->nama).'</strong>',
                'tanggal' => $tglStr,
                'timestamp' => $ts,
            ]);
        }

        $semuaAktivitas = $aktivitas->sortByDesc('timestamp')->values();
        $aktivitasRingkas = $semuaAktivitas->take(5);

        // 4. Data Nasabah & Data Setoran untuk modal dan sub-tabel
        $nasabahList = Nasabah::with(['setoran', 'penarikan'])->orderBy('nama')->get();
        $nasabahJson = $nasabahList->map(function ($n) {
            $lastSetoran = $n->setoran()->latest('tanggal')->first();
            $lastPenarikan = $n->penarikan()->latest('tanggal_pengajuan')->first();

            return [
                'nik' => $n->nik,
                'nama' => $n->nama,
                'alamat' => $n->alamat ?? '-',
                'saldo' => 'Rp. '.number_format($n->saldo, 0, ',', '.'),
                'status' => $n->status === 'aktif' ? 'Aktif' : 'Non Aktif',
                'tgl_setoran' => $lastSetoran?->tanggal ? Carbon::parse($lastSetoran->tanggal)->translatedFormat('l, d F Y') : 'Tidak Ada Transaksi',
                'nominal_setoran' => $lastSetoran ? '+Rp. '.number_format($lastSetoran->total_nilai, 0, ',', '.') : '+Rp. 0',
                'tgl_penarikan' => $lastPenarikan?->tanggal_pengajuan ? Carbon::parse($lastPenarikan->tanggal_pengajuan)->translatedFormat('l, d F Y') : 'Tidak Ada Transaksi',
                'nominal_penarikan' => $lastPenarikan ? '-Rp. '.number_format($lastPenarikan->nominal, 0, ',', '.') : '-Rp. 0',
            ];
        })->values();

        $setoranList = Setoran::with(['nasabah', 'jenisSampah'])->latest('tanggal')->latest('id')->get();
        $setoranJson = $setoranList->map(function ($s) {
            $tgl = $s->tanggal ? Carbon::parse($s->tanggal) : null;

            return [
                'tanggal' => $tgl ? $tgl->translatedFormat('l, d F Y') : '-',
                'tanggal_iso' => $tgl ? $tgl->toDateString() : '',
                'timestamp' => $tgl ? $tgl->timestamp : 0,
                'nama' => $s->nasabah->nama ?? '-',
                'kode' => $s->jenisSampah->kode ?? '-',
                'jenis_nama' => $s->jenisSampah->nama ?? '-',
                'berat' => (float) $s->berat,
                'kategori' => $s->jenisSampah->kategori ?? '-',
                'harga' => 'Rp. '.number_format($s->harga_per_kg ?? 0, 0, ',', '.'),
                'nilai' => 'Rp. '.number_format($s->total_nilai ?? 0, 0, ',', '.'),
                'nilai_angka' => (int) ($s->total_nilai ?? 0),
            ];
        })->values();

        // 5. Statistik keseluruhan untuk detail Sampah Masuk & Setoran
        $totalSetoranSemua = $setoranList->count();
        $totalBeratSemua = round((float) $setoranList->sum('berat'), 2);
        $totalNilaiSemua = (int) $setoranList->sum('total_nilai');

        $kategoriSemua = [
            'Plastik' => 0.0,
            'Kertas' => 0.0,
            'Logam' => 0.0,
            'Kaca' => 0.0,
            'Lainnya' => 0.0,
        ];
        foreach ($setoranList as $s) {
            $kat = $s->jenisSampah->kategori ?? 'Lainnya';
            if (! in_array($kat, $known, true)) {
                $kat = 'Lainnya';
            }
            $kategoriSemua[$kat] += (float) $s->berat;
        }
        foreach ($kategoriSemua as $kat => $val) {
            $kategoriSemua[$kat] = round($val, 2);
        }
        $maxKategoriSemua = max(array_values($kategoriSemua)) ?: 100;

        $jenisTerbanyak = $setoranList
            ->groupBy(fn ($s) => $s->jenisSampah->nama ?? '-')
            ->map(fn ($group) => $group->sum('berat'))
            ->sortDesc()
            ->keys()
            ->first() ?? '-';

        return view('ketua.dashboard-ketua', compact(
            'totalNasabah',
            'totalSetoranPekanIni',
            'totalBeratSampah',
            'totalNilaiSetoran',
            'kategoriData',
            'maxKategori',
            'namaBulan',
            'ringkasanBulanan',
            'maxBulanan',
            'aktivitasRingkas',
            'semuaAktivitas',
            'nasabahJson',
            'setoranJson',
            'totalSetoranSemua',
            'totalBeratSemua',
            'totalNilaiSemua',
            'kategoriSemua',
            'maxKategoriSemua',
            'jenisTerbanyak'
        ));
    }
}
