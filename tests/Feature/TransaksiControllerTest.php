<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Petugas;
use App\Models\Setoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Transaksi',
            'no_telp' => '6281200002221',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();
    }

    public function test_poin_4_halaman_transaksi_tampil_200_pencarian_dan_csv_filtered(): void
    {
        $n1 = Nasabah::create([
            'nama' => 'Anisa Permata',
            'nik' => '3201010101012221',
            'alamat' => 'Jl. Mawar 1',
            'no_telp' => '6281300002221',
            'password' => 'secret123',
        ]);
        $n2 = Nasabah::create([
            'nama' => 'Bambang Prakoso',
            'nik' => '3201010101012222',
            'alamat' => 'Jl. Melati 2',
            'no_telp' => '6281300002222',
            'password' => 'secret123',
        ]);

        $jenis = JenisSampah::create([
            'kode' => 'P-07',
            'nama' => 'Ember Warna',
            'kategori' => 'Plastik',
        ]);

        Setoran::create([
            'nasabah_id' => $n1->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 6.0,
            'harga_per_kg' => 2500,
            'total_nilai' => 15000,
            'tanggal' => now()->subDay(),
        ]);

        Setoran::create([
            'nasabah_id' => $n2->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 12.0,
            'harga_per_kg' => 2500,
            'total_nilai' => 30000,
            'tanggal' => now(),
        ]);

        // 1. Akses halaman transaksi: 200 OK (tidak redirect ke laporan)
        $res = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.transaksi'));
        $res->assertStatus(200);
        $res->assertSee('Daftar Riwayat Transaksi');
        $res->assertSee('Anisa Permata');
        $res->assertSee('Bambang Prakoso');
        $res->assertSee('Ember Warna (P-07)');

        // 2. Pencarian server-side GET ?q=Anisa
        $resCari = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.transaksi', ['q' => 'Anisa']));
        $resCari->assertStatus(200);
        $resCari->assertSee('Anisa Permata');
        $resCari->assertDontSee('Bambang Prakoso');

        // 3. Download CSV hasil filter ?q=Anisa
        $resCsv = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.transaksi.download', ['q' => 'Anisa']));
        $resCsv->assertOk();
        $this->assertTrue($resCsv->headers->contains('content-type', 'text/csv; charset=UTF-8'));

        ob_start();
        $resCsv->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Anisa Permata', $csv);
        $this->assertStringNotContainsString('Bambang Prakoso', $csv);
        $this->assertStringContainsString('Ember Warna (P-07)', $csv);

        // 4. Link Selengkapnya di dashboard pengelola mengarah ke pengelola.transaksi
        $dashRes = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('href="'.route('pengelola.transaksi').'"', false);
    }
}
