<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Penarikan;
use App\Services\PenarikanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class PengajuanPenarikanController extends Controller
{
    public function __construct(
        protected PenarikanService $penarikanService
    ) {}

    /**
     * Tampilkan daftar pengajuan penarikan beserta ringkasan, pencarian, dan filter status.
     */
    public function index(Request $request): View
    {
        $statusMap = [
            'menunggu' => 'Menunggu Persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];

        $penarikanAll = Penarikan::with('nasabah')->latest('tanggal_pengajuan')->get();

        $pengajuanJson = $penarikanAll->map(function ($p) use ($statusMap) {
            return [
                'id' => $p->id,
                'nama' => $p->nasabah?->nama ?? '-',
                'nik' => $p->nasabah?->masked_nik ?? '-',
                'diajukan' => $p->tanggal_pengajuan ? $p->tanggal_pengajuan->translatedFormat('d F Y') : '-',
                'tanggalLengkap' => $p->tanggal_pengajuan ? $p->tanggal_pengajuan->translatedFormat('l, d F Y') : '-',
                'nominal' => number_format((int) $p->nominal, 0, ',', '.'),
                'saldo' => number_format((int) ($p->nasabah?->saldo ?? 0), 0, ',', '.'),
                'status' => $statusMap[$p->status] ?? ucfirst((string) $p->status),
                'catatan' => (string) ($p->catatan ?? ''),
            ];
        })->values();

        $ringkasan = [
            'total' => $penarikanAll->count(),
            'menunggu' => $penarikanAll->where('status', 'menunggu')->count(),
            'disetujui' => $penarikanAll->whereIn('status', ['disetujui'])->count(),
            'ditolak' => $penarikanAll->where('status', 'ditolak')->count(),
        ];

        $query = Penarikan::with('nasabah')->latest('tanggal_pengajuan');

        // Filter status
        $status = $request->query('status');
        if ($status && in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        // Pencarian nama atau NIK nasabah
        $search = $request->query('search');
        if ($search) {
            $query->whereHas('nasabah', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $pengajuanList = $query->paginate(15)->withQueryString();

        return view('ketua.pengajuan-penarikan-ketua', compact('pengajuanJson', 'pengajuanList', 'ringkasan', 'status', 'search'));
    }

    /**
     * Tampilkan detail satu pengajuan penarikan (NIK tampil sebagian).
     */
    public function show(Penarikan $penarikan): View
    {
        $penarikan->load(['nasabah', 'petugas']);

        return view('ketua.detail-penarikan', compact('penarikan'));
    }

    /**
     * Setujui pengajuan penarikan oleh Ketua atau Bendahara.
     */
    public function setujui(Request $request, Penarikan $penarikan): RedirectResponse|JsonResponse
    {
        $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $petugasId = (int) Auth::guard('petugas')->id();
        $catatan = $request->input('catatan');

        try {
            $result = $this->penarikanService->setujui($penarikan, $petugasId, $catatan);

            if (! $result['success']) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $result['message'],
                    ], 422);
                }

                // Saldo tidak mencukupi saat disetujui: tolak persetujuan, status tetap "menunggu"
                return redirect()->route('ketua.pengajuan-penarikan.show', $penarikan)
                    ->with('error', $result['message']);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pengajuan Berhasil Disetujui!',
                ]);
            }

            return redirect()->route('ketua.pengajuan-penarikan.show', $penarikan)
                ->with('success', 'Pengajuan Berhasil Disetujui!');
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('ketua.pengajuan-penarikan.show', $penarikan)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Tolak pengajuan penarikan oleh Ketua atau Bendahara.
     */
    public function tolak(Request $request, Penarikan $penarikan): RedirectResponse|JsonResponse
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Catatan penolakan wajib diisi.',
        ]);

        $petugasId = (int) Auth::guard('petugas')->id();
        $catatan = $request->input('catatan');

        try {
            $result = $this->penarikanService->tolak($penarikan, $petugasId, $catatan);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Mohon Maaf Pengajuan ditolak!',
                ]);
            }

            return redirect()->route('ketua.pengajuan-penarikan.show', $penarikan)
                ->with('warning', 'Mohon Maaf Pengajuan ditolak!');
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('ketua.pengajuan-penarikan.show', $penarikan)
                ->with('error', $e->getMessage());
        }
    }
}
