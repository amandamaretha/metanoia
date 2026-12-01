<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Setoran extends Model
{
    use HasFactory;

    protected $table = 'setoran';

    protected $fillable = [
        'nasabah_id',
        'petugas_id',
        'jenis_sampah_id',
        'kondisi',
        'berat',
        'harga_per_kg',
        'nilai_sebelum_pembulatan',
        'pembulatan',
        'total_nilai',
        'bagian_nasabah',
        'bagian_bsse',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'berat' => 'decimal:2',
            'harga_per_kg' => 'integer',
            'nilai_sebelum_pembulatan' => 'integer',
            'pembulatan' => 'integer',
            'total_nilai' => 'integer',
            'bagian_nasabah' => 'integer',
            'bagian_bsse' => 'integer',
            'tanggal' => 'datetime',
        ];
    }

    public function getBagianNasabahAttribute($value): int
    {
        if ($value !== null) {
            return (int) $value;
        }

        $persen = (int) config('metanoia.setoran.bagian_nasabah_persen', 90);

        return intdiv((int) $this->total_nilai * $persen, 10000) * 100;
    }

    public function getBagianBsseAttribute($value): int
    {
        if ($value !== null) {
            return (int) $value;
        }

        return (int) $this->total_nilai - $this->bagian_nasabah;
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    public function jenisSampah(): BelongsTo
    {
        return $this->belongsTo(JenisSampah::class, 'jenis_sampah_id');
    }

    public function nota(): HasOne
    {
        return $this->hasOne(Nota::class, 'setoran_id');
    }
}
