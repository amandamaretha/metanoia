<?php

namespace App\Models;

use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Hitung pembagian nilai item setoran (bagian nasabah dibulatkan ke bawah kelipatan Rp100).
     *
     * @return array{bagian_nasabah: int, bagian_bsse: int}
     */
    public static function hitungPembagian(int $nilaiItem, ?int $persen = null): array
    {
        $persen = $persen ?? (int) config('metanoia.setoran.bagian_nasabah_persen', 90);
        $bagianNasabah = intdiv($nilaiItem * $persen, 10000) * 100;
        $bagianBsse = $nilaiItem - $bagianNasabah;

        return [
            'bagian_nasabah' => $bagianNasabah,
            'bagian_bsse' => $bagianBsse,
        ];
    }

    /**
     * Scope setoran terkonfirmasi.
     */
    public function scopeTerkonfirmasi(Builder $query): Builder
    {
        return $query->whereNotNull('setoran.tanggal');
    }

    /**
     * Scope filter rentang tanggal berbasis kolom tanggal (kompatibel DATE string & DATETIME di SQLite/MySQL).
     */
    public function scopeDalamRentangTanggal(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereDate('setoran.tanggal', '>=', $startDate)
            ->whereDate('setoran.tanggal', '<=', $endDate);
    }

    /**
     * Scope setoran pada pekan ke-$offset (0 = pekan ini, -1 = pekan lalu).
     */
    public function scopeDalamPekan(Builder $query, int $offset = 0): Builder
    {
        $pekan = Periode::pekan($offset);

        return $query->dalamRentangTanggal($pekan['start_date'], $pekan['end_date']);
    }

    public function getBagianNasabahAttribute($value): int
    {
        if ($value !== null) {
            return (int) $value;
        }

        return self::hitungPembagian((int) $this->total_nilai)['bagian_nasabah'];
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
