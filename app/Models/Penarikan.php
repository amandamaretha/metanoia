<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penarikan extends Model
{
    use HasFactory;

    protected $table = 'penarikan';

    protected $fillable = [
        'nasabah_id',
        'nominal',
        'status',
        'catatan',
        'diputuskan_oleh',
        'tanggal_pengajuan',
        'tanggal_keputusan',
        'tanggal_diserahkan',
        'diserahkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_pengajuan' => 'datetime',
            'tanggal_keputusan' => 'datetime',
            'tanggal_diserahkan' => 'datetime',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'diputuskan_oleh');
    }

    public function diserahkanOleh(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'diserahkan_oleh');
    }
}
