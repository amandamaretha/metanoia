<?php

namespace Database\Seeders;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Penjualan;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use App\Services\PenarikanService;
use App\Services\SetoranService;
use Illuminate\Database\Seeder;

/**
 * Hanya untuk uji lokal. Bukan data final.
 *
 * Daftar akun dan sandi uji:
 * Sandi seragam: Uji#12345
 *
 * Petugas:
 * - Pengelola : 6281200000001
 * - Bendahara : 6281200000002
 * - Ketua     : 6281200000003
 *
 * Nasabah:
 * - Nasabah A (Aktif, Saldo Rp 540.000, Tanpa Pengajuan)           : 6281300000001
 * - Nasabah B (Aktif, Saldo Rp 300.000, 1 Pengajuan Menunggu)     : 6281300000002
 * - Nasabah C (Tidak Aktif, Saldo Rp 0)                           : 6281300000003
 */
class DataUjiSeeder extends Seeder
{
    /**
     * Jalankan seeder data uji lokal.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DataUjiSeeder hanya diizinkan berjalan pada environment local.');

            return;
        }

        $sandiUji = 'Uji#12345';

        // 1. Petugas 3 (pengelola, bendahara, ketua)
        $pengelola = Petugas::firstOrNew(['no_telp' => '6281200000001']);
        $pengelola->nama = 'Budi Santoso';
        $pengelola->password = $sandiUji;
        $pengelola->foto = null;
        $pengelola->jabatan = 'pengelola';
        $pengelola->save();

        $bendahara = Petugas::firstOrNew(['no_telp' => '6281200000002']);
        $bendahara->nama = 'Siti Rahmawati';
        $bendahara->password = $sandiUji;
        $bendahara->foto = null;
        $bendahara->jabatan = 'bendahara';
        $bendahara->save();

        $ketua = Petugas::firstOrNew(['no_telp' => '6281200000003']);
        $ketua->nama = 'Hendra Wijaya';
        $ketua->password = $sandiUji;
        $ketua->foto = null;
        $ketua->jabatan = 'ketua';
        $ketua->save();

        // 2. Nasabah 3 (A, B, C)
        $nasabahA = Nasabah::firstOrNew(['no_telp' => '6281300000001']);
        $nasabahA->nama = 'Anisa Permata';
        $nasabahA->nik = '3201010101990001';
        $nasabahA->alamat = 'Jl. Mawar Indah No. 12, RT 01/RW 02';
        $nasabahA->password = $sandiUji;
        $nasabahA->status = 'aktif';
        $nasabahA->created_at = now()->subMonths(7);
        $nasabahA->save();

        $nasabahB = Nasabah::firstOrNew(['no_telp' => '6281300000002']);
        $nasabahB->nama = 'Bambang Prakoso';
        $nasabahB->nik = '3201010101990002';
        $nasabahB->alamat = 'Jl. Melati Asri No. 45, RT 03/RW 04';
        $nasabahB->password = $sandiUji;
        $nasabahB->status = 'aktif';
        $nasabahB->created_at = now()->subMonths(7);
        $nasabahB->save();

        $nasabahC = Nasabah::firstOrNew(['no_telp' => '6281300000003']);
        $nasabahC->nama = 'Citra Dewi';
        $nasabahC->nik = '3201010101990003';
        $nasabahC->alamat = 'Jl. Cempaka Putih No. 78, RT 05/RW 06';
        $nasabahC->password = $sandiUji;
        $nasabahC->status = 'tidak_aktif';
        $nasabahC->saldo = 0;
        $nasabahC->created_at = now()->subMonths(7);
        $nasabahC->save();

        // 3. Jenis Sampah 6 beserta Harga 3 Kondisi
        $daftarSampah = [
            [
                'kode' => 'P06',
                'nama' => 'Cup Bening Bersih',
                'kategori' => 'Plastik',
                'deskripsi' => 'Gelas plastik PP/PET bening bersih tanpa tutup dan sedotan',
                'harga' => [
                    'sudah_dipilah' => 4000,
                    'belum_dipilah' => 3000,
                    'campuran' => 2500,
                ],
            ],
            [
                'kode' => 'P07',
                'nama' => 'Botol Putih',
                'kategori' => 'Plastik',
                'deskripsi' => 'Botol plastik HDPE/PET putih susu bersih',
                'harga' => [
                    'sudah_dipilah' => 3500,
                    'belum_dipilah' => 2500,
                    'campuran' => 2000,
                ],
            ],
            [
                'kode' => 'POB',
                'nama' => 'Ember Hitam',
                'kategori' => 'Plastik',
                'deskripsi' => 'Emberan plastik hitam tebal',
                'harga' => [
                    'sudah_dipilah' => 2500,
                    'belum_dipilah' => 1800,
                    'campuran' => 1500,
                ],
            ],
            [
                'kode' => 'K01',
                'nama' => 'Kertas Putih Arsip',
                'kategori' => 'Kertas',
                'deskripsi' => 'Kertas HVS putih bekas arsip dan dokumen tanpa staples',
                'harga' => [
                    'sudah_dipilah' => 3000,
                    'belum_dipilah' => 2200,
                    'campuran' => 1800,
                ],
            ],
            [
                'kode' => 'A3',
                'nama' => 'Aluminium',
                'kategori' => 'Logam',
                'deskripsi' => 'Kaleng minuman dan perkakas aluminium bersih',
                'harga' => [
                    'sudah_dipilah' => 15000,
                    'belum_dipilah' => 12000,
                    'campuran' => 10000,
                ],
            ],
            [
                'kode' => '808',
                'nama' => 'Beling',
                'kategori' => 'Kaca',
                'deskripsi' => 'Pecahan dan botol kaca/beling utuh',
                'harga' => [
                    'sudah_dipilah' => 1000,
                    'belum_dipilah' => 700,
                    'campuran' => 500,
                ],
            ],
        ];

        $tanggalMulaiHarga = now(\App\Support\Periode::TIMEZONE)->subDays(30)->toDateString();
        $modelSampah = [];

        foreach ($daftarSampah as $item) {
            $jenis = JenisSampah::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'kategori' => $item['kategori'],
                    'deskripsi' => $item['deskripsi'],
                    'gambar' => null,
                ]
            );

            $modelSampah[$item['kode']] = $jenis;

            foreach (['sudah_dipilah', 'belum_dipilah', 'campuran'] as $kondisi) {
                HargaSampah::updateOrCreate(
                    [
                        'jenis_sampah_id' => $jenis->id,
                        'kondisi' => $kondisi,
                    ],
                    [
                        'harga_per_kg' => $item['harga'][$kondisi],
                        'tanggal_mulai' => $tanggalMulaiHarga,
                        'tanggal_berakhir' => null,
                    ]
                );
            }
        }

        // 4. Setoran 6 dalam 7 hari terakhir lewat SetoranService (A: 540.000, B: 300.000)
        $sudahAdaSetoran = Setoran::whereIn('nasabah_id', [$nasabahA->id, $nasabahB->id])->exists();

        if (! $sudahAdaSetoran) {
            $nasabahA->saldo = 0;
            $nasabahA->save();

            $nasabahB->saldo = 0;
            $nasabahB->save();

            /** @var SetoranService $setoranService */
            $setoranService = app(SetoranService::class);

