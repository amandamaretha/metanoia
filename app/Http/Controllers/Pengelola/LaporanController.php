<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Penjualan;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Tampilkan Laporan Setoran Nasabah (Tab 1: Setoran).
     */
    public function index(Request $request): View
    {
        $pekanIni = Periode::pekan(0);
        $startDate = $request->query('tanggal_mulai', $pekanIni['start_date']);
        $endDate = $request->query('tanggal_selesai', $pekanIni['end_date']);

        if ($request->filled('tanggal_mulai') || $request->filled('tanggal_selesai')) {
            $startCarbon = Carbon::parse($startDate, Periode::TIMEZONE)->startOfDay();
            $endCarbon = Carbon::parse($endDate, Periode::TIMEZONE)->endOfDay();
            $days = max(1, (int) $startCarbon->diffInDays($endCarbon) + 1);
            $prevEndDate = $startCarbon->copy()->subDay()->toDateString();
            $prevStartDate = $startCarbon->copy()->subDays($days)->toDateString();
        } else {
            $pekanLalu = Periode::pekan(-1);
            $prevStartDate = $pekanLalu['start_date'];
            $prevEndDate = $pekanLalu['end_date'];
        }

        // 1. Ringkasan Laporan Setoran (pekan ini vs pekan lalu dari sumber tunggal RekapSetoran)
        $ringkasan = RekapSetoran::ringkasanRentang($startDate, $endDate);
        $ringkasanLalu = RekapSetoran::ringkasanRentang($prevStartDate, $prevEndDate);
        $totalBerat = $ringkasan['total_berat'];

        $perbandingan = [
            'jumlah_transaksi' => RekapSetoran::perbandingan($ringkasan['jumlah_transaksi'], $ringkasanLalu['jumlah_transaksi']),
            'total_berat' => RekapSetoran::perbandingan($ringkasan['total_berat'], $ringkasanLalu['total_berat']),
            'nilai_setoran' => RekapSetoran::perbandingan($ringkasan['nilai_setoran'], $ringkasanLalu['nilai_setoran']),
            'bagian_nasabah' => RekapSetoran::perbandingan($ringkasan['bagian_nasabah'], $ringkasanLalu['bagian_nasabah']),
        ];

        // 2. Agregat per Kategori (Query, tanpa hitung di Blade)
        $kategoriAggregates = Setoran::terkonfirmasi()
            ->dalamRentangTanggal($startDate, $endDate)
            ->join('jenis_sampah', 'setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->select(
                'jenis_sampah.kategori',
                DB::raw('COUNT(setoran.id) as jumlah_transaksi'),
                DB::raw('SUM(setoran.berat) as total_berat'),
                DB::raw('SUM(setoran.total_nilai) as total_nilai')
            )
            ->groupBy('jenis_sampah.kategori')
            ->orderBy('jenis_sampah.kategori')
            ->get();

        $kategoriLabels = [];
        $kategoriNilai = [];
        $kategoriPersenBerat = [];

        foreach ($kategoriAggregates as $ka) {
            $kategoriLabels[] = $ka->kategori;
            $kategoriNilai[] = (int) $ka->total_nilai;
            $persen = $totalBerat > 0 ? round(($ka->total_berat / $totalBerat) * 100, 2) : 0;
            $kategoriPersenBerat[] = $persen;
        }

        // 3. Tabel Rincian per Jenis Sampah (dapat dijumlahkan tepat ke ringkasan total)
        $rincianJenis = RekapSetoran::rincianPerJenis($startDate, $endDate);

        return view('dashboard.laporan', compact(
            'ringkasan',
            'perbandingan',
            'kategoriAggregates',
            'kategoriLabels',
            'kategoriNilai',
            'kategoriPersenBerat',
            'rincianJenis',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Download Data: CSV streaming dengan perlindungan CSV injection.
     * Sel yang diawali karakter =, +, -, atau @ diberi awalan tanda kutip tunggal (').
     */
    public function downloadCsv(Request $request): StreamedResponse
    {
        $pekanIni = Periode::pekan(0);
        $startDate = $request->query('tanggal_mulai', $pekanIni['start_date']);
        $endDate = $request->query('tanggal_selesai', $pekanIni['end_date']);

        $rincianJenis = RekapSetoran::rincianPerJenis($startDate, $endDate);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"laporan-setoran-{$startDate}-sd-{$endDate}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($rincianJenis) {
            $handle = fopen('php://output', 'w');

            // BOM untuk UTF-8 compatibility di Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Baris Judul Header
            fputcsv($handle, [
                $this->sanitizeCsvCell('No'),
                $this->sanitizeCsvCell('Jenis Sampah'),
                $this->sanitizeCsvCell('Kategori'),
                $this->sanitizeCsvCell('Jumlah Transaksi'),
                $this->sanitizeCsvCell('Total Berat (Kg)'),
                $this->sanitizeCsvCell('Harga/Kg (Rp)'),
                $this->sanitizeCsvCell('Nilai Setoran (Rp)'),
                $this->sanitizeCsvCell('Bagian Nasabah'),
                $this->sanitizeCsvCell('Bagian BSSE'),
            ]);

            $no = 1;
            foreach ($rincianJenis as $row) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($no++),
                    $this->sanitizeCsvCell($row->nama.' ('.$row->kode.')'),
                    $this->sanitizeCsvCell($row->kategori),
                    $this->sanitizeCsvCell($row->jumlah_transaksi),
                    $this->sanitizeCsvCell(number_format((float) $row->total_berat, 2, ',', '.')),
                    $this->sanitizeCsvCell(number_format((float) $row->harga_per_kg, 0, ',', '.')),
                    $this->sanitizeCsvCell(number_format((float) $row->nilai_setoran, 0, ',', '.')),
                    $this->sanitizeCsvCell(number_format((float) $row->bagian_nasabah, 0, ',', '.')),
                    $this->sanitizeCsvCell(number_format((float) $row->bagian_bsse, 0, ',', '.')),
                ]);
            }

            fclose($handle);
        }, "laporan-setoran-{$startDate}-sd-{$endDate}.csv", $headers);
    }

    /**
     * Sanitasi sel CSV untuk perlindungan CSV Injection:
     * Sel yang diawali = + - @ diberi awalan tanda kutip tunggal (').
     */
    public function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) $value;

        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Tampilkan Laporan Penjualan ke BSI (Tab 2: Penjualan).
     */
    public function penjualanIndex(Request $request): View
    {
        $startDate = $request->query('tanggal_mulai', now()->startOfMonth()->toDateString());
        $endDate = $request->query('tanggal_selesai', now()->endOfMonth()->toDateString());

        $ringkasanStok = RekapSetoran::ringkasanStokGudang();
        $stokSaatIni = $ringkasanStok['stokSaatIni'];
        $batasMinimumKg = $ringkasanStok['batasMinimumKg'];
        $progresPersen = $ringkasanStok['progresPersen'];
        $kurangKg = $ringkasanStok['kurangKg'];
        $rincianStok = $ringkasanStok['rincianStok'];

        // Query Riwayat Penjualan dengan Filter Periode & Pencarian
        $query = Penjualan::whereDate('tanggal_pengangkutan', '>=', $startDate)
            ->whereDate('tanggal_pengangkutan', '<=', $endDate)
            ->orderByDesc('tanggal_pengangkutan')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $search = $request->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhere('tanggal_pengangkutan', 'like', "%{$search}%");
            });
        }

        $riwayatPenjualan = $query->paginate(15)->withQueryString();

        return view('dashboard.penjualan', compact(
            'stokSaatIni',
            'batasMinimumKg',
            'progresPersen',
            'kurangKg',
            'riwayatPenjualan',
            'rincianStok',
            'search',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Catat Penjualan Manual:
     * Simpan penjualan, nomor T00001 dibuat otomatis dari id setelah insert.
     */
    public function storePenjualan(Request $request): RedirectResponse
    {
        $penjualan = DB::transaction(function () use ($request) {
            $validated = $this->validasiPayloadPenjualan($request);

            $penjualan = Penjualan::create([
                'tanggal_pengangkutan' => $validated['tanggal_pengangkutan'],
                'total_berat' => $validated['total_berat'],
                'total_nilai' => $validated['total_nilai'],
            ]);

            TransaksiKeuangan::create([
                'petugas_id' => Auth::guard('petugas')->id(),
                'tanggal' => $validated['tanggal_pengangkutan'],
                'jenis' => 'pemasukan',
                'nominal' => $validated['total_nilai'],
                'keterangan' => 'Pemasukan dari penjualan sampah nomor ' . $penjualan->nomor,
            ]);

            return $penjualan;
        });

        return redirect()->route('pengelola.laporan.penjualan')
            ->with('success', "Penjualan berhasil dicatat dengan nomor {$penjualan->nomor}.");
    }

    /**
     * Detail Penjualan: Update data penjualan (tanggal, berat, total nilai).
     * Nomor transaksi tidak bisa diubah.
     */
    public function updatePenjualan(Request $request, Penjualan $penjualan): RedirectResponse
    {
        DB::transaction(function () use ($request, $penjualan) {
            $validated = $this->validasiPayloadPenjualan($request, $penjualan);

            // Perbarui hanya tanggal, berat, dan total nilai (nomor transaksi tidak bisa diubah)
            $penjualan->update([
                'tanggal_pengangkutan' => $validated['tanggal_pengangkutan'],
                'total_berat' => $validated['total_berat'],
                'total_nilai' => $validated['total_nilai'],
            ]);
        });

        return redirect()->route('pengelola.laporan.penjualan')
            ->with('success', "Data penjualan {$penjualan->nomor} berhasil diperbarui.");
    }

    /**
     * Normalisasi koma ke titik dan validasi berat (maks 2 desimal, <= stok tersedia) serta nilai penjualan.
     *
     * @return array<string, mixed>
     */
    protected function validasiPayloadPenjualan(Request $request, ?Penjualan $penjualanSaatIni = null): array
    {
        $rawBerat = str_replace(',', '.', trim((string) $request->input('total_berat', '')));
        $request->merge([
            'total_berat' => $rawBerat,
        ]);

        $batasMinimumKg = (float) config('metanoia.penjualan.batas_minimum_kg', 100);

        $validated = $request->validate([
            'tanggal_pengangkutan' => ['required', 'date'],
            'total_berat' => ['required', 'numeric', 'regex:/^\d+(\.\d{1,2})?$/', 'min:' . $batasMinimumKg],
            'total_nilai' => ['required', 'integer', 'min:0'],
        ], [
            'tanggal_pengangkutan.required' => 'Tanggal pengangkutan wajib diisi.',
            'total_berat.required' => 'Total berat sampah wajib diisi.',
            'total_berat.regex' => 'Total berat maksimal 2 angka di belakang koma.',
            'total_berat.min' => "Penjualan sampah ke BSI minimal {$batasMinimumKg} kg.",
            'total_nilai.required' => 'Total nilai penjualan wajib diisi.',
            'total_nilai.integer' => 'Total nilai penjualan harus berupa bilangan bulat.',
            'total_nilai.min' => 'Total nilai tidak boleh bernilai negatif.',
        ]);

        $totalBeratMasuk = (float) Setoran::terkonfirmasi()->sum('berat');
        $totalBeratTerjual = (float) Penjualan::when(
            $penjualanSaatIni,
            fn ($query) => $query->where('id', '!=', $penjualanSaatIni->id)
        )->sum('total_berat');
        $stokTersedia = max(0.0, round($totalBeratMasuk - $totalBeratTerjual, 2));

        $beratDimintaCenti = (int) round(((float) $validated['total_berat']) * 100);
        $stokTersediaCenti = (int) round($stokTersedia * 100);

        if ($beratDimintaCenti > $stokTersediaCenti) {
            throw ValidationException::withMessages([
                'total_berat' => 'Total berat penjualan melebihi stok tersedia (' . number_format($stokTersedia, 2, ',', '.') . ' Kg).',
            ]);
        }

        return $validated;
    }

    /**
     * Hapus Penjualan:
     * Soft delete dan catat siapa yang menghapus.
     */
    public function destroyPenjualan(Penjualan $penjualan): RedirectResponse
    {
        $nomor = $penjualan->nomor;

        $penjualan->dihapus_oleh = Auth::guard('petugas')->id();
        $penjualan->save();
        $penjualan->delete();

        return redirect()->route('pengelola.laporan.penjualan')
            ->with('success', "Transaksi penjualan {$nomor} berhasil dihapus.");
    }
}
