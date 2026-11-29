<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Petugas;

class DataPetugasController extends Controller
{
    public function index()
    {
        $labelJabatan = [
            'ketua' => 'Ketua Bank Sampah',
            'pengelola' => 'Pengelola',
            'bendahara' => 'Bendahara',
        ];

        $petugasList = Petugas::orderBy('nama')->get()->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'telp' => preg_replace('/^62/', '0', (string) $p->no_telp),
            'jabatan' => $labelJabatan[$p->jabatan] ?? ucfirst((string) $p->jabatan),
            'password' => '',
        ])->values();

        return view('ketua.data-petugas-ketua', compact('petugasList'));
    }
}