            $tz = \App\Support\Periode::TIMEZONE;
            $nowJkt = now($tz);
            $pekanIni = \App\Support\Periode::pekan(0);
            $pekanLalu = \App\Support\Periode::pekan(-1);
            $seninIni = $pekanIni['start']->copy()->setTime(9, 0);
            $seninLalu = $pekanLalu['start']->copy()->setTime(9, 0);
            $hariIni = $nowJkt->copy()->startOfDay()->addHours(8);

            $skenarioSetoran = [
                // Nasabah A (Total 540.000)
                [
                    'nasabah' => $nasabahA,
                    'kode_sampah' => 'A3',
                    'kondisi' => 'sudah_dipilah', // 15.000 / kg
                    'berat' => 20, // 300.000
                    'tanggal' => $seninIni->copy(),
                ],
                [
                    'nasabah' => $nasabahA,
                    'kode_sampah' => 'P06',
                    'kondisi' => 'sudah_dipilah', // 4.000 / kg
                    'berat' => 35, // 140.000
                    'tanggal' => $hariIni->copy(),
                ],
                [
                    'nasabah' => $nasabahA,
                    'kode_sampah' => 'P07',
                    'kondisi' => 'belum_dipilah', // 2.500 / kg
                    'berat' => 40, // 100.000
                    'tanggal' => $seninLalu->copy()->addDays(2),
                ],
                // Nasabah B (Total 300.000)
                [
                    'nasabah' => $nasabahB,
                    'kode_sampah' => 'A3',
                    'kondisi' => 'belum_dipilah', // 12.000 / kg
                    'berat' => 10, // 120.000
                    'tanggal' => $seninIni->copy()->addMinutes(30),
                ],
                [
                    'nasabah' => $nasabahB,
                    'kode_sampah' => 'POB',
                    'kondisi' => 'sudah_dipilah', // 2.500 / kg
                    'berat' => 40, // 100.000
                    'tanggal' => $hariIni->copy()->addMinutes(30),
                ],
                [
                    'nasabah' => $nasabahB,
                    'kode_sampah' => '808',
                    'kondisi' => 'sudah_dipilah', // 1.000 / kg
                    'berat' => 80, // 80.000
                    'tanggal' => $seninLalu->copy()->addDays(4),
                ],
            ];

