<?php

namespace App\Console\Commands;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Services\KatalogSampah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PeriksaKatalogCommand extends Command
{
    protected $signature = 'katalog:periksa';

    protected $description = 'Periksa kelengkapan dan validitas data katalog jenis_sampah serta harga_sampah tanpa mengubah basis data.';

    public function handle(KatalogSampah $katalog): int
    {
        $hariIni = $katalog->hariIni();
        $masalah = [];

        // 1. Kode duplikat pada jenis_sampah
        $duplikatKode = JenisSampah::select('kode', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('kode')
            ->having('jumlah', '>', 1)
            ->get();

        foreach ($duplikatKode as $dup) {
            $masalah[] = "Kode produk duplikat ditemukan: {$dup->kode} ({$dup->jumlah} baris).";
        }

        // 2. Kategori di luar daftar standar & produk tanpa 3 harga aktif > 0
        $produkList = JenisSampah::orderBy('id')->get();
        foreach ($produkList as $produk) {
            if (! in_array($produk->kategori, KatalogSampah::KATEGORI_VALID, true)) {
                $kategoriTampil = $produk->kategori ?: '(kosong)';
                $masalah[] = "Produk {$produk->kode} ({$produk->nama}) memakai kategori tidak valid: {$kategoriTampil}.";
            }

            foreach (KatalogSampah::KONDISI_VALID as $kondisi) {
                $baris = HargaSampah::where('jenis_sampah_id', $produk->id)
                    ->where('kondisi', $kondisi)
                    ->whereDate('tanggal_mulai', '<=', $hariIni)
                    ->where(function ($query) use ($hariIni) {
                        $query->whereNull('tanggal_berakhir')
                            ->orWhereDate('tanggal_berakhir', '>=', $hariIni);
                    })
                    ->orderByDesc('tanggal_mulai')
                    ->orderByDesc('id')
                    ->first();

                if (! $baris || (int) $baris->harga_per_kg <= 0) {
                    $masalah[] = "Produk {$produk->kode} ({$produk->nama}) belum memiliki harga aktif > 0 untuk kondisi {$kondisi}.";
                }
            }
        }

        // 3. Baris harga_sampah dengan kondisi tidak valid atau tanggal_mulai di masa depan
        $semuaHarga = HargaSampah::with('jenisSampah')->orderBy('id')->get();
        foreach ($semuaHarga as $harga) {
            $labelProduk = $harga->jenisSampah
                ? "{$harga->jenisSampah->kode} ({$harga->jenisSampah->nama})"
                : "jenis_sampah_id={$harga->jenis_sampah_id}";

            if (! in_array($harga->kondisi, KatalogSampah::KONDISI_VALID, true)) {
                $masalah[] = "Baris harga #{$harga->id} milik {$labelProduk} memakai kondisi tidak valid: {$harga->kondisi}.";
            }

            $tglMulai = $harga->tanggal_mulai?->toDateString();
            if ($tglMulai && $tglMulai > $hariIni) {
                $masalah[] = "Baris harga #{$harga->id} milik {$labelProduk} ({$harga->kondisi}) memiliki tanggal_mulai di masa depan: {$tglMulai}.";
            }
        }

        if ($masalah === []) {
            $this->info("Katalog bersih: {$produkList->count()} produk dan {$semuaHarga->count()} baris harga valid pada {$hariIni}.");

            return self::SUCCESS;
        }

        foreach ($masalah as $item) {
            $this->error($item);
        }

        return self::FAILURE;
    }
}
