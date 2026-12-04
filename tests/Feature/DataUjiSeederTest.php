<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\MutasiSaldo;
use App\Models\Nasabah;
use App\Models\Nota;
use App\Models\Penarikan;
use App\Models\Penjualan;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use Database\Seeders\DataUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DataUjiSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:petugas:6281200000001|127.0.0.1');
        RateLimiter::clear('login:petugas:6281200000002|127.0.0.1');
        RateLimiter::clear('login:petugas:6281200000003|127.0.0.1');
        RateLimiter::clear('login:api:nasabah:6281300000001|127.0.0.1');
    }

    public function test_seeder_tidak_membuat_data_pada_environment_testing(): void
    {
        $this->assertSame('testing', app()->environment());

        $seeder = new DataUjiSeeder;
        $seeder->run();

        $this->assertDatabaseCount('petugas', 0);
        $this->assertDatabaseCount('nasabah', 0);
        $this->assertDatabaseCount('jenis_sampah', 0);
        $this->assertDatabaseCount('harga_sampah', 0);
        $this->assertDatabaseCount('setoran', 0);
        $this->assertDatabaseCount('nota', 0);
        $this->assertDatabaseCount('mutasi_saldo', 0);
        $this->assertDatabaseCount('penarikan', 0);
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('transaksi_keuangan', 0);
    }

    public function test_seeder_membuat_data_lengkap_pada_environment_local(): void
    {
        $this->app['env'] = 'local';
        $this->assertTrue(app()->environment('local'));

        $seeder = new DataUjiSeeder;
        $seeder->run();
        $this->app['env'] = 'testing';

        // 1. Verifikasi Petugas
        $this->assertDatabaseCount('petugas', 3);
        $this->assertDatabaseHas('petugas', [
            'no_telp' => '6281200000001',
            'jabatan' => 'pengelola',
            'nama' => 'Budi Santoso',
        ]);
        $this->assertDatabaseHas('petugas', [
            'no_telp' => '6281200000002',
            'jabatan' => 'bendahara',
            'nama' => 'Siti Rahmawati',
        ]);
        $this->assertDatabaseHas('petugas', [
            'no_telp' => '6281200000003',
            'jabatan' => 'ketua',
            'nama' => 'Hendra Wijaya',
        ]);

        // 2. Verifikasi Nasabah
        $this->assertDatabaseCount('nasabah', 3);
        $nasabahA = Nasabah::where('no_telp', '6281300000001')->firstOrFail();
        $this->assertSame('aktif', $nasabahA->status);
        $this->assertSame(486000, (int) $nasabahA->saldo);

        $nasabahB = Nasabah::where('no_telp', '6281300000002')->firstOrFail();
        $this->assertSame('aktif', $nasabahB->status);
        $this->assertSame(270000, (int) $nasabahB->saldo);

        $nasabahC = Nasabah::where('no_telp', '6281300000003')->firstOrFail();
        $this->assertSame('tidak_aktif', $nasabahC->status);
        $this->assertSame(0, (int) $nasabahC->saldo);

        // 3. Verifikasi Jenis Sampah & Harga Sampah
        $this->assertDatabaseCount('jenis_sampah', 6);
        $this->assertDatabaseCount('harga_sampah', 18);

        // 4. Verifikasi Setoran, Nota, Mutasi
        $this->assertDatabaseCount('setoran', 6);
        $this->assertDatabaseCount('nota', 6);
        $this->assertDatabaseCount('mutasi_saldo', 6);

        // 5. Verifikasi Penarikan
        $this->assertDatabaseCount('penarikan', 1);
        $this->assertDatabaseHas('penarikan', [
            'nasabah_id' => $nasabahB->id,
            'nominal' => 150000,
            'status' => 'menunggu',
        ]);

        // 6. Verifikasi Penjualan
        $this->assertDatabaseCount('penjualan', 1);
        $this->assertDatabaseHas('penjualan', [
            'nomor' => 'T00001',
        ]);

        // 7. Verifikasi Transaksi Keuangan
        $this->assertDatabaseCount('transaksi_keuangan', 8);
    }

    public function test_seeder_bersifat_idempotent_dijalankan_dua_kali(): void
    {
        $this->app['env'] = 'local';

        $seeder = new DataUjiSeeder;
        $seeder->run();
        $seeder->run();
        $this->app['env'] = 'testing';

        $this->assertDatabaseCount('petugas', 3);
        $this->assertDatabaseCount('nasabah', 3);
        $this->assertDatabaseCount('jenis_sampah', 6);
        $this->assertDatabaseCount('harga_sampah', 18);
        $this->assertDatabaseCount('setoran', 6);
        $this->assertDatabaseCount('nota', 6);
        $this->assertDatabaseCount('mutasi_saldo', 6);
        $this->assertDatabaseCount('penarikan', 1);
        $this->assertDatabaseCount('penjualan', 1);
        $this->assertDatabaseCount('transaksi_keuangan', 8);

        $nasabahA = Nasabah::where('no_telp', '6281300000001')->firstOrFail();
        $this->assertSame(486000, (int) $nasabahA->saldo);

        $nasabahB = Nasabah::where('no_telp', '6281300000002')->firstOrFail();
        $this->assertSame(270000, (int) $nasabahB->saldo);
    }

    public function test_login_petugas_web_dan_nasabah_api(): void
    {
        $this->app['env'] = 'local';
        (new DataUjiSeeder)->run();
        $this->app['env'] = 'testing';

        // 1. Web Login Pengelola
        $resPengelola = $this->post('/login/petugas', [
            'telepon' => '6281200000001',
            'password' => 'Uji#12345',
        ]);
        $resPengelola->assertRedirect(route('pengelola.dashboard'));
        $this->assertAuthenticatedAs(Petugas::where('no_telp', '6281200000001')->first(), 'petugas');
        $this->post('/logout');

        // 2. Web Login Bendahara
        $resBendahara = $this->post('/login/petugas', [
            'telepon' => '6281200000002',
            'password' => 'Uji#12345',
        ]);
        $resBendahara->assertRedirect(route('bendahara.dashboard'));
        $this->assertAuthenticatedAs(Petugas::where('no_telp', '6281200000002')->first(), 'petugas');
        $this->post('/logout');

        // 3. Web Login Ketua
        $resKetua = $this->post('/login/petugas', [
            'telepon' => '6281200000003',
            'password' => 'Uji#12345',
        ]);
        $resKetua->assertRedirect(route('ketua.dashboard'));
        $this->assertAuthenticatedAs(Petugas::where('no_telp', '6281200000003')->first(), 'petugas');
        $this->post('/logout');

        // 4. API Login Nasabah A
        $resNasabah = $this->postJson('/api/auth/login', [
            'telepon' => '6281300000001',
            'password' => 'Uji#12345',
        ]);
        $resNasabah->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'token_type',
                'nasabah' => [
                    'id',
                    'nama',
                    'no_telp',
                    'saldo',
                    'status',
                ],
            ]);
        $this->assertSame('Bearer', $resNasabah->json('token_type'));
        $this->assertSame('Anisa Permata', $resNasabah->json('nasabah.nama'));
    }

    public function test_tanggal_setoran_seeder_relatif_termasuk_senin_pekan_ini_pekan_lalu_dan_bulan_ini(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 7, 10, 0, 0, \App\Support\Periode::TIMEZONE));

        try {
            $this->app['env'] = 'local';
            (new DataUjiSeeder)->run();
            $this->app['env'] = 'testing';

            $pekanIni = \App\Support\Periode::pekan(0);
            $pekanLalu = \App\Support\Periode::pekan(-1);
            $bulanIni = \App\Support\Periode::bulanBerjalan();

            $setoranPekanIni = Setoran::terkonfirmasi()
                ->dalamRentangTanggal($pekanIni['start_date'], $pekanIni['end_date'])
                ->get();
            $this->assertGreaterThanOrEqual(1, $setoranPekanIni->count());
            $this->assertTrue(
                $setoranPekanIni->contains(fn (Setoran $s) => \Carbon\Carbon::parse($s->tanggal)->toDateString() === $pekanIni['start_date']),
                'Minimal satu setoran seeder harus jatuh pada hari Senin pekan ini.'
            );

            $setoranPekanLalu = Setoran::terkonfirmasi()
                ->dalamRentangTanggal($pekanLalu['start_date'], $pekanLalu['end_date'])
                ->count();
            $this->assertGreaterThanOrEqual(1, $setoranPekanLalu);

            $setoranBulanIni = Setoran::terkonfirmasi()
                ->dalamRentangTanggal($bulanIni['start_date'], $bulanIni['end_date'])
                ->count();
            $this->assertGreaterThanOrEqual(1, $setoranBulanIni);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_foto_profil_petugas_tampil_dengan_fallback_dicebear(): void
    {
        $petugas = new Petugas([
            'nama' => 'Foto Uji',
            'no_telp' => '6281299990001',
            'password' => 'secret123',
            'foto' => null,
        ]);
        $petugas->forceFill(['jabatan' => 'pengelola'])->save();

        $this->actingAs($petugas, 'petugas')
            ->get(route('pengelola.dashboard'))
            ->assertOk()
            ->assertSee('api.dicebear.com');

        $petugas->forceFill(['foto' => 'profil/pengelola.jpg'])->save();

        $this->actingAs($petugas->fresh(), 'petugas')
            ->get(route('pengelola.dashboard'))
            ->assertOk()
            ->assertSee('storage/profil/pengelola.jpg');
    }
}
