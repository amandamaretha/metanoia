<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SetoranResource;
use App\Models\Setoran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SetoranController extends Controller
{
    /**
     * Menampilkan riwayat setoran milik nasabah yang sedang login.
     * Diurutkan dari yang terbaru, 20 per halaman.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $nasabah = $request->user();

        $setoran = Setoran::with(['jenisSampah', 'nota'])
            ->where('nasabah_id', $nasabah->id)
            ->latest('tanggal')
            ->latest('id')
            ->paginate(20);

        return SetoranResource::collection($setoran);
    }
}
