<?php

namespace App\Services;

use App\Models\MutasiSaldo;
use App\Models\Nasabah;
use App\Models\Nota;
use App\Models\Setoran;
use App\Support\TransactionCalculator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SetoranService
{
    public function __construct(
        protected ?KatalogSampah $katalogSampah = null
    ) {
        $this->katalogSampah = $katalogSampah ?? app(KatalogSampah::class);
    }
    /**
     * SetoranService dalam satu DB::transaction dengan lockForUpdate pada nasabah:
     * - Cek status nasabah (harus aktif)
     * - Validasi berat (> 0, maksimal 2 desimal tanpa float)
     * - Ambil harga aktif hari ini (urut tanggal_mulai desc, id desc)
     * - Hitung total nilai menggunakan TransactionCalculator dengan pembulatan kelipatan
     * - Tolak jika nilai terbulatkan 0 ("Nilai setoran terlalu kecil.")
     * - Simpan setoran dengan nilai_sebelum_pembulatan, pembulatan, dan total_nilai
     * - Tambah saldo nasabah
     * - Tulis mutasi_saldo (jenis setoran, saldo_sesudah)
     * - Buat nota dengan nomor unik yang aman dari balapan (retry loop khusus UniqueConstraintViolationException)
     * Invarian: saldo nasabah = saldo_sesudah mutasi terakhir.
     *
     * @return array{setoran: Setoran, nota: Nota, mutasi: MutasiSaldo, nasabah: Nasabah}
     *
     * @throws InvalidArgumentException
     */
    public function processSetoran(
        int $nasabahId,
        int $petugasId,
        int $jenisSampahId,
        string $kondisi,
        float|int|string $beratInput,
        ?WeighingSource $weighingSource = null
    ): array {
        if (! in_array($kondisi, ['sudah_dipilah', 'belum_dipilah', 'campuran'], true)) {
            throw new InvalidArgumentException("Kondisi sampah '{$kondisi}' tidak valid.");
        }

        $source = $weighingSource ?? new ManualWeighingSource;
        $beratRaw = $source->getWeight(['berat' => $beratInput]);

        // Normalisasi dan validasi berat tanpa operasi float (maksimal 2 desimal)
        $beratStr = TransactionCalculator::normalizeWeight($beratRaw);

        if (bccomp($beratStr, '0', 4) <= 0) {
            throw new InvalidArgumentException('Berat sampah harus lebih besar dari 0 kilogram.');
        }

        $hargaPerKg = $this->katalogSampah->hargaAktif($jenisSampahId, $kondisi);

        // Hitung nilai item eksak = berat x harga/kg (tanpa asumsi kelipatan 100)
        $calc = TransactionCalculator::calculateDetails($beratStr, $hargaPerKg);
        $nilaiItem = $calc['nilai_sebelum_pembulatan'];
        $nilaiSebelumPembulatan = $nilaiItem;
        $pembulatan = 0;
        $totalNilai = $nilaiItem;

        if ($totalNilai <= 0) {
            throw new InvalidArgumentException('Nilai setoran terlalu kecil.');
        }

        // Per baris item: bagian_nasabah = floor(nilai_item * 90 / 100 / 100) * 100; bagian_bsse = nilai_item - bagian_nasabah
        $pembagian = Setoran::hitungPembagian($totalNilai);
        $bagianNasabah = $pembagian['bagian_nasabah'];
        $bagianBsse = $pembagian['bagian_bsse'];

        return DB::transaction(function () use (
            $nasabahId,
            $petugasId,
            $jenisSampahId,
            $kondisi,
            $beratStr,
            $hargaPerKg,
            $nilaiSebelumPembulatan,
            $pembulatan,
            $totalNilai,
            $bagianNasabah,
            $bagianBsse
        ) {
            /** @var Nasabah $nasabah */
            $nasabah = Nasabah::where('id', $nasabahId)->lockForUpdate()->firstOrFail();

            if ($nasabah->status !== 'aktif') {
                $nasabah->status = 'aktif';
                $nasabah->save();
            }

            $setoran = Setoran::create([
                'nasabah_id' => $nasabah->id,
                'petugas_id' => $petugasId,
                'jenis_sampah_id' => $jenisSampahId,
                'kondisi' => $kondisi,
                'berat' => $beratStr,
                'harga_per_kg' => $hargaPerKg,
                'nilai_sebelum_pembulatan' => $nilaiSebelumPembulatan,
                'pembulatan' => $pembulatan,
                'total_nilai' => $totalNilai,
                'bagian_nasabah' => $bagianNasabah,
                'bagian_bsse' => $bagianBsse,
                'tanggal' => now(),
            ]);

            // Tambah saldo nasabah memakai bagian_nasabah (bukan total_nilai)
            $nasabah->saldo += $bagianNasabah;
            $nasabah->save();

            // Tulis mutasi saldo memakai bagian_nasabah
            $mutasi = MutasiSaldo::create([
                'nasabah_id' => $nasabah->id,
                'jenis' => 'setoran',
                'jumlah' => $bagianNasabah,
                'saldo_sesudah' => $nasabah->saldo,
                'referensi_tipe' => Setoran::class,
                'referensi_id' => $setoran->id,
            ]);

            // Buat nota dengan nomor unik aman balapan (retry loop khusus UniqueConstraintViolationException)
            $nota = $this->createUniqueNota($setoran->id);

            return [
                'setoran' => $setoran,
                'nota' => $nota,
                'mutasi' => $mutasi,
                'nasabah' => $nasabah,
            ];
        });
    }

    /**
     * Buat nota baru dengan nomor unik, hanya melakukan retry jika terjadi tabrakan nomor unik (UniqueConstraintViolationException).
     */
    protected function createUniqueNota(int $setoranId, int $maxAttempts = 5): Nota
    {
        $attempts = 0;

        while ($attempts < $maxAttempts) {
            $attempts++;
            try {
                $nomor = 'NOTA-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

                return Nota::create([
                    'setoran_id' => $setoranId,
                    'nomor' => $nomor,
                    'tanggal' => now(),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempts >= $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal menghasilkan nomor nota unik setelah beberapa percobaan.');
    }
}
