<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Services\SetoranService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLaporanKonsistensiTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Petugas $ketua;

    protected Nasabah $nasabah;

    protected JenisSampah $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Uji',
            'no_telp' => '6281200001111',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->ketua = new Petugas([
            'nama' => 'Ketua Uji',
            'no_telp' => '6281200001112',
            'password' => 'secret123',
        ]);
        $this->ketua->forceFill(['jabatan' => 'ketua'])->save();

        $this->nasabah = Nasabah::create([
            'nama' => 'Nasabah Uji',
            'nik' => '3201010101011111',
            'alamat' => 'Jl. Konsistensi No. 1',
            'no_telp' => '6281300001111',
            'password' => 'secret123',
        ]);
        $this->nasabah->forceFill(['saldo' => 0, 'status' => 'aktif'])->save();

        $this->jenis = JenisSampah::create([
            'kode' => 'P-01',
            'nama' => 'Plastik Uji',
            'kategori' => 'Plastik',
        ]);
        \App\Models\HargaSampah::create([
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 1000,
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
        ]);
    }

    public function test_dashboard_dan_laporan_pengelola_dan_ketua_identik_untuk_setoran_senin_minggu_dan_hari_ini(): void
    {
        // Setoran pekan lalu (tidak boleh masuk angka pekan ini)
        $seninLalu = Carbon::now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY)->subWeek();
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 100.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 100000,
            'bagian_nasabah' => 90000,
            'bagian_bsse' => 10000,
            'tanggal' => $seninLalu->toDateString(),
        ]);

        // Setoran jatuh tepat hari Senin pekan ini sebagai string DATE tanpa jam (rawan hilang di SQLite bila dibandingkan Carbon berjam)
        $seninIni = Carbon::now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 20.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 20000,
            'bagian_nasabah' => 18000,
            'bagian_bsse' => 2000,
            'tanggal' => $seninIni->toDateString(),
        ]);

        // Setoran jatuh tepat hari Minggu pekan ini pukul 23:59:59
        $mingguIni = Carbon::now('Asia/Jakarta')->endOfWeek(Carbon::SUNDAY)->setTime(23, 59, 59);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 30.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 30000,
            'bagian_nasabah' => 27000,
            'bagian_bsse' => 3000,
            'tanggal' => $mingguIni,
        ]);

        // Setoran terkonfirmasi hari ini lewat SetoranService
        app(SetoranService::class)->processSetoran(
            $this->nasabah->id,
            $this->pengelola->id,
            $this->jenis->id,
            'sudah_dipilah',
            30.0
        );

        // Total pekan ini harus identik: 3 transaksi, 80.0 kg, Rp 80.000 (100%)
        $dashPengelola = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.dashboard'));
        $dashPengelola->assertOk();
        $dashPengelola->assertViewHas('totalSetoranPekanIni', 3);
        $dashPengelola->assertViewHas('totalBeratSampah', 80.0);
        $dashPengelola->assertViewHas('totalNilaiSetoran', 80000);

        $lapPengelola = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $lapPengelola->assertOk();
        $lapPengelola->assertViewHas('ringkasan', function ($r) {
            return $r['jumlah_transaksi'] === 3
                && (float) $r['total_berat'] === 80.0
                && (int) $r['nilai_setoran'] === 80000;
        });

        $dashKetua = $this->actingAs($this->ketua, 'petugas')->get(route('ketua.dashboard'));
        $dashKetua->assertOk();
        $dashKetua->assertViewHas('totalSetoranPekanIni', 3);
        $dashKetua->assertViewHas('totalBeratSampah', 80.0);
        $dashKetua->assertViewHas('totalNilaiSetoran', 80000);

        $lapKetua = $this->actingAs($this->ketua, 'petugas')->get(route('ketua.laporan'));
        $lapKetua->assertOk();
        $lapKetua->assertViewHas('jumlahTransaksi', 3);
        $lapKetua->assertViewHas('totalBerat', 80.0);
        $lapKetua->assertViewHas('nilaiSetoran', 80000);
    }

    public function test_dashboard_pengelola_transaksi_terbaru_created_at_desc_dan_nama_bulan_dinamis(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $s = Setoran::create([
                'nasabah_id' => $this->nasabah->id,
                'petugas_id' => $this->pengelola->id,
                'jenis_sampah_id' => $this->jenis->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => $i,
                'harga_per_kg' => 1000,
                'total_nilai' => $i * 1000,
                'tanggal' => now()->toDateString(),
            ]);
            $s->forceFill(['created_at' => now()->subMinutes(10 - $i)])->save();
        }

        $namaBulanId = Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('F');

        $res = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.dashboard'));
        $res->assertOk();
        $res->assertSee("Ringkasan Sampah Masuk Bulan {$namaBulanId}");
        $res->assertViewHas('transaksiTerbaru', function ($rows) {
            return $rows->count() === 5
                && (float) $rows->first()->berat === 6.0
                && (float) $rows->last()->berat === 2.0;
        });
    }

    public function test_poin_2_persentase_perbandingan_4_kasus_di_laporan_setoran(): void
    {
        $pekanIni = \App\Support\Periode::pekan(0)['start_date'];
        $pekanLalu = \App\Support\Periode::pekan(-1)['start_date'];

        // Kasus 1: Pembanding 0 -> "–" netral tanpa panah hijau
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 10000,
            'bagian_nasabah' => 9000,
            'bagian_bsse' => 1000,
            'tanggal' => $pekanIni,
        ]);

        $res0 = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $res0->assertOk();
        $res0->assertViewHas('perbandingan', fn ($p) => $p['jumlah_transaksi']['status'] === 'tanpa_pembanding' && $p['jumlah_transaksi']['teks'] === '–');
        $res0->assertSee('text-gray-500 font-bold">–</span>', false);

        // Kasus 2: Pembanding = sekarang (1 trx, 10 kg, 10.000, 9.000) -> 0% netral
        $sLalu = Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 10000,
            'bagian_nasabah' => 9000,
            'bagian_bsse' => 1000,
            'tanggal' => $pekanLalu,
        ]);

        $resTetap = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $resTetap->assertOk();
        $resTetap->assertViewHas('perbandingan', fn ($p) => $p['jumlah_transaksi']['status'] === 'tetap' && $p['jumlah_transaksi']['teks'] === '0%');
        $resTetap->assertSee('text-gray-500 font-bold">0%</span>', false);

        // Kasus 3: Naik -> pekan ini tambah 1 setoran (2 vs 1 = +100% transaksi, berat 30 vs 10 = +200%)
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 20.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 20000,
            'bagian_nasabah' => 18000,
            'bagian_bsse' => 2000,
            'tanggal' => $pekanIni,
        ]);

        $resNaik = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $resNaik->assertOk();
        $resNaik->assertViewHas('perbandingan', fn ($p) => $p['jumlah_transaksi']['status'] === 'naik' && $p['jumlah_transaksi']['persen'] === 100);
        $resNaik->assertSee('<span class="text-green-600 font-bold"><i class="fa-solid fa-chevron-up"></i> 100%</span>', false);

        // Kasus 4: Turun -> pekan lalu jauh lebih besar dari pekan ini
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 90.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 90000,
            'bagian_nasabah' => 81000,
            'bagian_bsse' => 9000,
            'tanggal' => $pekanLalu,
        ]);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 20.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 20000,
            'bagian_nasabah' => 18000,
            'bagian_bsse' => 2000,
            'tanggal' => $pekanLalu,
        ]);
        Setoran::create([
            'nasabah_id' => $this->nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $this->jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.0,
            'harga_per_kg' => 1000,
            'total_nilai' => 10000,
            'bagian_nasabah' => 9000,
            'bagian_bsse' => 1000,
            'tanggal' => $pekanLalu,
        ]);

        // Sekarang: 2 trx, 30 kg, 30.000; Lalu: 4 trx, 130 kg, 130.000 -> transaksi turun 50%
        $resTurun = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $resTurun->assertOk();
        $resTurun->assertViewHas('perbandingan', fn ($p) => $p['jumlah_transaksi']['status'] === 'turun' && $p['jumlah_transaksi']['persen'] === -50);
        $resTurun->assertSee('<span class="text-red-600 font-bold"><i class="fa-solid fa-chevron-down"></i> 50%</span>', false);
    }

    public function test_poin_3_pembulatan_per_item_3_kali_9120_menghasilkan_nasabah_24600_dan_bsse_2760(): void
    {
        $jenis3800 = JenisSampah::create([
            'kode' => 'P-9120',
            'nama' => 'Cup Bening 3800',
            'kategori' => 'Plastik',
        ]);
        \App\Models\HargaSampah::create([
            'jenis_sampah_id' => $jenis3800->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 3800,
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
        ]);

        $service = app(SetoranService::class);
        $saldoAwal = $this->nasabah->saldo;

        for ($i = 0; $i < 3; $i++) {
            $res = $service->processSetoran(
                $this->nasabah->id,
                $this->pengelola->id,
                $jenis3800->id,
                'sudah_dipilah',
                2.4 // 2.4 * 3800 = 9120 -> nasabah 8200, bsse 920
            );
            $this->assertSame(9120, $res['setoran']->total_nilai);
            $this->assertSame(8200, $res['setoran']->bagian_nasabah);
            $this->assertSame(920, $res['setoran']->bagian_bsse);
            $this->assertSame(
                $res['setoran']->total_nilai,
                $res['setoran']->bagian_nasabah + $res['setoran']->bagian_bsse
            );
        }

        $this->assertSame($saldoAwal + 24600, $this->nasabah->fresh()->saldo);

        $lapPengelola = $this->actingAs($this->pengelola, 'petugas')->get(route('pengelola.laporan'));
        $lapPengelola->assertOk();
        $lapPengelola->assertViewHas('ringkasan', function ($r) {
            return $r['nilai_setoran'] === 27360 && $r['bagian_nasabah'] === 24600;
        });
        $lapPengelola->assertViewHas('rincianJenis', function ($rows) {
            $row = $rows->firstWhere('kode', 'P-9120');

            return $row
                && (int) $row->nilai_setoran === 27360
                && (int) $row->bagian_nasabah === 24600
                && (int) $row->bagian_bsse === 2760
                && ((int) $row->bagian_nasabah + (int) $row->bagian_bsse) === (int) $row->nilai_setoran;
        });

        $lapKetua = $this->actingAs($this->ketua, 'petugas')->get(route('ketua.laporan'));
        $lapKetua->assertOk();
        $lapKetua->assertViewHas('nilaiSetoran', 27360);
        $lapKetua->assertViewHas('bagianNasabah', 24600);
        $lapKetua->assertViewHas('laporanSetoranJson', function ($rows) {
            return $rows[0]['nasabah'] === '24.600' && $rows[0]['bsse'] === '2.760';
        });
    }
}
