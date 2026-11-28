<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotaResource;
use App\Models\Nota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotaController extends Controller
{
    /**
     * Menampilkan detail nota setoran.
     * Mengembalikan 404 jika bukan milik nasabah yang sedang login.
     */
    public function show(Request $request, string|int $id): JsonResponse|NotaResource
    {
        $nasabah = $request->user();

        $nota = Nota::with(['setoran.jenisSampah', 'setoran.nasabah'])->find($id);

        if (! $nota || ! $nota->setoran || $nota->setoran->nasabah_id !== $nasabah->id) {
            return response()->json([
                'message' => 'Nota tidak ditemukan.',
            ], 404);
        }

        return new NotaResource($nota);
    }
}
