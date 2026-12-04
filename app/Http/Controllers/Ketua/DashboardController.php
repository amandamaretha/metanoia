<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Ketua (DFD 6.3 - Read-Only).
     */
    public function index(): View
    {
        $totalNasabah = Nasabah::count();
        $pekan = Periode::pekan(0);

        $ringkasan = RekapSetoran::ringkasanRentang($pekan['start_date'], $pekan['end_date']);
        $totalSetoranPekanIni = $ringkasan['jumlah_transaksi'];
        $totalBeratSampah = $ringkasan['total_berat'];
        $totalNilaiSetoran = $ringkasan['nilai_setoran'];

        // 1. Kategori Sampah Masuk Pekan Ini (Horizontal Bar Chart)
        $kategori = RekapSetoran::kategoriDalamRentang($pekan['start_date'], $pekan['end_date']);
        $kategoriData = $kategori['berat'];
        $maxKategori = $kategori['max_berat'];

        // 2. Ringkasan Sampah Masuk Bulan Berjalan (Vertical Bar Chart Pekan 1 - 5)
        $bulanan = RekapSetoran::ringkasanBulananPerPekan();
        $namaBulan = $bulanan['nama_bulan'];
        $ringkasanBulanan = $bulanan['per_pekan'];
        $maxBulanan = $bulanan['max_bulanan'];

        // 3. Aktivitas Terbaru (Setoran, Penarikan, Perubahan Petugas)
        $aktivitas = collect();

        $setoranTerbaru = Setoran::terkonfirmasi()
            ->with(['nasabah', 'jenisSampah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        foreach ($setoranTerbaru as $s) {
            $nama = e($s->nasabah->nama ?? '-');
            $kode = e($s->jenisSampah->kode ?? '-');
            $jenis = e($s->jenisSampah->nama ?? '-');
            $berat = (float) $s->berat;
            $nilai = number_format($s->total_nilai ?? 0, 0, ',', '.');
            $tglStr = $s->tanggal ? Carbon::parse($s->tanggal)->translatedFormat('l, d F Y') : '-';
            $tglSort = $s->tanggal ? Carbon::parse($s->tanggal)->format('Y-m-d') : '0000-00-00';
            $createdSort = $s->created_at ? $s->created_at->format('Y-m-d H:i:s') : '0000-00-00 00:00:00';

            $aktivitas->push([
                'icon' => 'fa-circle-plus',
                'color' => 'bg-green-100 text-green-600',
                'text' => "Setoran baru dari {$nama} sebesar <strong class=\"font-bold text-gray-900\">Rp{$nilai} ({$berat} kg · {$kode}- {$jenis})</strong>",
                'tanggal' => $tglStr,
                'sort_key' => sprintf('%s|%s|%010d', $tglSort, $createdSort, $s->id),
            ]);
        }

        $penarikanTerbaru = Penarikan::with('nasabah')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        foreach ($penarikanTerbaru as $p) {
            $nama = e($p->nasabah->nama ?? '-');
            $nominal = number_format($p->nominal, 0, ',', '.');
            $tglStr = $p->tanggal_pengajuan ? Carbon::parse($p->tanggal_pengajuan)->translatedFormat('l, d F Y') : '-';
            $tglSort = $p->tanggal_pengajuan ? Carbon::parse($p->tanggal_pengajuan)->format('Y-m-d') : '0000-00-00';
            $createdSort = $p->created_at ? $p->created_at->format('Y-m-d H:i:s') : '0000-00-00 00:00:00';

            $aktivitas->push([
                'icon' => 'fa-wallet',
                'color' => 'bg-amber-100 text-amber-600',
                'text' => "Pengajuan penarikan saldo dari <strong class=\"font-bold text-gray-900\">{$nama}</strong> sebesar <strong class=\"font-bold text-gray-900\">Rp. {$nominal}</strong>",
                'tanggal' => $tglStr,
                'sort_key' => sprintf('%s|%s|%010d', $tglSort, $createdSort, $p->id),
            ]);
        }

        $petugasTerbaru = Petugas::orderByDesc('updated_at')->orderByDesc('id')->take(5)->get();
        foreach ($petugasTerbaru as $pt) {
            $tglStr = $pt->updated_at ? Carbon::parse($pt->updated_at)->translatedFormat('l, d F Y') : '-';
            $tglSort = $pt->updated_at ? Carbon::parse($pt->updated_at)->format('Y-m-d') : '0000-00-00';
            $createdSort = $pt->updated_at ? $pt->updated_at->format('Y-m-d H:i:s') : '0000-00-00 00:00:00';

            $aktivitas->push([
                'icon' => 'fa-users',
                'color' => 'bg-blue-100 text-blue-600',
                'text' => "Pembaharuan data petugas <strong class=\"font-bold text-gray-900\">".e($pt->nama).'</strong>',
                'tanggal' => $tglStr,
                'sort_key' => sprintf('%s|%s|%010d', $tglSort, $createdSort, $pt->id),
            ]);
        }

        $semuaAktivitas = $aktivitas->sortByDesc('sort_key')->values();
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

        $setoranList = Setoran::terkonfirmasi()
            ->with(['nasabah', 'jenisSampah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $setoranJson = $setoranList->map(function ($s) {
            $tgl = $s->tanggal ? Carbon::parse($s->tanggal) : null;

            return [
                'id' => $s->id,
                'tanggal' => $tgl ? $tgl->translatedFormat('l, d F Y') : '-',
                'tanggal_iso' => $tgl ? $tgl->toDateString() : '',
                'timestamp' => $tgl ? $tgl->timestamp : 0,
                'created_ts' => $s->created_at ? $s->created_at->timestamp : 0,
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

        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];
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
