<?php

namespace Database\Seeders;

use App\Models\Petugas;
use App\Services\OtpService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AkunAwalSeeder extends Seeder
{
    /**
     * Membuat HANYA 3 akun petugas awal (ketua, bendahara, pengelola) dari environment variable.
     * Berhenti apabila ada variabel environment yang kosong dan tidak menyimpan kata sandi di kode.
     */
    public function run(): void
    {
        $definisiAkun = [
            'ketua' => [
                'nama_env' => 'AKUN_KETUA_NAMA',
                'telp_env' => 'AKUN_KETUA_TELP',
                'password_env' => 'AKUN_KETUA_PASSWORD',
            ],
            'bendahara' => [
                'nama_env' => 'AKUN_BENDAHARA_NAMA',
                'telp_env' => 'AKUN_BENDAHARA_TELP',
                'password_env' => 'AKUN_BENDAHARA_PASSWORD',
            ],
            'pengelola' => [
                'nama_env' => 'AKUN_PENGELOLA_NAMA',
                'telp_env' => 'AKUN_PENGELOLA_TELP',
                'password_env' => 'AKUN_PENGELOLA_PASSWORD',
            ],
        ];

        $dataSiap = [];

        foreach ($definisiAkun as $jabatan => $keys) {
            $nama = trim((string) env($keys['nama_env'], ''));
            $telp = trim((string) env($keys['telp_env'], ''));
            $password = (string) env($keys['password_env'], '');

            if ($nama === '' || $telp === '' || trim($password) === '') {
                throw new RuntimeException(
                    "AkunAwalSeeder dihentikan: environment variable untuk {$jabatan} ({$keys['nama_env']}, {$keys['telp_env']}, {$keys['password_env']}) wajib diisi."
                );
            }

            $normalizedTelp = OtpService::normalizePhoneNumber($telp);
            if ($normalizedTelp === '') {
                throw new RuntimeException(
                    "AkunAwalSeeder dihentikan: format nomor telepon {$keys['telp_env']} tidak valid."
                );
            }

            $dataSiap[$jabatan] = [
                'nama' => $nama,
                'no_telp' => $normalizedTelp,
                'password' => $password,
            ];
        }

        DB::transaction(function () use ($dataSiap) {
            foreach ($dataSiap as $jabatan => $akun) {
                $petugas = Petugas::firstOrNew(['no_telp' => $akun['no_telp']]);
                $petugas->nama = $akun['nama'];
                $petugas->password = $akun['password'];
                $petugas->foto = null;
                $petugas->jabatan = $jabatan;
                $petugas->save();
            }
        });
    }
}
