<?php

namespace App\Services;

use App\Models\MutasiSaldo;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\TransaksiKeuangan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenarikanService
{
    /**
     * Nasabah mengajukan penarikan saldo tabungan.
     *
     *
     * @throws InvalidArgumentException
     */
    public function ajukan(Nasabah $nasabah, int|string $nominalInput): Penarikan
    {
        // 1. Validasi nominal integer > 0
        if (! is_numeric($nominalInput) || (int) $nominalInput <= 0 || (int) $nominalInput != $nominalInput) {
            throw new InvalidArgumentException('Nominal penarikan harus berupa bilangan bulat lebih dari 0.');
        }

        $nominal = (int) $nominalInput;

        // 2. Periksa status akun
        if ($nasabah->status !== 'aktif') {
            throw new InvalidArgumentException('Akun nasabah tidak aktif. Pengajuan penarikan tidak dapat diproses.');
        }

        // 3. Periksa masa aktif akun (periode penarikan minimal sejak pendaftaran)
        $periodeBulan = (int) config('metanoia.penarikan.periode_bulan', 6);
        if ($periodeBulan > 0 && $nasabah->created_at) {
            $earliestDate = $nasabah->created_at->copy()->addMonthsNoOverflow($periodeBulan);
            if (now()->lt($earliestDate)) {
                $tanggalFormat = $earliestDate->translatedFormat('d F Y');
                throw new InvalidArgumentException("Penarikan belum dapat diajukan. Penarikan saldo baru dapat dilakukan paling cepat pada tanggal {$tanggalFormat} (minimal {$periodeBulan} bulan sejak pendaftaran).");
            }
        }

        // 4. Periksa kecukupan saldo saat pengajuan
        if ($nominal > $nasabah->saldo) {
            throw new InvalidArgumentException('Saldo tabungan Anda tidak mencukupi untuk melakukan penarikan nominal ini.');
        }

        // 4. Periksa apakah sudah ada pengajuan berstatus 'menunggu'
        $adaMenunggu = Penarikan::where('nasabah_id', $nasabah->id)
            ->where('status', 'menunggu')
            ->exists();

        if ($adaMenunggu) {
            throw new InvalidArgumentException('Anda masih memiliki pengajuan penarikan yang menunggu persetujuan.');
        }

        // 5. Periksa apakah sudah ada pengajuan berstatus 'disetujui' namun belum diserahkan
        $adaDisetujuiBelumDiserahkan = Penarikan::where('nasabah_id', $nasabah->id)
            ->where('status', 'disetujui')
            ->whereNull('tanggal_diserahkan')
            ->exists();

        if ($adaDisetujuiBelumDiserahkan) {
            throw new InvalidArgumentException('Anda masih memiliki pengajuan penarikan yang telah disetujui namun belum diserahkan.');
        }

        return Penarikan::create([
            'nasabah_id' => $nasabah->id,
            'nominal' => $nominal,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);
    }

    /**
     * Ketua menyetujui pengajuan penarikan.
     * Menerapkan DB::transaction + lockForUpdate penarikan dan nasabah.
     * Wajib status 'menunggu'. Tetap cek saldo >= nominal (jika kurang: success=false, status tetap menunggu).
     * Mode 'penyerahan' (default): TIDAK mengurangi saldo, saldo baru dipotong saat uang diserahkan oleh Bendahara.
     * Mode 'persetujuan': memanggil terapkanPenyerahan dalam transaksi yang sama (saldo dicek ulang, diserahkan_oleh = petugas persetujuan, tanggal_diserahkan = sekarang).
     * Keputusan hanya dapat diambil sekali.
     *
     * @return array{success: bool, message: string, penarikan: Penarikan, saldo_berubah: bool}
     *
     * @throws InvalidArgumentException
     */
    public function setujui(Penarikan $penarikan, int $petugasId, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($penarikan, $petugasId, $catatan) {
            /** @var Penarikan $lockedPenarikan */
            $lockedPenarikan = Penarikan::where('id', $penarikan->id)->lockForUpdate()->firstOrFail();

            // Keputusan hanya boleh diambil satu kali
            if ($lockedPenarikan->status !== 'menunggu') {
                throw new InvalidArgumentException('Keputusan sudah pernah diambil untuk pengajuan ini.');
            }

            /** @var Nasabah $lockedNasabah */
            $lockedNasabah = Nasabah::where('id', $lockedPenarikan->nasabah_id)->lockForUpdate()->firstOrFail();

            // CEK ULANG SALDO NASABAH
            if ($lockedNasabah->saldo < $lockedPenarikan->nominal) {
                // Saldo tidak cukup saat disetujui -> tolak dengan pesan dan status TETAP "menunggu"
                return [
                    'success' => false,
                    'message' => 'Saldo nasabah saat ini tidak mencukupi untuk disetujui. Status pengajuan tetap menunggu.',
                    'penarikan' => $lockedPenarikan,
                    'saldo_berubah' => false,
                ];
            }

            // Update status penarikan
            $lockedPenarikan->update([
                'status' => 'disetujui',
                'catatan' => $catatan,
                'diputuskan_oleh' => $petugasId,
                'tanggal_keputusan' => now(),
            ]);

            $mode = config('metanoia.penarikan.potong_saldo_saat', 'persetujuan');
            $saldoBerubah = false;

            if ($mode === 'persetujuan') {
                $this->terapkanPenyerahan($lockedPenarikan, $lockedNasabah, $petugasId);
                $saldoBerubah = true;
            }

            return [
                'success' => true,
                'message' => 'Pengajuan Berhasil Disetujui!',
                'penarikan' => $lockedPenarikan->fresh(),
                'saldo_berubah' => $saldoBerubah,
            ];
        });
    }

    /**
     * Bendahara menyerahkan uang penarikan kepada nasabah di loket.
     * Menerapkan DB::transaction + lockForUpdate penarikan dan nasabah.
     * Wajib status 'disetujui' dan tanggal_diserahkan NULL (jika tidak: InvalidArgumentException).
     * Cek ulang saldo >= nominal (kurang: success=false tanpa perubahan).
     * Kurangi saldo nasabah, catat mutasi saldo jenis penarikan,
     * catat transaksi keuangan pengeluaran kas, serta isi tanggal_diserahkan dan diserahkan_oleh.
     * Hanya bisa dilakukan satu kali.
     *
     * @return array{success: bool, message: string, penarikan: Penarikan, saldo_berubah: bool}
     *
     * @throws InvalidArgumentException
     */
    public function serahkan(Penarikan $penarikan, int $petugasId): array
    {
        return DB::transaction(function () use ($penarikan, $petugasId) {
            /** @var Penarikan $lockedPenarikan */
            $lockedPenarikan = Penarikan::where('id', $penarikan->id)->lockForUpdate()->firstOrFail();

            $mode = config('metanoia.penarikan.potong_saldo_saat', 'persetujuan');
            if ($mode === 'persetujuan') {
                throw new InvalidArgumentException('Saldo sudah dipotong saat persetujuan');
            }

            if ($lockedPenarikan->status !== 'disetujui' || $lockedPenarikan->tanggal_diserahkan !== null) {
                throw new InvalidArgumentException('Penarikan belum disetujui atau sudah pernah diserahkan.');
            }

            /** @var Nasabah $lockedNasabah */
            $lockedNasabah = Nasabah::where('id', $lockedPenarikan->nasabah_id)->lockForUpdate()->firstOrFail();

            // Cek ulang saldo >= nominal
            if ($lockedNasabah->saldo < $lockedPenarikan->nominal) {
                return [
                    'success' => false,
                    'message' => 'Saldo nasabah saat ini tidak mencukupi untuk penyerahan penarikan.',
                    'penarikan' => $lockedPenarikan,
                    'saldo_berubah' => false,
                ];
            }

            $this->terapkanPenyerahan($lockedPenarikan, $lockedNasabah, $petugasId);

            return [
                'success' => true,
                'message' => 'Uang penarikan saldo berhasil diserahkan kepada nasabah.',
                'penarikan' => $lockedPenarikan->fresh(),
                'saldo_berubah' => true,
            ];
        });
    }

    /**
     * Inti pemotongan saldo, pencatatan mutasi saldo, transaksi keuangan pengeluaran kas,
     * dan pengisian status tanggal_diserahkan serta diserahkan_oleh.
     */
    private function terapkanPenyerahan(Penarikan $lockedPenarikan, Nasabah $lockedNasabah, int $petugasId): void
    {
        // 1. Kurangi saldo nasabah
        $lockedNasabah->saldo -= $lockedPenarikan->nominal;
        $lockedNasabah->save();

        // 2. Catat mutasi saldo jenis penarikan
        MutasiSaldo::create([
            'nasabah_id' => $lockedNasabah->id,
            'jenis' => 'penarikan',
            'jumlah' => $lockedPenarikan->nominal,
            'saldo_sesudah' => $lockedNasabah->saldo,
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $lockedPenarikan->id,
        ]);

        // 3. Catat pengeluaran ke kas bendahara (DFD Level 1 Proses 5.0)
        TransaksiKeuangan::create([
            'tanggal' => now(),
            'jenis' => 'pengeluaran',
            'nominal' => $lockedPenarikan->nominal,
            'keterangan' => 'Penarikan saldo nasabah ' . $lockedNasabah->nama . ' (ID Penarikan: ' . $lockedPenarikan->id . ')',
            'petugas_id' => $petugasId,
        ]);

        // 4. Isi tanggal_diserahkan dan diserahkan_oleh
        $lockedPenarikan->update([
            'tanggal_diserahkan' => now(),
            'diserahkan_oleh' => $petugasId,
        ]);
    }

    /**
     * Ketua atau Bendahara menolak pengajuan penarikan.
     * Saldo nasabah tidak berubah, status diubah menjadi 'ditolak'.
     * Keputusan hanya boleh diambil sekali.
     *
     * @return array{success: bool, message: string, penarikan: Penarikan}
     *
     * @throws InvalidArgumentException
     */
    public function tolak(Penarikan $penarikan, int $petugasId, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($penarikan, $petugasId, $catatan) {
            /** @var Penarikan $lockedPenarikan */
            $lockedPenarikan = Penarikan::where('id', $penarikan->id)->lockForUpdate()->firstOrFail();

            if ($lockedPenarikan->status !== 'menunggu') {
                throw new InvalidArgumentException('Keputusan sudah pernah diambil untuk pengajuan ini.');
            }

            $lockedPenarikan->update([
                'status' => 'ditolak',
                'catatan' => $catatan,
                'diputuskan_oleh' => $petugasId,
                'tanggal_keputusan' => now(),
            ]);

            return [
                'success' => true,
                'message' => 'Mohon Maaf Pengajuan ditolak!',
                'penarikan' => $lockedPenarikan->fresh(),
            ];
        });
    }
}
