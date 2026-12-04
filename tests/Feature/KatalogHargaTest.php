<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Services\SetoranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KatalogHargaTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Petugas $bendahara;

    protected Petugas $ketua;

    protected Nasabah $nasabah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Katalog',
            'no_telp' => '6281200001001',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->bendahara = new Petugas([
            'nama' => 'Bendahara Katalog',
            'no_telp' => '6281200001002',
            'password' => 'secret123',
        ]);
        $this->bendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->ketua = new Petugas([
            'nama' => 'Ketua Katalog',
            'no_telp' => '6281200001003',
            'password' => 'secret123',
        ]);
        $this->ketua->forceFill(['jabatan' => 'ketua'])->save();

        $this->nasabah = Nasabah::create([
            'nama' => 'Nasabah Katalog',
            'nik' => '3201010101018001',
            'alamat' => 'Jl. Katalog No. 1',
            'no_telp' => '6281300008001',
            'password' => 'secret123',
            'status' => 'aktif',
            'saldo' => 0,
        ]);
    }

    public function test_harga_mulai_berlaku_hari_ini_terbaca_hari_ini(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $jenis = JenisSampah::create([
            'kode' => 'MJ01',
            'nama' => 'Majalah Bekas',
            'kategori' => 'Kertas',
            'deskripsi' => 'Majalah dan buku bersih',
        ]);

        // Reproduksi persis string tanggal-jam YYYY-MM-DD 00:00:00 di SQLite
        DB::table('harga_sampah')->insert([
            [
                'jenis_sampah_id' => $jenis->id,
                'kondisi' => 'sudah_dipilah',
                'harga_per_kg' => 3000,
                'tanggal_mulai' => $today.' 00:00:00',
                'tanggal_berakhir' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'jenis_sampah_id' => $jenis->id,
                'kondisi' => 'belum_dipilah',
                'harga_per_kg' => 2250,
                'tanggal_mulai' => $today.' 00:00:00',
                'tanggal_berakhir' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'jenis_sampah_id' => $jenis->id,
                'kondisi' => 'campuran',
                'harga_per_kg' => 1500,
                'tanggal_mulai' => $today.' 00:00:00',
                'tanggal_berakhir' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $resHarga = $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
        ]));

        $resHarga->assertOk()->assertJson([
            'success' => true,
            'harga_per_kg' => 3000,
        ]);

        $resPenimbangan = $this->get(route('pengelola.penimbangan'))->assertOk();
        $dataProduk = collect($resPenimbangan->viewData('jenisSampahData'))->firstWhere('kode', 'MJ01');
        $this->assertNotNull($dataProduk);
        $this->assertSame(3000, $dataProduk['harga']['sudah_dipilah']);
        $this->assertSame(2250, $dataProduk['harga']['belum_dipilah']);
        $this->assertSame(1500, $dataProduk['harga']['campuran']);
    }

    public function test_harga_baru_mulai_hari_ini_menggantikan_harga_lama(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();
        $lalu = now('Asia/Jakarta')->subDays(30)->toDateString();

        $jenis = JenisSampah::create([
            'kode' => 'K02',
            'nama' => 'Kardus',
            'kategori' => 'Kertas',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 2000,
            'tanggal_mulai' => $lalu,
            'tanggal_berakhir' => null,
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 3500,
            'tanggal_mulai' => $today,
            'tanggal_berakhir' => null,
        ]);

        $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
        ]))->assertOk()->assertJson([
            'harga_per_kg' => 3500,
        ]);
    }

    public function test_tanggal_berakhir_kemarin_tidak_terbaca_dan_hari_ini_masih_terbaca(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        $start = now('Asia/Jakarta')->subDays(10)->toDateString();

        $jenisKadaluwarsa = JenisSampah::create([
            'kode' => 'K03',
            'nama' => 'Koran Lama',
            'kategori' => 'Kertas',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenisKadaluwarsa->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 2500,
            'tanggal_mulai' => $start,
            'tanggal_berakhir' => $yesterday,
        ]);

        $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenisKadaluwarsa->id,
            'kondisi' => 'sudah_dipilah',
        ]))->assertStatus(422);

        $jenisMasihBerlaku = JenisSampah::create([
            'kode' => 'K04',
            'nama' => 'Duplex',
            'kategori' => 'Kertas',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenisMasihBerlaku->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 2800,
            'tanggal_mulai' => $start,
            'tanggal_berakhir' => $today,
        ]);

        $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenisMasihBerlaku->id,
            'kondisi' => 'sudah_dipilah',
        ]))->assertOk()->assertJson([
            'harga_per_kg' => 2800,
        ]);
    }

    public function test_store_dan_update_form_hanya_kelola_sudah_dipilah_tanpa_menimpa_kondisi_lain(): void
    {
        $this->actingAs($this->pengelola, 'petugas');

        $this->post(route('pengelola.detail-sampah.store'), [
            'nama' => 'Botol Kaca Bening',
            'kode' => 'G01',
            'deskripsi' => 'Botol kaca bening bersih',
            'harga' => 4500,
        ])->assertRedirect(route('pengelola.detail-sampah'));

        $produkBaru = JenisSampah::where('kode', 'G01')->firstOrFail();
        $this->assertSame(1, HargaSampah::where('jenis_sampah_id', $produkBaru->id)->count());
        $this->assertDatabaseHas('harga_sampah', [
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 4500,
        ]);
        $this->assertDatabaseMissing('harga_sampah', [
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'belum_dipilah',
        ]);

        // Produk impor dengan 3 baris kondisi tidak boleh ditimpa baris lainnya saat edit harga form
        $produkTigaHarga = JenisSampah::create([
            'kode' => 'P09',
            'nama' => 'Plastik PP',
            'kategori' => 'Plastik',
            'deskripsi' => 'Plastik PP bersih',
        ]);
        $tglAwal = now('Asia/Jakarta')->subDays(10)->toDateString();
        HargaSampah::create(['jenis_sampah_id' => $produkTigaHarga->id, 'kondisi' => 'sudah_dipilah', 'harga_per_kg' => 3000, 'tanggal_mulai' => $tglAwal]);
        HargaSampah::create(['jenis_sampah_id' => $produkTigaHarga->id, 'kondisi' => 'belum_dipilah', 'harga_per_kg' => 2250, 'tanggal_mulai' => $tglAwal]);
        HargaSampah::create(['jenis_sampah_id' => $produkTigaHarga->id, 'kondisi' => 'campuran', 'harga_per_kg' => 1500, 'tanggal_mulai' => $tglAwal]);

        $this->put(route('pengelola.detail-sampah.update', $produkTigaHarga), [
            'nama' => 'Plastik PP Super',
            'kode' => 'P09',
            'deskripsi' => 'Plastik PP bersih',
            'harga' => 4000,
        ])->assertRedirect(route('pengelola.detail-sampah'));

        $this->assertDatabaseHas('harga_sampah', [
            'jenis_sampah_id' => $produkTigaHarga->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 4000,
            'tanggal_berakhir' => null,
        ]);
        $this->assertSame(2250, HargaSampah::where('jenis_sampah_id', $produkTigaHarga->id)->where('kondisi', 'belum_dipilah')->whereNull('tanggal_berakhir')->value('harga_per_kg'));
        $this->assertSame(1500, HargaSampah::where('jenis_sampah_id', $produkTigaHarga->id)->where('kondisi', 'campuran')->whereNull('tanggal_berakhir')->value('harga_per_kg'));
    }

    public function test_harga_kondisi_hilang_pakai_faktor_config_atau_ditolak_bila_null(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $jenis = JenisSampah::create([
            'kode' => 'P10',
            'nama' => 'Botol PET',
            'kategori' => 'Plastik',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 4100,
            'tanggal_mulai' => $today,
            'tanggal_berakhir' => null,
        ]);

        // Bawaan: faktor belum_dipilah & campuran null -> harus ditolak dengan pesan spesifik
        $this->assertNull(config('metanoia.harga.faktor_kondisi.belum_dipilah'));
        $this->assertNull(config('metanoia.harga.faktor_kondisi.campuran'));

        $resNull = $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'belum_dipilah',
        ]));

        $resNull->assertStatus(422)->assertJson([
            'success' => false,
            'message' => 'Harga kondisi belum dipilah untuk produk ini belum diatur',
        ]);

        // Bila faktor dikonfigurasi, hitung floor kelipatan Rp100
        config(['metanoia.harga.faktor_kondisi.belum_dipilah' => 0.75]);

        $resFaktor = $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'belum_dipilah',
        ]));

        // 4100 * 0.75 = 3075 -> dibulatkan ke bawah kelipatan 100 = 3000
        $resFaktor->assertOk()->assertJson([
            'success' => true,
            'harga_per_kg' => 3000,
        ]);
    }

    public function test_harga_nol_atau_negatif_ditolak_di_server_dan_setoran_tidak_tersimpan(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        $today = now('Asia/Jakarta')->toDateString();

        $jenis = JenisSampah::create([
            'kode' => 'P11',
            'nama' => 'Plastik Nol',
            'kategori' => 'Plastik',
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 0,
            'tanggal_mulai' => $today,
            'tanggal_berakhir' => null,
        ]);

        $this->getJson(route('pengelola.penimbangan.get-harga', [
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
        ]))->assertStatus(422);

        Cache::put('idempotency:setoran:tok-nol', true, now()->addHour());

        $this->postJson(route('pengelola.penimbangan.store'), [
            'nasabah_id' => $this->nasabah->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 2.5,
            'idempotency_token' => 'tok-nol',
        ])->assertStatus(422);

        $this->assertSame(0, Setoran::count());

        $this->expectException(\InvalidArgumentException::class);
        app(SetoranService::class)->processSetoran(
            $this->nasabah->id,
            $this->pengelola->id,
            $jenis->id,
            'sudah_dipilah',
            2.5
        );
    }

    public function test_basis_data_kosong_semua_route_get_per_role_terbuka_tanpa_error(): void
    {
        $this->actingAs($this->pengelola, 'petugas');
        foreach ([
            'pengelola.dashboard',
            'pengelola.transaksi',
            'pengelola.nasabah',
            'pengelola.detail-sampah',
            'pengelola.detail-sampah.tambah',
            'pengelola.penimbangan',
            'pengelola.laporan',
            'pengelola.laporan.penjualan',
            'pengelola.pengaturan',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->actingAs($this->bendahara, 'petugas');
        foreach ([
            'bendahara.dashboard',
            'bendahara.transaksi',
            'bendahara.riwayat',
            'bendahara.laporan',
            'bendahara.pengaturan',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->actingAs($this->ketua, 'petugas');
        foreach ([
            'ketua.dashboard',
            'ketua.data-petugas',
            'ketua.laporan',
            'ketua.pengaturan',
            'ketua.pengajuan-penarikan',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    public function test_artisan_katalog_periksa_melaporkan_masalah_dan_berhasil_saat_bersih(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        $jenisValid = JenisSampah::create([
            'kode' => 'V01',
            'nama' => 'Produk Lengkap',
            'kategori' => 'Plastik',
        ]);
        foreach (['sudah_dipilah' => 3000, 'belum_dipilah' => 2000, 'campuran' => 1000] as $kondisi => $harga) {
            HargaSampah::create([
                'jenis_sampah_id' => $jenisValid->id,
                'kondisi' => $kondisi,
                'harga_per_kg' => $harga,
                'tanggal_mulai' => $today,
            ]);
        }

        $this->artisan('katalog:periksa')->assertExitCode(0);

        $jenisBermasalah = JenisSampah::create([
            'kode' => 'B01',
            'nama' => 'Produk Bermasalah',
            'kategori' => 'Elektronik',
        ]);
        HargaSampah::create([
            'jenis_sampah_id' => $jenisBermasalah->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 0,
            'tanggal_mulai' => now('Asia/Jakarta')->addDays(2)->toDateString(),
        ]);

        $this->artisan('katalog:periksa')->assertExitCode(1);
    }
}
