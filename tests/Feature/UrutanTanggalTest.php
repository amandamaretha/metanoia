<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Penjualan;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UrutanTanggalTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Petugas $bendahara;

    protected Petugas $ketua;

    protected JenisSampah $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Urutan',
            'no_telp' => '6281211110001',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->bendahara = new Petugas([
            'nama' => 'Bendahara Urutan',
            'no_telp' => '6281211110002',
            'password' => 'secret123',
        ]);
        $this->bendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->ketua = new Petugas([
            'nama' => 'Ketua Urutan',
            'no_telp' => '6281211110003',
            'password' => 'secret123',
        ]);
        $this->ketua->forceFill(['jabatan' => 'ketua'])->save();

        $this->jenis = JenisSampah::create([
            'kode' => 'P-99',
            'nama' => 'Botol Uji',
            'kategori' => 'Plastik',
        ]);
    }

    public function test_pengelola_transaksi_dan_csv_urut_tanggal_created_at_id_turun_dengan_pencarian_dan_paginasi(): void
    {
        $n1 = Nasabah::create([
            'nama' => 'Nasabah Pertama',
            'nik' => '3201010101019001',
            'alamat' => 'Jl. Satu',
            'no_telp' => '6281311110001',
            'password' => 'secret123',
        ]);
        $n2 = Nasabah::create([
            'nama' => 'Nasabah Kedua',
            'nik' => '3201010101019002',
            'alamat' => 'Jl. Dua',
            'no_telp' => '6281311110002',
            'password' => 'secret123',
        ]);
        $n3 = Nasabah::create([
            'nama' => 'Nasabah Ketiga',
            'nik' => '3201010101019003',
            'alamat' => 'Jl. Tiga',
            'no_telp' => '6281311110003',
            'password' => 'secret123',
        ]);
        $n4 = Nasabah::create([
            'nama' => 'Nasabah Keempat',
            'nik' => '3201010101019004',
            'alamat' => 'Jl. Empat',
            'no_telp' => '6281311110004',
            'password' => 'secret123',
        ]);

        // Tanggal lebih baru tapi created_at lebih lama -> tetap harus muncul lebih dulu
        $sLamaCreatedBaru = Setoran::create([
            'nasabah_id' => $n1->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 1.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 1000,
            'tanggal' => '2026-11-25',
        ]);
        $sLamaCreatedBaru->forceFill(['created_at' => Carbon::parse('2026-12-03 10:00:00')])->save();

        $sKembar1 = Setoran::create([
            'nasabah_id' => $n2->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 2.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 2000,
            'tanggal' => '2026-11-30',
        ]);
        $sKembar1->forceFill(['created_at' => Carbon::parse('2026-12-01 09:00:00')])->save();

        $sKembar2 = Setoran::create([
            'nasabah_id' => $n3->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 3.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 3000,
            'tanggal' => '2026-11-30',
        ]);
        $sKembar2->forceFill(['created_at' => Carbon::parse('2026-12-01 09:00:00')])->save();

        $sTerbaru = Setoran::create([
            'nasabah_id' => $n4->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 4.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 4000,
            'tanggal' => '2026-12-02',
        ]);
        $sTerbaru->forceFill(['created_at' => Carbon::parse('2026-12-01 08:00:00')])->save();

        // Urutan diharapkan: Nasabah Keempat (02/12), Nasabah Ketiga (30/11 id besar), Nasabah Kedua (30/11 id kecil), Nasabah Pertama (25/11)
        $res = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.transaksi'));
        $res->assertOk();
        $res->assertSeeInOrder([
            'Nasabah Keempat',
            'Nasabah Ketiga',
            'Nasabah Kedua',
            'Nasabah Pertama',
        ]);

        // Dengan pencarian q=Nasabah Ke -> Nasabah Keempat, Nasabah Ketiga, Nasabah Kedua
        $resCari = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.transaksi', ['q' => 'Nasabah Ke']));
        $resCari->assertOk();
        $resCari->assertSeeInOrder([
            'Nasabah Keempat',
            'Nasabah Ketiga',
            'Nasabah Kedua',
        ]);
        $resCari->assertDontSee('Nasabah Pertama');

        // CSV mengikuti urutan yang sama
        $resCsv = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.transaksi.download'));
        $resCsv->assertOk();
        ob_start();
        $resCsv->sendContent();
        $csv = ob_get_clean();

        $pos4 = strpos($csv, 'Nasabah Keempat');
        $pos3 = strpos($csv, 'Nasabah Ketiga');
        $pos2 = strpos($csv, 'Nasabah Kedua');
        $pos1 = strpos($csv, 'Nasabah Pertama');
        $this->assertNotFalse($pos4);
        $this->assertTrue($pos4 < $pos3 && $pos3 < $pos2 && $pos2 < $pos1, "Urutan CSV tidak sesuai: {$csv}");

        // Paginasi: tambah 13 data lebih lama agar Nasabah Pertama terdorong ke page 2 atau pastikan urutan tetap benar di page 2
        for ($i = 1; $i <= 13; $i++) {
            $nExtra = Nasabah::create([
                'nama' => sprintf('Zeta Lama %02d', $i),
                'nik' => sprintf('320101010102%04d', $i),
                'alamat' => 'Jl. Lama',
                'no_telp' => sprintf('628139999%04d', $i),
                'password' => 'secret123',
            ]);
            Setoran::create([
                'nasabah_id' => $nExtra->id,
                'petugas_id' => $this->pengelola->id,
                'jenis_sampah_id' => $this->jenis->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 1.0,
                'harga_per_kg' => 1000,
                'total_nilai' => 1000,
                'tanggal' => sprintf('2026-10-%02d', $i),
            ]);
        }

        $resPage2 = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.transaksi', ['page' => 2]));
        $resPage2->assertOk();
        $resPage2->assertSeeInOrder(['Zeta Lama 02', 'Zeta Lama 01']);
    }

    public function test_dashboard_pengelola_transaksi_terbaru_urut_tanggal_created_at_id_turun(): void
    {
        $nLama = Nasabah::create([
            'nama' => 'Alfa Lama',
            'nik' => '3201010101019101',
            'alamat' => 'Jl. A',
            'no_telp' => '6281311110101',
            'password' => 'secret123',
        ]);
        $nBaru = Nasabah::create([
            'nama' => 'Beta Baru',
            'nik' => '3201010101019102',
            'alamat' => 'Jl. B',
            'no_telp' => '6281311110102',
            'password' => 'secret123',
        ]);

        // Tanggal lebih lama tapi created_at lebih baru
        $s1 = Setoran::create([
            'nasabah_id' => $nLama->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 1.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 1000,
            'tanggal' => '2026-11-20',
        ]);
        $s1->forceFill(['created_at' => Carbon::parse('2026-12-03 12:00:00')])->save();

        // Tanggal lebih baru tapi created_at lebih lama -> harus di atas!
        $s2 = Setoran::create([
            'nasabah_id' => $nBaru->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 2.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 2000,
            'tanggal' => '2026-12-02',
        ]);
        $s2->forceFill(['created_at' => Carbon::parse('2026-12-01 08:00:00')])->save();

        $res = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.dashboard'));
        $res->assertOk();
        $res->assertSeeInOrder(['Beta Baru', 'Alfa Lama']);
    }

    public function test_bendahara_riwayat_csv_dan_dashboard_urut_tanggal_created_at_id_turun(): void
    {
        // Tanggal kembar 2026-11-28, created_at berbeda (id kecil dibuat created_at lebih baru)
        $tKembarCreatedBaru = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-11-28',
            'jenis' => 'pemasukan',
            'nominal' => 10000,
            'keterangan' => 'Urutan Kedua Created Baru',
        ]);
        $tKembarCreatedBaru->forceFill(['created_at' => Carbon::parse('2026-12-02 10:00:00')])->save();

        $tKembarCreatedLama = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-11-28',
            'jenis' => 'pemasukan',
            'nominal' => 20000,
            'keterangan' => 'Urutan Ketiga Created Lama',
        ]);
        $tKembarCreatedLama->forceFill(['created_at' => Carbon::parse('2026-12-01 10:00:00')])->save();

        $tTerbaru = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-12-02',
            'jenis' => 'pengeluaran',
            'nominal' => 30000,
            'keterangan' => 'Urutan Pertama Terbaru',
        ]);
        $tTerbaru->forceFill(['created_at' => Carbon::parse('2026-12-01 08:00:00')])->save();

        // Dashboard Bendahara: tanggal turun -> created_at turun -> id turun
        $dash = $this->actingAs($this->bendahara, 'petugas')->get(route('bendahara.dashboard'));
        $dash->assertOk();
        $dash->assertSeeInOrder([
            'Urutan Pertama Terbaru',
            'Urutan Kedua Created Baru',
            'Urutan Ketiga Created Lama',
        ]);

        // Riwayat Bendahara
        $riwayat = $this->actingAs($this->bendahara, 'petugas')->get(route('bendahara.riwayat'));
        $riwayat->assertOk();
        $riwayat->assertSeeInOrder([
            'Urutan Pertama Terbaru',
            'Urutan Kedua Created Baru',
            'Urutan Ketiga Created Lama',
        ]);

        // CSV Bendahara
        $csvRes = $this->actingAs($this->bendahara, 'petugas')->get(route('bendahara.transaksi.download'));
        $csvRes->assertOk();
        ob_start();
        $csvRes->sendContent();
        $csv = ob_get_clean();

        $p1 = strpos($csv, 'Urutan Pertama Terbaru');
        $p2 = strpos($csv, 'Urutan Kedua Created Baru');
        $p3 = strpos($csv, 'Urutan Ketiga Created Lama');
        $this->assertTrue($p1 < $p2 && $p2 < $p3, "Urutan CSV Bendahara tidak sesuai: {$csv}");
    }

    public function test_ketua_aktivitas_terbaru_urut_tanggal_created_at_id_turun(): void
    {
        $n1 = Nasabah::create([
            'nama' => 'Ketua Nasabah Lama',
            'nik' => '3201010101019201',
            'alamat' => 'Jl. K1',
            'no_telp' => '6281311110201',
            'password' => 'secret123',
        ]);
        $n2 = Nasabah::create([
            'nama' => 'Ketua Nasabah Baru',
            'nik' => '3201010101019202',
            'alamat' => 'Jl. K2',
            'no_telp' => '6281311110202',
            'password' => 'secret123',
        ]);

        $sLama = Setoran::create([
            'nasabah_id' => $n1->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 5.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 5000,
            'tanggal' => '2026-11-15',
        ]);
        $sLama->forceFill(['created_at' => Carbon::parse('2026-12-03 11:00:00')])->save();

        $sBaru = Setoran::create([
            'nasabah_id' => $n2->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 8.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 8000,
            'tanggal' => '2026-12-02',
        ]);
        $sBaru->forceFill(['created_at' => Carbon::parse('2026-12-01 07:00:00')])->save();

        $res = $this->actingAs($this->ketua, 'petugas')->get(route('ketua.dashboard'));
        $res->assertOk();
        $res->assertSeeInOrder(['Ketua Nasabah Baru', 'Ketua Nasabah Lama']);
    }
}
