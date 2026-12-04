<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AktivasiNasabahOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Nasabah $nasabahTidakAktif;

    protected JenisSampah $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Aktivasi',
            'no_telp' => '6281200004001',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->nasabahTidakAktif = Nasabah::create([
            'nama' => 'Nasabah Tidak Aktif',
            'nik' => '3201010101018004',
            'alamat' => 'Jl. Melati No. 4',
            'no_telp' => '6281300008004',
            'password' => 'secret123',
        ]);
        $this->nasabahTidakAktif->forceFill([
            'status' => 'tidak_aktif',
            'saldo' => 0,
        ])->save();

        $this->jenis = JenisSampah::create([
            'kode' => 'P20',
            'nama' => 'Botol Bening',
            'kategori' => 'Plastik',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 4000,
            'tanggal_mulai' => now('Asia/Jakarta')->toDateString(),
            'tanggal_berakhir' => null,
        ]);
    }

    public function test_login_api_gagal_tidak_mengubah_status_dan_berhasil_mengaktifkan(): void
    {
        $resFail = $this->postJson(route('api.login'), [
            'telepon' => '081300008004',
            'password' => 'salah-password',
        ]);
        $resFail->assertStatus(422);
        $this->nasabahTidakAktif->refresh();
        $this->assertSame('tidak_aktif', $this->nasabahTidakAktif->status);

        $resOk = $this->postJson(route('api.login'), [
            'telepon' => '081300008004',
            'password' => 'secret123',
        ]);
        $resOk->assertOk();
        $this->assertNotEmpty($resOk->json('token'));

        $this->nasabahTidakAktif->refresh();
        $this->assertSame('aktif', $this->nasabahTidakAktif->status);
    }

    public function test_penimbangan_tidak_diblokir_dan_konfirmasi_setoran_mengaktifkan_nasabah(): void
    {
        $this->actingAs($this->pengelola, 'petugas');

        $this->getJson(route('pengelola.penimbangan.check-nasabah', $this->nasabahTidakAktif))
            ->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        Cache::put('idempotency:setoran:tok-aktivasi', true, now()->addHour());

        $resSetoran = $this->postJson(route('pengelola.penimbangan.store'), [
            'nasabah_id' => $this->nasabahTidakAktif->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 2.5,
            'idempotency_token' => 'tok-aktivasi',
        ]);

        $resSetoran->assertOk()->assertJson([
            'success' => true,
            'data' => [
                'status_nasabah' => 'aktif',
            ],
        ]);

        $this->nasabahTidakAktif->refresh();
        $this->assertSame('aktif', $this->nasabahTidakAktif->status);
    }
}
