<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Models\TransaksiKeuangan;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiKeuanganController extends Controller
{
    /**
     * Hitung ringkasan kas & periode dalam satu query agregat dari tabel transaksi_keuangan.
     */
    public function ringkasanKeuangan(?string $startDate = null, ?string $endDate = null): array
    {
        if ($startDate !== null && $endDate !== null) {
            $row = TransaksiKeuangan::query()
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN DATE(tanggal) < ? THEN (CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END) ELSE 0 END), 0) AS saldo_awal,
                    COALESCE(SUM(CASE WHEN DATE(tanggal) >= ? AND DATE(tanggal) <= ? AND jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS total_pemasukan,
                    COALESCE(SUM(CASE WHEN DATE(tanggal) >= ? AND DATE(tanggal) <= ? AND jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS total_pengeluaran,
                    COALESCE(SUM(CASE WHEN DATE(tanggal) >= ? AND DATE(tanggal) <= ? THEN 1 ELSE 0 END), 0) AS jumlah_transaksi,
                    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END), 0) AS saldo_kas
                ", [$startDate, $startDate, $endDate, $startDate, $endDate, $startDate, $endDate])
                ->first();
        } else {
            $row = TransaksiKeuangan::query()
                ->selectRaw("
                    0 AS saldo_awal,
                    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS total_pemasukan,
                    COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS total_pengeluaran,
                    COUNT(*) AS jumlah_transaksi,
                    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE -nominal END), 0) AS saldo_kas
                ")
                ->first();
        }

        $saldoAwal = (int) ($row->saldo_awal ?? 0);
        $totalPemasukan = (int) ($row->total_pemasukan ?? 0);
        $totalPengeluaran = (int) ($row->total_pengeluaran ?? 0);
        $jumlahTransaksi = (int) ($row->jumlah_transaksi ?? 0);
        $saldoKas = (int) ($row->saldo_kas ?? 0);
        $saldoAkhir = $saldoAwal + $totalPemasukan - $totalPengeluaran;

        return [
            'saldo_kas' => $saldoKas,
            'saldo_awal' => $saldoAwal,
            'total_pemasukan' => $totalPemasukan,
            'total_pengeluaran' => $totalPengeluaran,
            'saldo_akhir' => $saldoAkhir,
            'jumlah_transaksi' => $jumlahTransaksi,
        ];
    }

    /**
     * Hitung saldo kas dinamis dari transaksi (total pemasukan dikurangi total pengeluaran).
     */
    public function hitungSaldoKas(): int
    {
        return $this->ringkasanKeuangan()['saldo_kas'];
    }

    /**
     * Dashboard Bendahara (Statistik Kas, Transaksi Terbaru, Ringkasan, Donut Chart).
     */
    public function dashboard(): View
    {
        $ringkasan = $this->ringkasanKeuangan();
        $saldoKas = $ringkasan['saldo_kas'];
        $totalPemasukan = $ringkasan['total_pemasukan'];
        $totalPengeluaran = $ringkasan['total_pengeluaran'];
        $jumlahTransaksi = $ringkasan['jumlah_transaksi'];
        $saldoAwal = $ringkasan['saldo_awal'];
        $saldoAkhir = $ringkasan['saldo_akhir'];

        $transaksiTerbaru = TransaksiKeuangan::orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        // Donut Chart: Berat sampah per kategori pada bulan berjalan (Asia/Jakarta)
        $bulan = Periode::bulanBerjalan();
        $kategoriBulan = RekapSetoran::kategoriDalamRentang($bulan['start_date'], $bulan['end_date']);
        $totalBeratBulanIni = round(array_sum($kategoriBulan['berat']), 2);

        $kategoriColors = [
            'Plastik' => '#4E89E8',
            'Kertas' => '#E59838',
            'Logam' => '#00995D',
            'Kaca' => '#A5A5A5',
            'Lainnya' => '#6DC355',
        ];

        $donutLabels = [];
        $donutValues = [];
        $donutColors = [];
        $donutLegend = [];

        foreach ($kategoriBulan['berat'] as $kat => $berat) {
            if ($berat > 0) {
                $color = $kategoriColors[$kat] ?? '#4E89E8';
                $donutLabels[] = $kat;
                $donutValues[] = (float) $berat;
                $donutColors[] = $color;
                $donutLegend[] = [
                    'nama' => $kat,
                    'color' => $color,
                ];
            }
        }

        $beratFormatted = rtrim(rtrim(number_format($totalBeratBulanIni, 2, ',', '.'), '0'), ',');
        $donutCenterText = ($beratFormatted === '' ? '0' : $beratFormatted).' Kg';

        return view('bendahara.dashboard-bendahara', compact(
            'saldoKas',
            'totalPemasukan',
            'totalPengeluaran',
            'jumlahTransaksi',
            'transaksiTerbaru',
            'saldoAwal',
            'saldoAkhir',
            'donutLabels',
            'donutValues',
            'donutColors',
            'donutLegend',
            'donutCenterText'
        ));
    }

    /**
     * Formulir Tambah Transaksi Keuangan (Menu: Transaksi).
     */
    public function indexTambah(): View
    {
        $saldoKas = $this->hitungSaldoKas();

        return view('bendahara.transaksi', compact('saldoKas'));
    }

    /**
     * Simpan Transaksi Keuangan Baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->has('nominal') && is_string($request->nominal)) {
            $request->merge([
                'nominal' => str_replace(['.', ','], '', $request->nominal),
            ]);
        }

        $validated = $request->validate([
            'nominal' => ['required', 'integer', 'gt:0'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string'],
            'jenis' => ['required', 'in:pemasukan,pengeluaran'],
            'lampiran' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:5120', // Maks 5 MB
            ],
        ], [
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.integer' => 'Nominal transaksi harus berupa angka.',
            'nominal.gt' => 'Nominal transaksi harus lebih besar dari 0.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'keterangan.required' => 'Keterangan transaksi wajib diisi.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'jenis.in' => 'Pilihan jenis transaksi tidak valid.',
            'lampiran.file' => 'Lampiran harus berupa file yang valid.',
            'lampiran.mimes' => 'Lampiran bukti harus bertipe JPG, PNG, atau PDF.',
            'lampiran.mimetypes' => 'Tipe konten lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('lampiran_transaksi', 'local');
        }

        DB::transaction(function () use ($validated, $lampiranPath) {
            TransaksiKeuangan::create([
                'petugas_id' => Auth::guard('petugas')->id(),
                'tanggal' => $validated['tanggal'],
                'jenis' => $validated['jenis'],
                'nominal' => $validated['nominal'],
                'keterangan' => $validated['keterangan'],
                'lampiran' => $lampiranPath,
            ]);
        });

        return redirect()->route('bendahara.transaksi')
            ->with('success', 'Transaksi berhasil disimpan');
    }

    /**
     * Tabel Riwayat Transaksi Keuangan (Menu: Riwayat).
     */
    public function riwayat(Request $request): View
    {
        $saldoKas = $this->hitungSaldoKas();
        $search = trim((string) $request->query('search', ''));
        $riwayatTransaksi = $this->buildRiwayatQuery($search)
            ->paginate(15)
            ->withQueryString();

        return view('bendahara.riwayat-bendahara', compact('saldoKas', 'riwayatTransaksi', 'search'));
    }

    /**
     * Simpan Perubahan Transaksi Keuangan.
     */
    public function update(Request $request, TransaksiKeuangan $transaksi): JsonResponse|RedirectResponse
    {
        if (str_starts_with((string) $transaksi->keterangan, 'Penarikan saldo nasabah')) {
            abort(403, 'Transaksi hasil penyerahan penarikan saldo bersifat read-only.');
        }

        if ($request->has('nominal') && is_string($request->nominal)) {
            $request->merge([
                'nominal' => str_replace(['.', ','], '', $request->nominal),
            ]);
        }

        $validated = $request->validate([
            'nominal' => ['required', 'integer', 'gt:0'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string'],
            'jenis' => ['required', 'in:pemasukan,pengeluaran'],
            'lampiran' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:5120',
            ],
        ], [
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.integer' => 'Nominal transaksi harus berupa angka.',
            'nominal.gt' => 'Nominal transaksi harus lebih besar dari 0.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'keterangan.required' => 'Keterangan transaksi wajib diisi.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'jenis.in' => 'Pilihan jenis transaksi tidak valid.',
            'lampiran.file' => 'Lampiran harus berupa file yang valid.',
            'lampiran.mimes' => 'Lampiran bukti harus bertipe JPG, PNG, atau PDF.',
            'lampiran.mimetypes' => 'Tipe konten lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $validated, $transaksi) {
            /** @var TransaksiKeuangan $locked */
            $locked = TransaksiKeuangan::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();

            if (str_starts_with((string) $locked->keterangan, 'Penarikan saldo nasabah')) {
                abort(403, 'Transaksi hasil penyerahan penarikan saldo bersifat read-only.');
            }

            if ($request->hasFile('lampiran')) {
                // Hapus berkas lampiran lama dari disk privat jika ada
                if ($locked->lampiran && Storage::disk('local')->exists($locked->lampiran)) {
                    Storage::disk('local')->delete($locked->lampiran);
                }
                $locked->lampiran = $request->file('lampiran')->store('lampiran_transaksi', 'local');
            }

            $locked->tanggal = $validated['tanggal'];
            $locked->jenis = $validated['jenis'];
            $locked->nominal = $validated['nominal'];
            $locked->keterangan = $validated['keterangan'];
            $locked->save();
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil disimpan',
            ]);
        }

        return redirect()->route('bendahara.riwayat')
            ->with('success', 'Transaksi berhasil disimpan');
    }

    /**
     * Hapus Transaksi Keuangan (Soft Delete + Catat Petugas Penghapus).
     */
    public function destroy(Request $request, TransaksiKeuangan $transaksi): JsonResponse|RedirectResponse
    {
        if (str_starts_with((string) $transaksi->keterangan, 'Penarikan saldo nasabah')) {
            abort(403, 'Transaksi hasil penyerahan penarikan saldo bersifat read-only.');
        }

        DB::transaction(function () use ($transaksi) {
            /** @var TransaksiKeuangan $locked */
            $locked = TransaksiKeuangan::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();

            if (str_starts_with((string) $locked->keterangan, 'Penarikan saldo nasabah')) {
                abort(403, 'Transaksi hasil penyerahan penarikan saldo bersifat read-only.');
            }

            $locked->dihapus_oleh = Auth::guard('petugas')->id();
            $locked->save();
            $locked->delete();
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dihapus',
            ]);
        }

        return redirect()->route('bendahara.riwayat')
            ->with('success', 'Transaksi berhasil dihapus');
    }

    /**
     * Sajikan Berkas Lampiran dari Disk Privat (Hanya untuk Jabatan Bendahara).
     */
    public function lampiran(TransaksiKeuangan $transaksi): BinaryFileResponse
    {
        if (! $transaksi->lampiran || ! Storage::disk('local')->exists($transaksi->lampiran)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        $filePath = Storage::disk('local')->path($transaksi->lampiran);
        $mimeType = Storage::disk('local')->mimeType($transaksi->lampiran) ?: 'application/octet-stream';

        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.basename($filePath).'"',
        ]);
    }

    /**
     * Download Data Riwayat Transaksi (CSV Streaming dengan Proteksi CSV Injection).
     */
    public function downloadCsv(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $transaksiList = $this->buildRiwayatQuery($search)->with('petugas')->get();

        $today = now()->toDateString();
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"riwayat-transaksi-keuangan-{$today}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($transaksiList) {
            $handle = fopen('php://output', 'w');

            // BOM untuk UTF-8 compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Baris Header CSV
            fputcsv($handle, [
                $this->sanitizeCsvCell('No'),
                $this->sanitizeCsvCell('Tanggal'),
                $this->sanitizeCsvCell('Jenis Transaksi'),
                $this->sanitizeCsvCell('Keterangan'),
                $this->sanitizeCsvCell('Nominal (Rp)'),
                $this->sanitizeCsvCell('Lampiran'),
                $this->sanitizeCsvCell('Dicatat Oleh'),
            ]);

            $no = 1;
            foreach ($transaksiList as $t) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($no++),
                    $this->sanitizeCsvCell($t->tanggal->format('d/m/Y')),
                    $this->sanitizeCsvCell(ucfirst($t->jenis)),
                    $this->sanitizeCsvCell($t->keterangan),
                    $this->sanitizeCsvCell(number_format($t->nominal, 0, ',', '.')),
                    $this->sanitizeCsvCell($t->lampiran ? 'Ada' : 'Tidak Ada'),
                    $this->sanitizeCsvCell($t->petugas->nama ?? '-'),
                ]);
            }

            fclose($handle);
        }, "riwayat-transaksi-keuangan-{$today}.csv", $headers);
    }

    /**
     * Perlindungan CSV Injection: Sel diawali =, +, -, @ diberi kutip tunggal (').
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
     * Query dasar riwayat transaksi dengan urutan tanggal desc, created_at desc, id desc dan filter pencarian.
     */
    private function buildRiwayatQuery(string $search): Builder
    {
        $query = TransaksiKeuangan::orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $tanggalIso = null;
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $search, $m)) {
                $tanggalIso = "{$m[3]}-{$m[2]}-{$m[1]}";
            } elseif (preg_match('/^(\d{2})\/(\d{2})$/', $search, $m)) {
                $tanggalIso = "-{$m[2]}-{$m[1]}";
            }

            $nominalDigits = preg_replace('/[^0-9]/', '', $search);

            $query->where(function (Builder $q) use ($search, $tanggalIso, $nominalDigits) {
                $q->where('keterangan', 'like', "%{$search}%")
                    ->orWhere('jenis', 'like', "%{$search}%")
                    ->orWhere('tanggal', 'like', "%{$search}%")
                    ->orWhere('nominal', 'like', "%{$search}%");

                if ($tanggalIso !== null) {
                    $q->orWhere('tanggal', 'like', "%{$tanggalIso}%");
                }

                if ($nominalDigits !== '') {
                    $q->orWhere('nominal', 'like', "%{$nominalDigits}%");
                }
            });
        }

        return $query;
    }

    /**
     * Halaman Laporan Keuangan (Menu: Laporan).
     */
    public function laporan(Request $request): View
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $minTanggal = TransaksiKeuangan::min('tanggal');
        $defaultStart = $minTanggal
            ? Carbon::parse($minTanggal)->toDateString()
            : now()->startOfMonth()->toDateString();
        $defaultEnd = now()->endOfMonth()->toDateString();
        $maxTanggal = TransaksiKeuangan::max('tanggal');
        if ($maxTanggal && Carbon::parse($maxTanggal)->toDateString() > $defaultEnd) {
            $defaultEnd = Carbon::parse($maxTanggal)->toDateString();
        }

        $startDate = $validated['tanggal_mulai'] ?? $defaultStart;
        $endDate = $validated['tanggal_selesai'] ?? $defaultEnd;

        $ringkasan = $this->ringkasanKeuangan($startDate, $endDate);
        $saldoAwal = $ringkasan['saldo_awal'];
        $totalPemasukan = $ringkasan['total_pemasukan'];
        $totalPengeluaran = $ringkasan['total_pengeluaran'];
        $saldoAkhir = $ringkasan['saldo_akhir'];

        // Rincian Pemasukan & Pengeluaran dalam Periode
        $rincianPemasukan = TransaksiKeuangan::where('jenis', 'pemasukan')
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->orderBy('tanggal')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $rincianPengeluaran = TransaksiKeuangan::where('jenis', 'pengeluaran')
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->orderBy('tanggal')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('bendahara.laporan-bendahara', compact(
            'startDate',
            'endDate',
            'saldoAwal',
            'rincianPemasukan',
            'totalPemasukan',
            'rincianPengeluaran',
            'totalPengeluaran',
            'saldoAkhir'
        ));
    }
}
