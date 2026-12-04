<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaSampah extends Model
{
    use HasFactory;

    protected $table = 'harga_sampah';

    protected $fillable = [
        'jenis_sampah_id',
        'kondisi',
        'harga_per_kg',
        'tanggal_mulai',
        'tanggal_berakhir',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_kg' => 'integer',
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_berakhir' => 'date:Y-m-d',
        ];
    }

    public function setTanggalMulaiAttribute(mixed $value): void
    {
        $this->attributes['tanggal_mulai'] = $value !== null && $value !== ''
            ? Carbon::parse($value, 'Asia/Jakarta')->toDateString()
            : null;
    }

    public function setTanggalBerakhirAttribute(mixed $value): void
    {
        $this->attributes['tanggal_berakhir'] = $value !== null && $value !== ''
            ? Carbon::parse($value, 'Asia/Jakarta')->toDateString()
            : null;
    }

    public function jenisSampah(): BelongsTo
    {
        return $this->belongsTo(JenisSampah::class, 'jenis_sampah_id');
    }
}
