<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PenarikanResource;
use App\Models\Penarikan;
use App\Services\PenarikanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PenarikanController extends Controller
{
    /**
     * Menampilkan daftar riwayat penarikan milik nasabah yang sedang login.
     * Diurutkan dari yang terbaru, 20 per halaman.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $nasabah = $request->user();

        $penarikan = Penarikan::where('nasabah_id', $nasabah->id)
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->paginate(20);

        return PenarikanResource::collection($penarikan);
    }

    /**
     * Mengajukan penarikan saldo tabungan oleh nasabah.
     * Menggunakan PenarikanService::ajukan apa adanya.
     *
     * @throws ValidationException
     */
    public function store(Request $request, PenarikanService $penarikanService): JsonResponse
    {
        $nasabah = $request->user();
        $nominal = $request->input('nominal');

        try {
            $penarikan = $penarikanService->ajukan($nasabah, $nominal);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'nominal' => [$e->getMessage()],
            ]);
        }

        return response()->json([
            'message' => 'Pengajuan penarikan berhasil dikirim.',
            'data' => new PenarikanResource($penarikan),
        ], 201);
    }

    /**
     * Menampilkan detail pengajuan penarikan milik nasabah.
     * Mengembalikan 404 jika bukan milik nasabah yang sedang login.
     */
    public function show(Request $request, string|int $id): JsonResponse|PenarikanResource
    {
        $nasabah = $request->user();

        $penarikan = Penarikan::where('nasabah_id', $nasabah->id)->find($id);

        if (! $penarikan) {
            return response()->json([
                'message' => 'Pengajuan penarikan tidak ditemukan.',
            ], 404);
        }

        return new PenarikanResource($penarikan);
    }
}
