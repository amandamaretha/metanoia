<?php

namespace Tests\Feature;

use App\Models\Petugas;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use App\Support\Periode;
use App\Support\RekapSetoran;
use Database\Seeders\DataUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BendaharaAlurDanDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $bendahara;

    protected Petugas $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->bendahara = new Petugas([
            'nama' => 'Bendahara Uji',
            'no_telp' => '6281233330001',
            'password' => 'secret123',
        ]);
        $this->bendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Uji',
            'no_telp' => '6281233330002',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();
    }

    public function test_halaman_transaksi_bendahara_merender_form_tanpa_kolom_aksi(): void
    {
        $res = $this->actingAs($this->bendahara, 'petugas')
            ->get(route('bendahara.transaksi'));

        $res->assertOk();
        $res->assertSee('Tambah Transaksi');
        $res->assertSee('Lampiran Bukti');
        $res->assertSee('enctype="multipart/form-data"', false);
        $res->assertSee('action="'.route('bendahara.transaksi.store').'"', false);
        $res->assertSee('value="'.now()->toDateString().'"', false);
        $res->assertSee('Reset');
        $res->assertSee('Dashboard');
        $res->assertSee('Transaksi');
        $res->assertSee('Riwayat');
        $res->assertSee('Laporan');
        $res->assertSee('Pengaturan');
        $res->assertDontSee('<span>Riwayat Transaksi</span>', false);
        $res->assertDontSee('<span>Laporan Keuangan</span>', false);
        $res->assertDontSee('<th class="py-3 px-3 w-36 text-center">Aksi</th>', false);
        $res->assertDontSee('Riwayat Transaksi Keuangan');
    }

    public function test_halaman_riwayat_bendahara_merender_daftar_cari_tanggal_nominal_dan_edit_inline(): void
    {
        $t1 = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-11-27',
            'jenis' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'Penjualan Kardus Bekas',
        ]);
        $t2 = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-12-01',
            'jenis' => 'pengeluaran',
            'nominal' => 75000,
            'keterangan' => 'Beli Karung Operasional',
        ]);

        $res = $this->actingAs($this->bendahara, 'petugas')
            ->get(route('bendahara.riwayat'));

        $res->assertOk();
        $res->assertSee('Riwayat Transaksi');
        $res->assertSee('Cari Transaksi');
        $res->assertSee('Download Data');
        $res->assertSee('id="viewEdit"', false);
        $res->assertSee('Edit Transaksi');
        $res->assertSee('onclick="bukaEdit(this)"', false);
        $res->assertDontSee('/transaksi/'.$t1->id.'/edit', false);

        // Cari berdasarkan tanggal format d/m/Y
        $resTanggal = $this->actingAs($this->bendahara, 'petugas')
            ->get(route('bendahara.riwayat', ['search' => '27/11/2026']));
        $resTanggal->assertOk();
        $resTanggal->assertSee('Penjualan Kardus Bekas');
        $resTanggal->assertDontSee('Beli Karung Operasional');

        // Cari berdasarkan nominal format titik ribuan
        $resNominal = $this->actingAs($this->bendahara, 'petugas')
            ->get(route('bendahara.riwayat', ['search' => '75.000']));
        $resNominal->assertOk();
        $resNominal->assertSee('Beli Karung Operasional');
        $resNominal->assertDontSee('Penjualan Kardus Bekas');

        // Download CSV mengikuti filter
        $resCsv = $this->actingAs($this->bendahara, 'petugas')
            ->get(route('bendahara.transaksi.download', ['search' => '75.000']));
        $resCsv->assertOk();
        ob_start();
        $resCsv->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Beli Karung Operasional', $csv);
        $this->assertStringNotContainsString('Penjualan Kardus Bekas', $csv);
    }

    public function test_edit_inline_via_update_json_menyimpan_data_dan_terurut(): void
    {
        $tLama = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-11-20',
            'jenis' => 'pengeluaran',
            'nominal' => 100000,
            'keterangan' => 'Transaksi Awal Lama',
        ]);
        $tLain = TransaksiKeuangan::create([
            'petugas_id' => $this->bendahara->id,
            'tanggal' => '2026-11-29',
            'jenis' => 'pemasukan',
            'nominal' => 250000,
            'keterangan' => 'Transaksi Pembanding',
        ]);

        // Pengelola ditolak (403)
        $this->actingAs($this->pengelola, 'petugas')
            ->putJson(route('bendahara.transaksi.update', $tLama), [
                'tanggal' => '2026-12-02',
                'jenis' => 'pemasukan',
                'keterangan' => 'Tidak Boleh',
                'nominal' => '225.000',
            ])
            ->assertStatus(403);

        // Bendahara edit inline via PUT JSON, tanggal dimajukan menjadi paling baru
        $res = $this->actingAs($this->bendahara, 'petugas')
            ->putJson(route('bendahara.transaksi.update', $tLama), [
                'tanggal' => '2026-12-02',
                'jenis' => 'pengeluaran',
                'keterangan' => 'Perawatan Timbangan Digital',
                'nominal' => '225.000',
            ]);

        $res->assertOk()->assertJson([
            'success' => true,
            'message' => 'Transaksi berhasil disimpan',
        ]);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $tLama->id,
            'tanggal' => '2026-12-02 00:00:00',
            'jenis' => 'pengeluaran',
            'nominal' => 225000,
            'keterangan' => 'Perawatan Timbangan Digital',
        ]);

        $riwayat = $this->actingAs($this->bendahara, 'petugas')->get(route('bendahara.riwayat'));
        $riwayat->assertOk();
        $riwayat->assertSeeInOrder([
            'Perawatan Timbangan Digital',
            'Transaksi Pembanding',
        ]);
    }

    public function test_donut_dashboard_bendahara_menampilkan_berat_sampah_bulan_ini_dan_kosong_bila_tanpa_setoran(): void
    {
        // Kondisi kosong tanpa setoran bulan ini
        $dashKosong = $this->actingAs($this->bendahara, 'petugas')->get(route('bendahara.dashboard'));
        $dashKosong->assertOk();
        $dashKosong->assertSee('Persentase Berat per Kategori');
        $dashKosong->assertViewHas('donutLabels', []);
        $dashKosong->assertViewHas('donutValues', []);
        $dashKosong->assertViewHas('donutCenterText', '0 Kg');
        $dashKosong->assertSee('0 Kg');

        // Isi DataUjiSeeder -> donut sesuai kategori yang punya setoran di bulan berjalan
        $this->app['env'] = 'local';
        (new DataUjiSeeder)->run();
        $this->app['env'] = 'testing';

        $bulan = Periode::bulanBerjalan();
        $kategoriBulan = RekapSetoran::kategoriDalamRentang($bulan['start_date'], $bulan['end_date']);
        $nonZero = array_filter($kategoriBulan['berat'], fn ($v) => $v > 0);
        $totalBerat = round(array_sum($nonZero), 2);
        $formattedBerat = rtrim(rtrim(number_format($totalBerat, 2, ',', '.'), '0'), ',');
        $expectedCenter = ($formattedBerat === '' ? '0' : $formattedBerat).' Kg';

        $bendahara = Petugas::where('jabatan', 'bendahara')->firstOrFail();
        $dashIsi = $this->actingAs($bendahara, 'petugas')->get(route('bendahara.dashboard'));
        $dashIsi->assertOk();
        $dashIsi->assertViewHas('donutLabels', array_keys($nonZero));
        $dashIsi->assertViewHas('donutValues', array_values($nonZero));
        $dashIsi->assertViewHas('donutCenterText', $expectedCenter);
        $dashIsi->assertSee($expectedCenter);
        foreach (array_keys($nonZero) as $kat) {
            $dashIsi->assertSee($kat);
        }
    }

    public function test_dashboard_riwayat_dan_laporan_bendahara_identik_dari_data_uji(): void
    {
        $this->app['env'] = 'local';
        (new DataUjiSeeder)->run();
        $this->app['env'] = 'testing';

        $bendahara = Petugas::where('jabatan', 'bendahara')->firstOrFail();

        $dash = $this->actingAs($bendahara, 'petugas')->get(route('bendahara.dashboard'));
        $dash->assertOk();
        $dash->assertDontSee('Silvia Putri');
        $dash->assertDontSee('Rp 4.000.000');
        $dash->assertDontSee('Alokasi Operasional');
        $dash->assertSee('Rp 2.285.000');
        $dash->assertSee('Rp 2.830.000');
        $dash->assertSee('Rp 545.000');
        $dash->assertSee('8 Transaksi');

        $riwayat = $this->actingAs($bendahara, 'petugas')->get(route('bendahara.riwayat'));
        $riwayat->assertOk();
        $riwayat->assertViewHas('saldoKas', 2285000);

        $laporan = $this->actingAs($bendahara, 'petugas')->get(route('bendahara.laporan'));
        $laporan->assertOk();
        $laporan->assertViewHas('saldoAwal', 0);
        $laporan->assertViewHas('totalPemasukan', 2830000);
        $laporan->assertViewHas('totalPengeluaran', 545000);
        $laporan->assertViewHas('saldoAkhir', 2285000);
        $laporan->assertSee('Rp 2.830.000');
        $laporan->assertSee('Rp 545.000');
        $laporan->assertSee('Rp 2.285.000');
    }

    public function test_store_update_destroy_dan_validasi_lampiran_bendahara(): void
    {
        $this->actingAs($this->bendahara, 'petugas');

        $file = UploadedFile::fake()->image('bukti.png', 100, 100);
        $this->post(route('bendahara.transaksi.store'), [
            'nominal' => 125000,
            'tanggal' => '2026-12-02',
            'jenis' => 'pemasukan',
            'keterangan' => 'Penjualan Sampah Platik',
            'lampiran' => $file,
        ])->assertRedirect(route('bendahara.transaksi'));

        $t = TransaksiKeuangan::where('keterangan', 'Penjualan Sampah Platik')->firstOrFail();

        $this->put(route('bendahara.transaksi.update', $t), [
            'nominal' => 175000,
            'tanggal' => '2026-12-03',
            'jenis' => 'pemasukan',
            'keterangan' => 'Penjualan Sampah Plastik Revisi',
        ])->assertRedirect(route('bendahara.riwayat'));

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $t->id,
            'nominal' => 175000,
            'keterangan' => 'Penjualan Sampah Plastik Revisi',
        ]);

        $this->delete(route('bendahara.transaksi.destroy', $t))
            ->assertRedirect(route('bendahara.riwayat'));
        $this->assertSoftDeleted('transaksi_keuangan', ['id' => $t->id]);
    }

    public function test_semua_route_get_per_role_dapat_dibuka_tanpa_error_render_setelah_data_uji(): void
    {
        $this->app['env'] = 'local';
        (new DataUjiSeeder)->run();
        $this->app['env'] = 'testing';

        $pengelola = Petugas::where('jabatan', 'pengelola')->firstOrFail();
        $bendahara = Petugas::where('jabatan', 'bendahara')->firstOrFail();
        $ketua = Petugas::where('jabatan', 'ketua')->firstOrFail();

        $nasabah = \App\Models\Nasabah::firstOrFail();
        $jenisSampah = \App\Models\JenisSampah::firstOrFail();
        $transaksi = TransaksiKeuangan::firstOrFail();

        // Pengelola GET routes
        $this->actingAs($pengelola, 'petugas');
        foreach ([
            route('pengelola.dashboard'),
            route('pengelola.transaksi'),
            route('pengelola.nasabah'),
            route('pengelola.nasabah.edit', $nasabah),
            route('pengelola.detail-sampah'),
            route('pengelola.detail-sampah.tambah'),
            route('pengelola.detail-sampah.ubah', $jenisSampah),
            route('pengelola.penimbangan'),
            route('pengelola.laporan'),
            route('pengelola.laporan.penjualan'),
            route('pengelola.pengaturan'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('pengelola.transaksi.download'))->assertOk();
        $this->get(route('pengelola.laporan.download'))->assertOk();

        // Bendahara GET routes
        $this->actingAs($bendahara, 'petugas');
        foreach ([
            route('bendahara.dashboard'),
            route('bendahara.transaksi'),
            route('bendahara.riwayat'),
            route('bendahara.laporan'),
            route('bendahara.laporan-keuangan'),
            route('bendahara.pengaturan'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('bendahara.beranda'))->assertRedirect(route('bendahara.transaksi'));
        $this->get(route('bendahara.transaksi.download'))->assertOk();

        // Ketua GET routes
        $this->actingAs($ketua, 'petugas');
        foreach ([
            route('ketua.dashboard'),
            route('ketua.pengajuan-penarikan'),
            route('ketua.data-petugas'),
            route('ketua.laporan'),
            route('ketua.pengaturan'),
            route('bendahara.laporan-keuangan'),
            route('pengelola.laporan'),
            route('pengelola.laporan.penjualan'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('ketua.beranda'))->assertRedirect(route('ketua.pengajuan-penarikan'));
    }
}
