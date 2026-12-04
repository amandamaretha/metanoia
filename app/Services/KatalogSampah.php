<?php

namespace App\Services;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use InvalidArgumentException;

/**
 * Pusat pembacaan daftar produk dan harga sampah aktif tiga kondisi.
 */
class KatalogSampah
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const KONDISI_VALID = ['sudah_dipilah', 'belum_dipilah', 'campuran'];

    public const KATEGORI_VALID = ['Plastik', 'Kertas', 'Logam', 'Kaca', 'Lainnya'];

    public const LABEL_KONDISI = [
        'sudah_dipilah' => 'sudah dipilah',
        'belum_dipilah' => 'belum dipilah',
        'campuran' => 'campuran',
    ];

    /**
     * Tanggal hari ini dalam format Y-m-d zona waktu Asia/Jakarta.
     */
    public function hariIni(?string $tanggal = null): string
    {
        return $tanggal
            ? Carbon::parse($tanggal, self::TIMEZONE)->toDateString()
            : now(self::TIMEZONE)->toDateString();
    }

    /**
     * Ambil seluruh produk beserta baris harga aktif pada tanggal acuan.
     *
     * @return Collection<int, JenisSampah>
     */
    public function daftarProduk(?string $tanggal = null): Collection
    {
        $hariIni = $this->hariIni($tanggal);

        return JenisSampah::with(['hargaSampah' => function ($query) use ($hariIni) {
            $query->whereDate('tanggal_mulai', '<=', $hariIni)
                ->where(function ($sub) use ($hariIni) {
                    $sub->whereNull('tanggal_berakhir')
                        ->orWhereDate('tanggal_berakhir', '>=', $hariIni);
                })
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id');
        }])
            ->orderBy('nama')
            ->get();
    }

    /**
     * Data produk dan harga tiga kondisi untuk antarmuka Penimbangan.
     *
     * @return BaseCollection<int, array<string, mixed>>
     */
    public function dataUntukPenimbangan(?string $tanggal = null): BaseCollection
    {
        return $this->daftarProduk($tanggal)->map(function (JenisSampah $item) {
            return [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'kategori' => $item->kategori,
                'deskripsi' => $item->deskripsi ?? '',
                'gambar' => $item->gambar,
                'harga' => $this->hargaSemuaKondisiDariKoleksi($item->hargaSampah),
            ];
        });
    }

    /**
     * Ambil harga aktif (Rp/kg bulat positif) untuk satu produk dan kondisi.
     *
     * @throws InvalidArgumentException Jika kondisi tidak valid, belum diatur, atau harga <= 0.
     */
    public function hargaAktif(int|JenisSampah $jenisSampah, string $kondisi, ?string $tanggal = null): int
    {
        if (! in_array($kondisi, self::KONDISI_VALID, true)) {
            throw new InvalidArgumentException('Kondisi sampah tidak valid.');
        }

        $jenisId = $jenisSampah instanceof JenisSampah ? $jenisSampah->id : $jenisSampah;
        $hariIni = $this->hariIni($tanggal);

        $barisKondisi = $this->queryBarisAktif($jenisId, $kondisi, $hariIni)->first();

        if ($barisKondisi !== null) {
            $nilai = (int) $barisKondisi->harga_per_kg;
            if ($nilai <= 0) {
                throw new InvalidArgumentException('Harga aktif untuk jenis dan kondisi sampah ini harus lebih besar dari Rp 0.');
            }

            return $nilai;
        }

        $namaKondisi = self::LABEL_KONDISI[$kondisi] ?? $kondisi;

        if ($kondisi === 'sudah_dipilah') {
            throw new InvalidArgumentException("Harga kondisi {$namaKondisi} untuk produk ini belum diatur");
        }

        $faktor = config("metanoia.harga.faktor_kondisi.{$kondisi}");
        if ($faktor === null || ! is_numeric($faktor)) {
            throw new InvalidArgumentException("Harga kondisi {$namaKondisi} untuk produk ini belum diatur");
        }

        $barisDasar = $this->queryBarisAktif($jenisId, 'sudah_dipilah', $hariIni)->first();
        if ($barisDasar === null || (int) $barisDasar->harga_per_kg <= 0) {
            throw new InvalidArgumentException("Harga kondisi {$namaKondisi} untuk produk ini belum diatur");
        }

        $hasil = (int) (floor(((int) $barisDasar->harga_per_kg * (float) $faktor) / 100) * 100);
        if ($hasil <= 0) {
            throw new InvalidArgumentException("Harga kondisi {$namaKondisi} untuk produk ini harus lebih besar dari Rp 0.");
        }

        return $hasil;
    }

    /**
     * Ambil harga aktif kondisi sudah_dipilah untuk formulir ubah produk.
     */
    public function hargaSudahDipilah(JenisSampah $jenisSampah, ?string $tanggal = null): int
    {
        $hariIni = $this->hariIni($tanggal);
        $baris = $this->queryBarisAktif($jenisSampah->id, 'sudah_dipilah', $hariIni)->first();

        return $baris ? max(0, (int) $baris->harga_per_kg) : 0;
    }

    /**
     * Daftar kategori standar untuk laporan dan pengelompokan stok.
     *
     * @return array<int, string>
     */
    public function kategoriStandar(): array
    {
        return self::KATEGORI_VALID;
    }

    /**
     * Hitung peta harga 3 kondisi dari koleksi baris aktif yang sudah terurut terbaru.
     *
     * @param  BaseCollection<int, HargaSampah>  $barisAktif
     * @return array{sudah_dipilah: int|null, belum_dipilah: int|null, campuran: int|null}
     */
    protected function hargaSemuaKondisiDariKoleksi(BaseCollection $barisAktif): array
    {
        $hasil = [
            'sudah_dipilah' => null,
            'belum_dipilah' => null,
            'campuran' => null,
        ];

        $hargaDasar = $barisAktif->firstWhere('kondisi', 'sudah_dipilah');
        $nilaiDasar = $hargaDasar && (int) $hargaDasar->harga_per_kg > 0
            ? (int) $hargaDasar->harga_per_kg
            : null;

        $hasil['sudah_dipilah'] = $nilaiDasar;

        foreach (['belum_dipilah', 'campuran'] as $kondisi) {
            $baris = $barisAktif->firstWhere('kondisi', $kondisi);
            if ($baris !== null) {
                $nilai = (int) $baris->harga_per_kg;
                $hasil[$kondisi] = $nilai > 0 ? $nilai : null;

                continue;
            }

            $faktor = config("metanoia.harga.faktor_kondisi.{$kondisi}");
            if ($nilaiDasar !== null && $faktor !== null && is_numeric($faktor)) {
                $terhitung = (int) (floor(($nilaiDasar * (float) $faktor) / 100) * 100);
                $hasil[$kondisi] = $terhitung > 0 ? $terhitung : null;
            }
        }

        return $hasil;
    }

    protected function queryBarisAktif(int $jenisSampahId, string $kondisi, string $hariIni)
    {
        return HargaSampah::where('jenis_sampah_id', $jenisSampahId)
            ->where('kondisi', $kondisi)
            ->whereDate('tanggal_mulai', '<=', $hariIni)
            ->where(function ($query) use ($hariIni) {
                $query->whereNull('tanggal_berakhir')
                    ->orWhereDate('tanggal_berakhir', '>=', $hariIni);
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id');
    }
}