            foreach ($skenarioSetoran as $setoranItem) {
                $jenisItem = $modelSampah[$setoranItem['kode_sampah']];

                $hasil = $setoranService->processSetoran(
                    $setoranItem['nasabah']->id,
                    $pengelola->id,
                    $jenisItem->id,
                    $setoranItem['kondisi'],
                    $setoranItem['berat']
                );

                // Sesuaikan tanggal setoran, nota, dan mutasi saldo ke rentang 7 hari terakhir
                $hasil['setoran']->update(['tanggal' => $setoranItem['tanggal']]);
                $hasil['nota']->update(['tanggal' => $setoranItem['tanggal']]);
                $hasil['mutasi']->update([
                    'created_at' => $setoranItem['tanggal'],
                    'updated_at' => $setoranItem['tanggal'],
                ]);
            }
        }

        // 5. Penarikan Nasabah B: 1 pengajuan menunggu nominal 150.000
        $adaPenarikanB = Penarikan::where('nasabah_id', $nasabahB->id)
            ->where('status', 'menunggu')
            ->exists();

        if (! $adaPenarikanB) {
            /** @var PenarikanService $penarikanService */
            $penarikanService = app(PenarikanService::class);
            $penarikanB = $penarikanService->ajukan($nasabahB->fresh(), 150000);
            $penarikanB->update(['tanggal_pengajuan' => now()->subDays(1)]);
        }

        // 6. Penjualan 1
        Penjualan::updateOrCreate(
            ['nomor' => 'T00001'],
            [
                'tanggal_pengangkutan' => now()->subDays(3)->toDateString(),
                'total_berat' => 120.00,
                'total_nilai' => 1500000,
            ]
        );

        // 7. Transaksi Keuangan 8 (campuran pemasukan dan pengeluaran)
        $daftarTransaksi = [
            [
                'tanggal' => now()->subDays(6)->toDateString(),
                'jenis' => 'pemasukan',
                'nominal' => 1500000,
                'keterangan' => 'Penerimaan hasil penjualan material daur ulang ke BSI',
            ],
            [
                'tanggal' => now()->subDays(5)->toDateString(),
                'jenis' => 'pemasukan',
                'nominal' => 250000,
                'keterangan' => 'Infaq operasional bank sampah dari warga perumahan',
            ],
            [
                'tanggal' => now()->subDays(5)->toDateString(),
                'jenis' => 'pengeluaran',
                'nominal' => 75000,
                'keterangan' => 'Pembelian karung wadah sampah dan tali rafia operasional',
            ],
            [
                'tanggal' => now()->subDays(4)->toDateString(),
                'jenis' => 'pemasukan',
                'nominal' => 180000,
                'keterangan' => 'Penerimaan penjualan pupuk kompos organik olahan',
            ],
            [
                'tanggal' => now()->subDays(3)->toDateString(),
                'jenis' => 'pengeluaran',
                'nominal' => 120000,
                'keterangan' => 'Biaya konsumsi relawan dan kader kerja bakti penimbangan',
            ],
            [
                'tanggal' => now()->subDays(2)->toDateString(),
                'jenis' => 'pemasukan',
                'nominal' => 500000,
                'keterangan' => 'Penerimaan bantuan kas swadaya peduli lingkungan',
            ],
            [
                'tanggal' => now()->subDays(2)->toDateString(),
                'jenis' => 'pengeluaran',
                'nominal' => 350000,
                'keterangan' => 'Pembelian timbangan gantung digital cadangan pos penimbangan',
            ],
            [
                'tanggal' => now()->subDays(1)->toDateString(),
                'jenis' => 'pemasukan',
                'nominal' => 400000,
                'keterangan' => 'Penerimaan jasa pemilahan sampah anorganik kemitraan',
            ],
        ];

        foreach ($daftarTransaksi as $trx) {
            TransaksiKeuangan::updateOrCreate(
                ['keterangan' => $trx['keterangan']],
                [
                    'petugas_id' => $bendahara->id,
                    'tanggal' => $trx['tanggal'],
                    'jenis' => $trx['jenis'],
                    'nominal' => $trx['nominal'],
                    'lampiran' => null,
                ]
            );
        }
    }
}
