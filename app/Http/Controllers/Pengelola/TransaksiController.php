<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Setoran;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiController extends Controller
{
    /**
     * Tampilkan riwayat transaksi setoran nasabah untuk Pengelola dengan pencarian nama & paginasi.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $transaksiList = $this->buildQuery($q)
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.transaksi', compact('transaksiList', 'q'));
    }

    /**
     * Unduh CSV riwayat transaksi sesuai hasil filter pencarian `q`.
     */
    public function downloadCsv(Request $request): StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $rows = $this->buildQuery($q)->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="riwayat-transaksi-nasabah.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                $this->sanitizeCsvCell('No'),
                $this->sanitizeCsvCell('Nama Nasabah'),
                $this->sanitizeCsvCell('Jenis Sampah'),
                $this->sanitizeCsvCell('Berat (Kg)'),
                $this->sanitizeCsvCell('Nilai (Rp)'),
                $this->sanitizeCsvCell('Tanggal'),
            ]);

            $no = 1;
            foreach ($rows as $item) {
                $jenisNama = $item->jenisSampah?->nama ?? '-';
                $jenisKode = $item->jenisSampah?->kode ?? '-';
                $tanggalStr = $item->tanggal ? Carbon::parse($item->tanggal)->format('d/m/Y') : '-';

                fputcsv($handle, [
                    $this->sanitizeCsvCell($no++),
                    $this->sanitizeCsvCell($item->nasabah?->nama ?? '-'),
                    $this->sanitizeCsvCell("{$jenisNama} ({$jenisKode})"),
                    $this->sanitizeCsvCell(number_format((float) $item->berat, 2, ',', '.')),
                    $this->sanitizeCsvCell(number_format((int) $item->total_nilai, 0, ',', '.')),
                    $this->sanitizeCsvCell($tanggalStr),
                ]);
            }

            fclose($handle);
        }, 'riwayat-transaksi-nasabah.csv', $headers);
    }

    private function buildQuery(string $q): Builder
    {
        $query = Setoran::terkonfirmasi()
            ->with(['nasabah', 'jenisSampah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $query->whereHas('nasabah', function (Builder $sub) use ($escaped) {
                $sub->whereRaw("nama LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
            });
        }

        return $query;
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}
