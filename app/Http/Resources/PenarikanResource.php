<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PenarikanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'nominal' => (int) $this->nominal,
            'status' => (string) $this->status,
            'catatan' => $this->catatan !== null ? (string) $this->catatan : null,
            'metode_pencairan' => 'Tunai di BSSE',
            'tanggal_pengajuan' => $this->tanggal_pengajuan instanceof \DateTimeInterface
                ? $this->tanggal_pengajuan->toIso8601String()
                : ($this->tanggal_pengajuan ? \Carbon\Carbon::parse($this->tanggal_pengajuan)->toIso8601String() : null),
            'tanggal_keputusan' => $this->tanggal_keputusan instanceof \DateTimeInterface
                ? $this->tanggal_keputusan->toIso8601String()
                : ($this->tanggal_keputusan ? \Carbon\Carbon::parse($this->tanggal_keputusan)->toIso8601String() : null),
            'tanggal_diserahkan' => $this->tanggal_diserahkan instanceof \DateTimeInterface
                ? $this->tanggal_diserahkan->toIso8601String()
                : ($this->tanggal_diserahkan ? \Carbon\Carbon::parse($this->tanggal_diserahkan)->toIso8601String() : null),
        ];
    }
}
