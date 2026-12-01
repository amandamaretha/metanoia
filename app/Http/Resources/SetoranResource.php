<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SetoranResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = [
            'kode' => $this->jenisSampah?->kode,
            'nama' => $this->jenisSampah?->nama,
            'kondisi' => $this->kondisi,
            'berat' => (float) $this->berat,
            'harga_per_kg' => (int) $this->harga_per_kg,
            'nilai' => (int) ($this->nilai_sebelum_pembulatan ?: $this->total_nilai),
        ];

        if (isset($this->pembulatan)) {
            $item['pembulatan'] = (int) $this->pembulatan;
        }

        return [
            'id' => (int) $this->id,
            'tanggal' => $this->tanggal instanceof \DateTimeInterface
                ? $this->tanggal->toIso8601String()
                : ($this->tanggal ? \Carbon\Carbon::parse($this->tanggal)->toIso8601String() : null),
            'items' => [$item],
            'total_nilai' => (int) ($this->bagian_nasabah ?? $this->total_nilai),
            'bagian_nasabah' => (int) ($this->bagian_nasabah ?? $this->total_nilai),
            'bagian_bsse' => (int) ($this->bagian_bsse ?? 0),
            'nota_id' => $this->nota?->id ? (int) $this->nota->id : null,
        ];
    }
}
