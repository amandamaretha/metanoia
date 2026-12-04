<?php

namespace App\Support;

use App\Models\Penjualan;
use App\Models\Setoran;
use App\Services\KatalogSampah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekapSetoran
{
    public const KATEGORI_STANDAR = KatalogSampah::KATEGORI_VALID;

    /**
     * Ringkasan stok gudang (total masuk, terjual, sisa saat ini, progres, dan rincian proporsional 5 kategori).
     *
     * @return array{stokSaatIni: float, batasMinimumKg: float, progresPersen: float, kurangKg: float, rincianStok: array<string, float>}
     */
    public static function ringkasanStokGudang(): array
    {
        $batasMinimumKg = (float) config('metanoia.penjualan.batas_minimum_kg', 100);
        $totalBeratSetoran = (float) Setoran::terkonfirmasi()->sum('berat');
        $totalBeratPenjualan = (float) Penjualan::sum('total_berat');

        $stokSaatIni = max(0.0, round($totalBeratSetoran - $totalBeratPenjualan, 2));
        $progresPersen = $batasMinimumKg > 0 ? min(100.0, round(($stokSaatIni / $batasMinimumKg) * 100, 1)) : 0.0;
        $kurangKg = max(0.0, round($batasMinimumKg - $stokSaatIni, 2));

        $stokPerKat = Setoran::terkonfirmasi()
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->select('jenis_sampah.kategori', DB::raw('SUM(setoran.berat) as total_berat'))
            ->groupBy('jenis_sampah.kategori')
            ->pluck('total_berat', 'jenis_sampah.kategori')
            ->toArray();

        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];
        $masuk = array_fill_keys(self::KATEGORI_STANDAR, 0.0);
        foreach ($stokPerKat as $kat => $berat) {
            $key = in_array($kat, $known, true) ? $kat : 'Lainnya';
            $masuk[$key] += (float) $berat;
        }

        $masukTotal = array_sum($masuk);
        $rincianStok = array_fill_keys(self::KATEGORI_STANDAR, 0.0);

        if ($masukTotal > 0.0 && $stokSaatIni > 0.0) {
            $rasio = $stokSaatIni / $masukTotal;
            $kategoriTerbesar = 'Plastik';
            $nilaiTerbesar = -1.0;

            foreach (self::KATEGORI_STANDAR as $kat) {
                $rincianStok[$kat] = round($masuk[$kat] * $rasio, 2);
                if ($masuk[$kat] > $nilaiTerbesar) {
                    $nilaiTerbesar = $masuk[$kat];
                    $kategoriTerbesar = $kat;
                }
            }

            $selisih = round($stokSaatIni - array_sum($rincianStok), 2);
            if ($selisih !== 0.0) {
                $rincianStok[$kategoriTerbesar] = max(0.0, round($rincianStok[$kategoriTerbesar] + $selisih, 2));
            }
        }

        return [
            'stokSaatIni' => $stokSaatIni,
            'batasMinimumKg' => $batasMinimumKg,
            'progresPersen' => $progresPersen,
            'kurangKg' => $kurangKg,
            'rincianStok' => $rincianStok,
        ];
    }

    /**
     * Ekspresi SQL portabel (SQLite & MySQL) untuk fallback bagian_nasabah bila kolom DB null.
     */
    public static function fallbackNasabahSqlExpr(?int $persenNasabah = null): string
    {
        $persen = $persenNasabah ?? (int) config('metanoia.setoran.bagian_nasabah_persen', 90);

        if (DB::getDriverName() === 'sqlite') {
            return "(CAST((setoran.total_nilai * {$persen}) / 10000 AS INTEGER) * 100)";
        }

        return "(FLOOR((setoran.total_nilai * {$persen}) / 10000) * 100)";
    }

    /**
     * Ringkasan 4 metrik utama setoran terkonfirmasi pada rentang tanggal.
     *
     * @return array{jumlah_transaksi: int, total_berat: float, nilai_setoran: int, bagian_nasabah: int}
     */
    public static function ringkasanRentang(string $startDate, string $endDate): array
    {
        $fallbackExpr = self::fallbackNasabahSqlExpr();
        $query = Setoran::terkonfirmasi()->dalamRentangTanggal($startDate, $endDate);

        $row = (clone $query)->selectRaw(
            "COUNT(setoran.id) as jumlah_transaksi, COALESCE(SUM(setoran.berat), 0) as total_berat, COALESCE(SUM(setoran.total_nilai), 0) as nilai_setoran, COALESCE(SUM(COALESCE(setoran.bagian_nasabah, {$fallbackExpr})), 0) as bagian_nasabah"
        )->first();

        return [
            'jumlah_transaksi' => (int) ($row?->jumlah_transaksi ?? 0),
            'total_berat' => round((float) ($row?->total_berat ?? 0), 2),
            'nilai_setoran' => (int) ($row?->nilai_setoran ?? 0),
            'bagian_nasabah' => (int) ($row?->bagian_nasabah ?? 0),
        ];
    }

    /**
     * Hitung persentase perbandingan periode sekarang terhadap periode sebelumnya.
     *
     * @return array{status: string, persen: int|null, teks: string}
     */
    public static function perbandingan(float|int $sekarang, float|int $lalu): array
    {
        if ((float) $lalu <= 0.0) {
            return [
                'status' => 'tanpa_pembanding',
                'persen' => null,
                'teks' => '–',
            ];
        }

        $persen = (int) round(((($sekarang - $lalu) / $lalu) * 100));

        if ($persen > 0) {
            return [
                'status' => 'naik',
                'persen' => $persen,
                'teks' => "{$persen}%",
            ];
        }

        if ($persen < 0) {
            return [
                'status' => 'turun',
                'persen' => $persen,
                'teks' => abs($persen).'%',
            ];
        }

        return [
            'status' => 'tetap',
            'persen' => 0,
            'teks' => '0%',
        ];
    }

    /**
     * Agregat berat & nilai per kategori standar pada rentang tanggal.
     *
     * @return array{berat: array<string, float>, nilai: array<string, int>, max_berat: float}
     */
    public static function kategoriDalamRentang(string $startDate, string $endDate): array
    {
        $rows = Setoran::terkonfirmasi()
            ->dalamRentangTanggal($startDate, $endDate)
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->select(
                'jenis_sampah.kategori',
                DB::raw('SUM(setoran.berat) as total_berat'),
                DB::raw('SUM(setoran.total_nilai) as total_nilai')
            )
            ->groupBy('jenis_sampah.kategori')
            ->get();

        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];
        $berat = array_fill_keys(self::KATEGORI_STANDAR, 0.0);
        $nilai = array_fill_keys(self::KATEGORI_STANDAR, 0);

        foreach ($rows as $row) {
            $kat = in_array($row->kategori, $known, true) ? $row->kategori : 'Lainnya';
            $berat[$kat] += (float) $row->total_berat;
            $nilai[$kat] += (int) $row->total_nilai;
        }

        foreach ($berat as $k => $v) {
            $berat[$k] = round($v, 2);
        }

        $maxBerat = max(array_values($berat)) ?: 100.0;

        return [
            'berat' => $berat,
            'nilai' => $nilai,
            'max_berat' => (float) $maxBerat,
        ];
    }

    /**
     * Rincian setoran per jenis sampah pada rentang tanggal.
     * Setiap baris memenuhi bagian_nasabah + bagian_bsse === nilai_setoran dan dapat dijumlahkan ke total.
     */
    public static function rincianPerJenis(string $startDate, string $endDate): Collection
    {
        $fallbackExpr = self::fallbackNasabahSqlExpr();

        return Setoran::terkonfirmasi()
            ->dalamRentangTanggal($startDate, $endDate)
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
                DB::raw("SUM(COALESCE(setoran.bagian_nasabah, {$fallbackExpr})) as bagian_nasabah"),
                DB::raw("SUM(COALESCE(setoran.bagian_bsse, setoran.total_nilai - {$fallbackExpr})) as bagian_bsse")
            )
            ->groupBy('jenis_sampah.id', 'jenis_sampah.kode', 'jenis_sampah.nama', 'jenis_sampah.kategori')
            ->orderBy('jenis_sampah.nama')
            ->get();
    }

    /**
     * Agregat sampah masuk bulan berjalan per pekan (Pekan 1 - 5) dan kategori.
     *
     * @return array{nama_bulan: string, per_pekan: array<int, array<string, float>>, total_per_pekan: array<int, float>, max_bulanan: float}
     */
    public static function ringkasanBulananPerPekan(): array
    {
        $bulan = Periode::bulanBerjalan();
        $startOfMonth = $bulan['start'];
        $endOfMonth = $bulan['end'];
        $known = ['Plastik', 'Kertas', 'Logam', 'Kaca'];

        $perPekan = [];
        $totalPerPekan = [];
        $maxBulanan = 0.0;

        for ($pekan = 1; $pekan <= 5; $pekan++) {
            $pekanStart = $startOfMonth->copy()->addDays(($pekan - 1) * 7);
            $pekanEnd = $startOfMonth->copy()->addDays($pekan * 7 - 1);
            if ($pekanEnd->greaterThan($endOfMonth)) {
                $pekanEnd = $endOfMonth->copy();
            }

            if ($pekanStart->greaterThan($endOfMonth)) {
                $rowPekan = array_fill_keys(self::KATEGORI_STANDAR, 0.0);
                $perPekan[$pekan] = $rowPekan;
                $totalPerPekan[$pekan] = 0.0;
                continue;
            }

            $rows = Setoran::terkonfirmasi()
                ->dalamRentangTanggal($pekanStart->toDateString(), $pekanEnd->toDateString())
                ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
                ->select('jenis_sampah.kategori', DB::raw('SUM(setoran.berat) as total_berat'))
                ->groupBy('jenis_sampah.kategori')
                ->get();

            $rowPekan = array_fill_keys(self::KATEGORI_STANDAR, 0.0);
            foreach ($rows as $r) {
                $kat = in_array($r->kategori, $known, true) ? $r->kategori : 'Lainnya';
                $rowPekan[$kat] += (float) $r->total_berat;
            }

            foreach ($rowPekan as $k => $v) {
                $rowPekan[$k] = round($v, 2);
            }

            $perPekan[$pekan] = $rowPekan;
            $totalPerPekan[$pekan] = round(array_sum($rowPekan), 2);
            $maxBulanan = max($maxBulanan, max(array_values($rowPekan)));
        }

        return [
            'nama_bulan' => $bulan['nama_bulan'],
            'per_pekan' => $perPekan,
            'total_per_pekan' => $totalPerPekan,
            'max_bulanan' => $maxBulanan > 0 ? $maxBulanan : 100.0,
        ];
    }
}
