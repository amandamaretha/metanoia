<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Penjualan;
use App\Models\Petugas;
use App\Models\Setoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjualanStokTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Nasabah $nasabah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Penjualan',
            'no_telp' => '6281200005001',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->nasabah = Nasabah::create([
            'nama' => 'Nasabah Penjualan',
            'nik' => '3201010101018005',
            'alamat' => 'Jl. Penjualan No. 5',
            'no_telp' => '6281300008005',
            'password' => 'secret123',
            'status' => 'aktif',
            'saldo' => 0,
        ]);
    }

    public function test_rincian_stok_lima_kategori_proporsional_tampil_di_halaman_penjualan(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $plastik = JenisSampah::create(['kode' => 'P51', 'nama' => 'Plastik', 'kategori' => 'Plastik']);
        $kertas = JenisSampah::create(['kode' => 'K51', 'nama' => 'Kertas', 'kategori' => 'Kertas']);
        $logam = JenisSampah::create(['kode' => 'L51', 'nama' => 'Logam', 'kategori' => 'Logam']);
        $kaca = JenisSampah::create(['kode' => 'G51', 'nama' => 'Kaca', 'kategori' => 'Kaca']);
        $lainnya = JenisSampah::create(['kode' => 'X51', 'nama' => 'Lainnya', 'kategori' => 'Lainnya']);

        foreach ([
            [$plastik, 50.0],
            [$kertas, 30.0],
            [$logam, 15.0],
            [$kaca, 10.0],
            [$lainnya, 15.0],
        ] as [$jenis, $berat]) {
            Setoran::create([
                'nasabah_id' => $this->nasabah->id,
                'petugas_id' => $this->pengelola->id,
                'jenis_sampah_id' => $jenis->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => $berat,
                'harga_per_kg' => 1000,
                'total_nilai' => (int) ($berat * 1000),
                'bagian_nasabah' => (int) ($berat * 900),
                'bagian_bsse' => (int) ($berat * 100),
                'tanggal' => $today,
            ]);
        }

        // Total masuk 120 Kg, dijual 12.6 Kg -> sisa stok 107.4 Kg
        Penjualan::create([
            'tanggal_pengangkutan' => $today,
            'total_berat' => 12.6,
            'total_nilai' => 150000,
        ]);

        $res = $this->get(route('pengelola.laporan.penjualan'))->assertOk();
        $rincian = $res->viewData('rincianStok');

        $this->assertEqualsWithDelta(107.4, array_sum($rincian), 0.15);
        $this->assertEqualsWithDelta(50.0 * (107.4 / 120.0), $rincian['Plastik'], 0.05);

        $html = $res->getContent();
        $this->assertStringNotContainsString('<span class="text-sm font-extrabold text-black">-</span>', $html);
        $res->assertSee(number_format($rincian['Plastik'], 1, ',', '.').' Kg');
    }

    public function test_simpan_penjualan_koma_desimal_habis_stok_diterima_dan_melebihi_stok_ditolak(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $plastik = JenisSampah::create(['kode' => 'P52', 'nama' => 'Plastik Bening', 'kategori' => 'Plastik']);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $plastik->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 107.4,
            'harga_per_kg' => 3000,
            'total_nilai' => 322200,
            'bagian_nasabah' => 289900,
            'bagian_bsse' => 32300,
            'tanggal' => $today,
        ]);

        // Melebihi stok -> ditolak
        $resLebih = $this->from(route('pengelola.laporan.penjualan'))
            ->post(route('pengelola.penjualan.store'), [
                'tanggal_pengangkutan' => $today,
                'total_berat' => '120',
                'total_nilai' => '300000',
            ]);
        $resLebih->assertRedirect(route('pengelola.laporan.penjualan'));
        $resLebih->assertSessionHasErrors('total_berat');
        $this->assertSame(0, Penjualan::count());

        // Tepat habis stok pakai koma -> diterima
        $resPas = $this->from(route('pengelola.laporan.penjualan'))
            ->post(route('pengelola.penjualan.store'), [
                'tanggal_pengangkutan' => $today,
                'total_berat' => '107,4',
                'total_nilai' => '350000',
            ]);
        $resPas->assertRedirect(route('pengelola.laporan.penjualan'));
        $resPas->assertSessionHasNoErrors();

        $penjualan = Penjualan::firstOrFail();
        $this->assertEquals(107.4, (float) $penjualan->total_berat);

        $resAfter = $this->get(route('pengelola.laporan.penjualan'))->assertOk();
        $this->assertSame(0.0, (float) $resAfter->viewData('stokSaatIni'));
    }

    public function test_edit_penjualan_tidak_menghitung_berat_lama_sebagai_pengurang_stok(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $plastik = JenisSampah::create(['kode' => 'P53', 'nama' => 'Plastik Edit', 'kategori' => 'Plastik']);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $plastik->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 150.0,
            'harga_per_kg' => 3000,
            'total_nilai' => 450000,
            'bagian_nasabah' => 405000,
            'bagian_bsse' => 45000,
            'tanggal' => $today,
        ]);

        $penjualan = Penjualan::create([
            'tanggal_pengangkutan' => $today,
            'total_berat' => 110.0,
            'total_nilai' => 300000,
        ]);

        // Edit ke 140,5 Kg (< 150) harus diterima meskipun sisa stok sebelum edit = 40 Kg
        $resOk = $this->from(route('pengelola.laporan.penjualan'))
            ->put(route('pengelola.penjualan.update', $penjualan), [
                'tanggal_pengangkutan' => $today,
                'total_berat' => '140,5',
                'total_nilai' => '380000',
            ]);
        $resOk->assertSessionHasNoErrors();
        $penjualan->refresh();
        $this->assertEquals(140.5, (float) $penjualan->total_berat);

        // Edit ke 151 Kg (> 150) harus ditolak
        $resTolak = $this->from(route('pengelola.laporan.penjualan'))
            ->put(route('pengelola.penjualan.update', $penjualan), [
                'tanggal_pengangkutan' => $today,
                'total_berat' => '151',
                'total_nilai' => '400000',
            ]);
        $resTolak->assertSessionHasErrors('total_berat');
    }
}
