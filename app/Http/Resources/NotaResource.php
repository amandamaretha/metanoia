<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $setoran = $this->setoran;

        $item = [
            'kode' => $setoran?->jenisSampah?->kode,
            'nama' => $setoran?->jenisSampah?->nama,
            'kondisi' => $setoran?->kondisi,
            'berat' => (float) ($setoran?->berat ?? 0),
            'harga_per_kg' => (int) ($setoran?->harga_per_kg ?? 0),
            'nilai' => (int) (($setoran?->nilai_sebelum_pembulatan ?: $setoran?->total_nilai) ?? 0),
        ];

        if (isset($setoran->pembulatan)) {
            $item['pembulatan'] = (int) $setoran->pembulatan;
        }

        return [
            'id' => (int) $this->id,
            'nomor' => (string) $this->nomor,
            'tanggal' => $this->tanggal instanceof \DateTimeInterface
                ? $this->tanggal->toIso8601String()
                : ($this->tanggal ? \Carbon\Carbon::parse($this->tanggal)->toIso8601String() : null),
            'nama_nasabah' => (string) ($setoran?->nasabah?->nama ?? ''),
            'items' => [$item],
            'total_nilai' => (int) ($setoran?->bagian_nasabah ?? $setoran?->total_nilai ?? 0),
            'bagian_nasabah' => (int) ($setoran?->bagian_nasabah ?? $setoran?->total_nilai ?? 0),
            'bagian_bsse' => (int) ($setoran?->bagian_bsse ?? 0),
        ];
    }
}
