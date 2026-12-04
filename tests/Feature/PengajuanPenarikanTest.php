<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\MutasiSaldo;
use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Penjualan;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Models\TransaksiKeuangan;
use App\Services\PenarikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PengajuanPenarikanTest extends TestCase
{
    use RefreshDatabase;

    protected Nasabah $nasabahAktif;

    protected Nasabah $nasabahTidakAktif;

    protected Petugas $petugasKetua;

    protected Petugas $petugasPengelola;

    protected Petugas $petugasBendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nasabahAktif = Nasabah::create([
            'nama' => 'Budi Nasabah',
            'nik' => '3201010101010001',
            'alamat' => 'Jl. Kebon Jeruk No. 1',
            'no_telp' => '6281234567890',
            'password' => 'secret123',
        ]);
        $this->nasabahAktif->forceFill(['saldo' => 100000, 'status' => 'aktif', 'created_at' => now()->subMonths(7)])->save();

        $this->nasabahTidakAktif = Nasabah::create([
            'nama' => 'Siti Nonaktif',
            'nik' => '3201010101010002',
            'alamat' => 'Jl. Kebon Jeruk No. 2',
            'no_telp' => '6281234567891',
            'password' => 'secret123',
        ]);
        $this->nasabahTidakAktif->forceFill(['saldo' => 50000, 'status' => 'tidak_aktif', 'created_at' => now()->subMonths(7)])->save();

        $this->petugasKetua = new Petugas([
            'nama' => 'Pak Ketua',
            'no_telp' => '6281111111111',
            'password' => 'secret123',
        ]);
        $this->petugasKetua->forceFill(['jabatan' => 'ketua'])->save();

        $this->petugasPengelola = new Petugas([
            'nama' => 'Petugas Pengelola',
            'no_telp' => '6282222222222',
            'password' => 'secret123',
        ]);
        $this->petugasPengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->petugasBendahara = new Petugas([
            'nama' => 'Bu Bendahara',
            'no_telp' => '6283333333333',
            'password' => 'secret123',
        ]);
        $this->petugasBendahara->forceFill(['jabatan' => 'bendahara'])->save();
    }

    /**
     * 1. Nasabah berhasil mengajukan penarikan jika saldo cukup, akun aktif, dan tidak ada pengajuan pending.
     */
    public function test_nasabah_berhasil_mengajukan_penarikan(): void
    {
        $penarikan = app(PenarikanService::class)->ajukan($this->nasabahAktif, 50000);

        $this->assertDatabaseHas('penarikan', [
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 50000,
            'status' => 'menunggu',
        ]);
    }

    /**
     * 2. Pengajuan ditolak jika nominal melebihi saldo nasabah.
     */
    public function test_pengajuan_ditolak_jika_nominal_melebihi_saldo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Saldo tabungan Anda tidak mencukupi untuk melakukan penarikan nominal ini.');

        app(PenarikanService::class)->ajukan($this->nasabahAktif, 150000);
    }

    /**
     * 3. Pengajuan ditolak jika akun nasabah tidak aktif.
     */
    public function test_pengajuan_ditolak_jika_akun_nasabah_tidak_aktif(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Akun nasabah tidak aktif. Pengajuan penarikan tidak dapat diproses.');

        app(PenarikanService::class)->ajukan($this->nasabahTidakAktif, 20000);
    }

    /**
     * 4. Pengajuan ditolak jika nasabah sudah memiliki pengajuan berstatus 'menunggu'.
     */
    public function test_pengajuan_ditolak_jika_sudah_ada_pengajuan_menunggu(): void
    {
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Anda masih memiliki pengajuan penarikan yang menunggu persetujuan.');

        app(PenarikanService::class)->ajukan($this->nasabahAktif, 20000);
    }

    /**
     * 5. Nominal 0 atau negatif ditolak oleh validasi.
     */
    public function test_pengajuan_nominal_nol_atau_negatif_ditolak(): void
    {
        try {
            app(PenarikanService::class)->ajukan($this->nasabahAktif, 0);
            $this->fail('Expected InvalidArgumentException for 0');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Nominal penarikan harus berupa bilangan bulat lebih dari 0.', $e->getMessage());
        }

        try {
            app(PenarikanService::class)->ajukan($this->nasabahAktif, -5000);
            $this->fail('Expected InvalidArgumentException for negative');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Nominal penarikan harus berupa bilangan bulat lebih dari 0.', $e->getMessage());
        }
    }

    /**
     * 6. Ketua menyetujui pengajuan: status disetujui, tanggal_diserahkan NULL, saldo/mutasi/kas TIDAK berubah.
     */
    public function test_ketua_berhasil_menyetujui_pengajuan(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'penyerahan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Persetujuan disetujui untuk penarikan tabungan.',
            ]);

        $response->assertSessionHas('success', 'Pengajuan Berhasil Disetujui!');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('disetujui', $penarikanFresh->status);
        $this->assertSame($this->petugasKetua->id, $penarikanFresh->diputuskan_oleh);
        $this->assertNotNull($penarikanFresh->tanggal_keputusan);
        $this->assertNull($penarikanFresh->tanggal_diserahkan);
        $this->assertSame('Persetujuan disetujui untuk penarikan tabungan.', $penarikanFresh->catatan);

        // Saldo nasabah TIDAK berkurang saat disetujui (tetap 100.000)
        $nasabahFresh = $this->nasabahAktif->fresh();
        $this->assertSame(100000, $nasabahFresh->saldo);

        // Mutasi saldo belum dibuat
        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);

        // Transaksi keuangan belum dibuat
        $this->assertDatabaseMissing('transaksi_keuangan', [
            'petugas_id' => $this->petugasKetua->id,
        ]);
    }

    /**
     * 7. Jika saldo tidak cukup saat disetujui -> ditolak dengan pesan dan status tetap 'menunggu'.
     */
    public function test_saldo_tidak_cukup_saat_disetujui_status_tetap_menunggu(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 80000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Simulasi saldo nasabah berkurang sebelum disetujui
        $this->nasabahAktif->forceFill(['saldo' => 30000])->save();

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Ingin disetujui tapi saldo berkurang',
            ]);

        $response->assertSessionHas('error');

        // Status TETAP 'menunggu'
        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('menunggu', $penarikanFresh->status);
        $this->assertNull($penarikanFresh->diputuskan_oleh);

        // Saldo tidak berubah
        $this->assertSame(30000, $this->nasabahAktif->fresh()->saldo);

        // Mutasi saldo tidak boleh dibuat
        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);
    }

    /**
     * 8. Ketua menolak pengajuan: status ditolak, saldo nasabah tidak berubah, tidak ada mutasi saldo.
     */
    public function test_ketua_menolak_pengajuan_tidak_mengubah_saldo(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 50000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.tolak', $penarikan), [
                'catatan' => 'Mohon maaf saldo kas fisik loket belum siap.',
            ]);

        $response->assertSessionHas('warning', 'Mohon Maaf Pengajuan ditolak!');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('ditolak', $penarikanFresh->status);
        $this->assertSame($this->petugasKetua->id, $penarikanFresh->diputuskan_oleh);
        $this->assertSame('Mohon maaf saldo kas fisik loket belum siap.', $penarikanFresh->catatan);

        // Saldo tidak berubah
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);

        // Tidak ada mutasi saldo
        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);
    }

    /**
     * 9. Keputusan ganda ditolak (pengajuan yang bukan 'menunggu' tidak bisa diputuskan lagi).
     */
    public function test_keputusan_ganda_pada_pengajuan_ditolak(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        $service = app(PenarikanService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Keputusan sudah pernah diambil');

        $service->setujui($penarikan, $this->petugasKetua->id);
    }

    /**
     * 10. Jabatan selain ketua (pengelola / bendahara) mendapat 403 saat mengakses pengajuan penarikan ketua.
     */
    public function test_jabatan_selain_ketua_mendapat_403(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 25000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Pengelola mencoba mengakses halaman daftar
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('ketua.pengajuan-penarikan'))
            ->assertStatus(403);

        // Pengelola mencoba menyetujui (selain ketua & bendahara ditolak)
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan))
            ->assertStatus(403);

        // Pengelola mencoba menolak
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.tolak', $penarikan))
            ->assertStatus(403);
    }

    /**
     * 10b. Bendahara TIDAK BISA menyetujui atau menolak pengajuan penarikan (403 Forbidden).
     */
    public function test_bendahara_tidak_bisa_setujui_dan_tolak_pengajuan_403(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Bendahara mencoba menyetujui -> 403
        $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Disetujui oleh Bendahara.',
            ])
            ->assertStatus(403);

        // Bendahara mencoba menolak -> 403
        $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.tolak', $penarikan), [
                'catatan' => 'Ditolak oleh Bendahara.',
            ])
            ->assertStatus(403);

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('menunggu', $penarikanFresh->status);
        $this->assertNull($penarikanFresh->diputuskan_oleh);
    }

    /**
     * 10c. Ketua TIDAK BISA menyerahkan uang penarikan (403 Forbidden).
     */
    public function test_ketua_tidak_bisa_serahkan_penarikan_403(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan))
            ->assertStatus(403);

        $this->assertNull($penarikan->fresh()->tanggal_diserahkan);
    }

    /**
     * 10d. Bendahara menyerahkan penarikan: tanggal_diserahkan & diserahkan_oleh terisi, saldo berkurang, mutasi & kas benar.
     */
    public function test_bendahara_serahkan_penarikan_saldo_mutasi_dan_kas_benar(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'penyerahan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        $response = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));

        $response->assertSessionHas('success');

        $penarikanFresh = $penarikan->fresh();
        $this->assertNotNull($penarikanFresh->tanggal_diserahkan);
        $this->assertSame($this->petugasBendahara->id, $penarikanFresh->diserahkan_oleh);

        // Saldo nasabah berkurang saat uang diserahkan: 100.000 - 40.000 = 60.000
        $this->assertSame(60000, $this->nasabahAktif->fresh()->saldo);

        // Mutasi saldo penarikan tercatat
        $mutasi = MutasiSaldo::where('referensi_tipe', Penarikan::class)
            ->where('referensi_id', $penarikan->id)
            ->first();

        $this->assertNotNull($mutasi);
        $this->assertSame('penarikan', $mutasi->jenis);
        $this->assertSame(40000, $mutasi->jumlah);
        $this->assertSame(60000, $mutasi->saldo_sesudah);

        // Transaksi keuangan tercatat sebagai pengeluaran oleh Bendahara
        $this->assertDatabaseHas('transaksi_keuangan', [
            'petugas_id' => $this->petugasBendahara->id,
            'jenis' => 'pengeluaran',
            'nominal' => 40000,
            'keterangan' => 'Penarikan saldo nasabah ' . $this->nasabahAktif->nama . ' (ID Penarikan: ' . $penarikan->id . ')',
        ]);
    }

    /**
     * 10e. Penyerahan uang penarikan kedua kali ditolak.
     */
    public function test_serahkan_kedua_kali_ditolak(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
            'tanggal_diserahkan' => now(),
            'diserahkan_oleh' => $this->petugasBendahara->id,
        ]);

        $response = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));

        $response->assertSessionHas('error');
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 10f. Penyerahan penarikan saat saldo nasabah tidak mencukupi ditolak.
     */
    public function test_serahkan_saat_saldo_kurang_ditolak(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 80000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        // Saldo nasabah turun menjadi 30.000 sebelum diserahkan
        $this->nasabahAktif->forceFill(['saldo' => 30000])->save();

        $response = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));

        $response->assertSessionHas('error');

        $this->assertNull($penarikan->fresh()->tanggal_diserahkan);
        $this->assertSame(30000, $this->nasabahAktif->fresh()->saldo);
        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);
    }

    /**
     * 10g. Nasabah diblokir mengajukan penarikan jika masih ada penarikan disetujui yang belum diserahkan.
     */
    public function test_ajukan_diblokir_saat_ada_disetujui_belum_diserahkan(): void
    {
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
            'tanggal_diserahkan' => null,
        ]);

        try {
            app(PenarikanService::class)->ajukan($this->nasabahAktif, 20000);
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Anda masih memiliki pengajuan penarikan yang telah disetujui namun belum diserahkan.', $e->getMessage());
        }

        $this->assertDatabaseCount('penarikan', 1);
    }

    /**
     * 10h. Transaksi keuangan hasil penyerahan penarikan tidak bisa diedit atau dihapus (read-only).
     */
    public function test_transaksi_keuangan_hasil_penarikan_tidak_bisa_diedit_atau_dihapus(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'penyerahan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));

        $transaksi = TransaksiKeuangan::where('keterangan', 'like', "Penarikan saldo nasabah {$this->nasabahAktif->nama}%")->first();
        $this->assertNotNull($transaksi);

        // Coba edit / update -> 403 Forbidden
        $this->actingAs($this->petugasBendahara, 'petugas')
            ->put(route('bendahara.transaksi.update', $transaksi), [
                'nominal' => 50000,
                'tanggal' => now()->toDateString(),
                'jenis' => 'pengeluaran',
                'keterangan' => 'Ubah manual',
            ])
            ->assertStatus(403);

        // Coba hapus / destroy -> 403 Forbidden
        $this->actingAs($this->petugasBendahara, 'petugas')
            ->delete(route('bendahara.transaksi.destroy', $transaksi))
            ->assertStatus(403);

        // Pastikan transaksi tidak terhapus
        $this->assertDatabaseHas('transaksi_keuangan', [
            'id' => $transaksi->id,
            'deleted_at' => null,
        ]);
    }

    /**
     * 11. Masked NIK ditampilkan pada halaman detail dan daftar ketua.
     */
    public function test_masked_nik_tampil_pada_halaman_ketua(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 20000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('ketua.pengajuan-penarikan'));

        $response->assertStatus(200);
        $response->assertSee($this->nasabahAktif->masked_nik);
        $response->assertDontSee('3201010101010001'); // NIK utuh tidak boleh bocor
    }

    /**
     * 12. Halaman daftar pengajuan ketua merender data nyata nasabah dan tidak mengandung data tiruan.
     */
    public function test_halaman_daftar_pengajuan_ketua_merender_data_nyata(): void
    {
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 25000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('ketua.pengajuan-penarikan'));

        $response->assertStatus(200);
        $response->assertSee($this->nasabahAktif->nama);
        $response->assertSee($this->nasabahAktif->masked_nik);
        $response->assertDontSee('Budi Sudarsono');
        $response->assertDontSee('32170178246580004');
    }

    /**
     * 13. Sidebar badge pengajuan penarikan pada view ketua terhubung via View Composer ($jumlahPengajuanMenunggu).
     */
    public function test_sidebar_badge_pengajuan_penarikan_pada_view_ketua(): void
    {
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 10000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 15000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 20000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);
        Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 50000,
            'status' => 'disetujui',
            'tanggal_pengajuan' => now(),
        ]);

        $routes = [
            'ketua.dashboard',
            'ketua.laporan',
            'ketua.pengaturan',
            'ketua.data-petugas',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->petugasKetua, 'petugas')
                ->get(route($route));

            $response->assertStatus(200);
            $response->assertViewHas('jumlahPengajuanMenunggu', 3);
        }
    }

    /**
     * 14. Ketua menyetujui pengajuan via JSON response (Accept: application/json) mengembalikan success true dan tidak mengubah saldo.
     */
    public function test_ketua_setujui_via_json_mengembalikan_json_sukses_dan_tidak_mengubah_saldo(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'penyerahan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->postJson(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Disetujui melalui modal detail',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pengajuan Berhasil Disetujui!',
            ]);

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('disetujui', $penarikanFresh->status);
        $this->assertSame('Disetujui melalui modal detail', $penarikanFresh->catatan);
        $this->assertSame($this->petugasKetua->id, $penarikanFresh->diputuskan_oleh);

        // Saldo nasabah TIDAK berkurang saat disetujui
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 15. Ketua menolak pengajuan via JSON response menyimpan catatan.
     */
    public function test_ketua_tolak_via_json_berhasil_menyimpan_catatan(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 35000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->postJson(route('ketua.pengajuan-penarikan.tolak', $penarikan), [
                'catatan' => 'Uang tunai di kas sedang tidak mencukupi hari ini.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Mohon Maaf Pengajuan ditolak!',
            ]);

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('ditolak', $penarikanFresh->status);
        $this->assertSame('Uang tunai di kas sedang tidak mencukupi hari ini.', $penarikanFresh->catatan);
        $this->assertSame($this->petugasKetua->id, $penarikanFresh->diputuskan_oleh);
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 16. Ketua menolak pengajuan tanpa catatan wajib gagal validasi 422 (JSON) atau error validasi session.
     */
    public function test_ketua_tolak_tanpa_catatan_gagal_validasi(): void
    {
        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 20000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Cek JSON (digunakan di fetch frontend)
        $responseJson = $this->actingAs($this->petugasKetua, 'petugas')
            ->postJson(route('ketua.pengajuan-penarikan.tolak', $penarikan), [
                'catatan' => '',
            ]);

        $responseJson->assertStatus(422)
            ->assertJsonValidationErrors(['catatan']);

        // Pastikan status penarikan belum berubah
        $this->assertSame('menunggu', $penarikan->fresh()->status);
    }

    /**
     * 17. Ketua dapat mengakses dashboard dengan data nyata (T3).
     */
    public function test_ketua_dapat_mengakses_dashboard_dengan_data_nyata(): void
    {
        $jenis = JenisSampah::create([
            'kode' => 'P01',
            'nama' => 'Botol Plastik',
            'kategori' => 'Plastik',
        ]);

        Setoran::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'petugas_id' => $this->petugasPengelola->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 12.5,
            'harga_per_kg' => 3000,
            'total_nilai' => 37500,
            'tanggal' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('ketua.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHasAll([
            'totalNasabah',
            'totalSetoranPekanIni',
            'totalBeratSampah',
            'totalNilaiSetoran',
            'kategoriData',
            'ringkasanBulanan',
            'aktivitasRingkas',
            'semuaAktivitas',
            'nasabahJson',
            'setoranJson',
        ]);
        $response->assertSee('Botol Plastik');
    }

    /**
     * 18. Pengelola dan Bendahara dilarang mengakses dashboard Ketua (403).
     */
    public function test_pengelola_dan_bendahara_dilarang_mengakses_dashboard_ketua(): void
    {
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('ketua.dashboard'))
            ->assertStatus(403);

        $this->actingAs($this->petugasBendahara, 'petugas')
            ->get(route('ketua.dashboard'))
            ->assertStatus(403);
    }

    /**
     * 19. Ketua dapat mengakses laporan dengan data nyata dan kolom pembagian bernilai '-' (T3).
     */
    public function test_ketua_dapat_mengakses_laporan_dengan_data_nyata_dan_kolom_pembagian_strip(): void
    {
        $jenis = JenisSampah::create([
            'kode' => 'K01',
            'nama' => 'Kardus Tebal',
            'kategori' => 'Kertas',
        ]);

        Setoran::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'petugas_id' => $this->petugasPengelola->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 20.0,
            'harga_per_kg' => 2500,
            'total_nilai' => 50000,
            'tanggal' => now(),
        ]);

        Penjualan::create([
            'nomor' => 'PENJ-001',
            'tanggal_pengangkutan' => now()->toDateString(),
            'total_berat' => 15.0,
            'total_nilai' => 45000,
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('ketua.laporan'));

        $response->assertStatus(200);
        $response->assertViewHasAll([
            'jumlahTransaksi',
            'totalBerat',
            'nilaiSetoran',
            'laporanSetoranJson',
            'laporanPenjualanJson',
            'batasMinimumKg',
            'stokSaatIni',
            'progresPersen',
            'kurangKg',
            'rincianStok',
        ]);

        $laporanSetoran = $response->viewData('laporanSetoranJson');
        $this->assertNotEmpty($laporanSetoran);
        foreach ($laporanSetoran as $item) {
            $this->assertNotSame('-', $item['nasabah']);
            $this->assertNotSame('-', $item['bsse']);
        }
    }

    /**
     * 20. Pengelola dilarang mengakses laporan Ketua (403).
     */
    public function test_pengelola_dilarang_mengakses_laporan_ketua(): void
    {
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('ketua.laporan'))
            ->assertStatus(403);
    }

    /**
     * 21. T13: Mode 'penyerahan' (default): persetujuan tidak memotong saldo; saldo dipotong saat penyerahan.
     */
    public function test_mode_penyerahan_default_potong_saldo_saat_uang_diserahkan(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'penyerahan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Ketua menyetujui
        $responseSetujui = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Disetujui Ketua mode penyerahan',
            ]);
        $responseSetujui->assertSessionHas('success');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('disetujui', $penarikanFresh->status);
        $this->assertNull($penarikanFresh->tanggal_diserahkan);
        $this->assertNull($penarikanFresh->diserahkan_oleh);
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);
        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);

        // Bendahara menyerahkan
        $responseSerahkan = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));
        $responseSerahkan->assertSessionHas('success');

        $penarikanSelesai = $penarikan->fresh();
        $this->assertNotNull($penarikanSelesai->tanggal_diserahkan);
        $this->assertSame($this->petugasBendahara->id, $penarikanSelesai->diserahkan_oleh);
        $this->assertSame(60000, $this->nasabahAktif->fresh()->saldo);
        $this->assertDatabaseHas('mutasi_saldo', [
            'nasabah_id' => $this->nasabahAktif->id,
            'jenis' => 'penarikan',
            'jumlah' => 40000,
            'saldo_sesudah' => 60000,
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);
        $this->assertDatabaseHas('transaksi_keuangan', [
            'petugas_id' => $this->petugasBendahara->id,
            'jenis' => 'pengeluaran',
            'nominal' => 40000,
        ]);
    }

    /**
     * 22. T13: Mode 'persetujuan': persetujuan ketua langsung memotong saldo, mencatat mutasi, kas, dan mengisi tanggal_diserahkan.
     */
    public function test_mode_persetujuan_potong_saldo_langsung_saat_disetujui_ketua(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Ketua menyetujui
        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan), [
                'catatan' => 'Disetujui Ketua mode persetujuan',
            ]);
        $response->assertSessionHas('success');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('disetujui', $penarikanFresh->status);
        $this->assertNotNull($penarikanFresh->tanggal_diserahkan);
        $this->assertSame($this->petugasKetua->id, $penarikanFresh->diserahkan_oleh);

        // Saldo langsung berkurang
        $this->assertSame(60000, $this->nasabahAktif->fresh()->saldo);

        // Mutasi saldo penarikan langsung tercatat
        $this->assertDatabaseHas('mutasi_saldo', [
            'nasabah_id' => $this->nasabahAktif->id,
            'jenis' => 'penarikan',
            'jumlah' => 40000,
            'saldo_sesudah' => 60000,
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);

        // Transaksi keuangan pengeluaran langsung tercatat
        $this->assertDatabaseHas('transaksi_keuangan', [
            'petugas_id' => $this->petugasKetua->id,
            'jenis' => 'pengeluaran',
            'nominal' => 40000,
        ]);

        // Penyerahan ulang oleh Bendahara harus ditolak karena sudah diserahkan saat persetujuan
        $responseBendahara = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));
        $responseBendahara->assertSessionHas('error');
        $this->assertSame(60000, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 23. T13: Mode 'persetujuan': pengajuan penarikan berikutnya TIDAK terblokir oleh pengajuan yang sudah selesai.
     */
    public function test_mode_persetujuan_ajukan_berikutnya_tidak_terblokir_oleh_pengajuan_yang_sudah_selesai(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        // Pengajuan pertama 30.000
        $penarikanPertama = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 30000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now()->subDay(),
        ]);

        // Ketua menyetujui pengajuan pertama (selesai dan langsung potong saldo: 100.000 - 30.000 = 70.000)
        $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikanPertama));

        $this->assertSame(70000, $this->nasabahAktif->fresh()->saldo);
        $this->assertNotNull($penarikanPertama->fresh()->tanggal_diserahkan);

        // Nasabah mengajukan penarikan kedua sebesar 25.000 via PenarikanService
        app(PenarikanService::class)->ajukan($this->nasabahAktif, 25000);

        $this->assertDatabaseHas('penarikan', [
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 25000,
            'status' => 'menunggu',
        ]);
    }

    /**
     * 24. T13: Mode 'persetujuan': jika saldo berkurang saat persetujuan, ditolak dan saldo tidak dipotong.
     */
    public function test_mode_persetujuan_saldo_kurang_saat_persetujuan_tidak_memotong_saldo(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 80000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Simulasi saldo nasabah berkurang drastis sebelum persetujuan
        $this->nasabahAktif->forceFill(['saldo' => 30000])->save();

        // Ketua menyetujui -> harus gagal
        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.setujui', $penarikan));

        $response->assertSessionHas('error');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('menunggu', $penarikanFresh->status);
        $this->assertNull($penarikanFresh->tanggal_diserahkan);
        $this->assertSame(30000, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 25. T13-A: Mode 'persetujuan': tolak pengajuan tidak mengubah saldo, status menjadi 'ditolak'.
     */
    public function test_mode_persetujuan_tolak_tidak_mengubah_saldo(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($this->petugasKetua, 'petugas')
            ->post(route('ketua.pengajuan-penarikan.tolak', $penarikan), [
                'catatan' => 'Ditolak Ketua pada mode persetujuan',
            ]);

        $response->assertSessionHas('warning', 'Mohon Maaf Pengajuan ditolak!');

        $penarikanFresh = $penarikan->fresh();
        $this->assertSame('ditolak', $penarikanFresh->status);
        $this->assertNull($penarikanFresh->tanggal_diserahkan);
        $this->assertSame(100000, $this->nasabahAktif->fresh()->saldo);

        $this->assertDatabaseMissing('mutasi_saldo', [
            'referensi_tipe' => Penarikan::class,
            'referensi_id' => $penarikan->id,
        ]);
        $this->assertDatabaseMissing('transaksi_keuangan', [
            'petugas_id' => $this->petugasKetua->id,
            'keterangan' => 'Penarikan saldo nasabah ' . $this->nasabahAktif->nama . ' (ID Penarikan: ' . $penarikan->id . ')',
        ]);
    }

    /**
     * 26. T13-A: Mode 'persetujuan': serahkan() menolak dengan pesan 'Saldo sudah dipotong saat persetujuan'.
     */
    public function test_mode_persetujuan_serahkan_menolak_dengan_pesan_tepat(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
            'tanggal_diserahkan' => now(),
            'diserahkan_oleh' => $this->petugasKetua->id,
        ]);

        // Uji pemanggilan langsung pada service
        $service = app(PenarikanService::class);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Saldo sudah dipotong saat persetujuan');
        $service->serahkan($penarikan, $this->petugasBendahara->id);
    }

    /**
     * 27. T13-A: Mode 'persetujuan': route bendahara.penarikan.serahkan menolak dengan pesan error session.
     */
    public function test_mode_persetujuan_route_serahkan_menolak_dengan_pesan_session(): void
    {
        config()->set('metanoia.penarikan.potong_saldo_saat', 'persetujuan');

        $penarikan = Penarikan::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'nominal' => 40000,
            'status' => 'disetujui',
            'diputuskan_oleh' => $this->petugasKetua->id,
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
            'tanggal_diserahkan' => now(),
            'diserahkan_oleh' => $this->petugasKetua->id,
        ]);

        $response = $this->actingAs($this->petugasBendahara, 'petugas')
            ->post(route('bendahara.penarikan.serahkan', $penarikan));

        $response->assertSessionHas('error', 'Saldo sudah dipotong saat persetujuan');
    }

    /**
     * 28. T18-C: Nasabah belum 6 bulan terdaftar ditolak mengajukan penarikan dengan pesan tanggal paling cepat.
     */
    public function test_pengajuan_ditolak_jika_nasabah_belum_6_bulan_terdaftar(): void
    {
        $nasabahBaru = Nasabah::create([
            'nama' => 'Nasabah Baru 2 Bulan',
            'nik' => '3201010101010099',
            'alamat' => 'Jl. Baru No. 9',
            'no_telp' => '6281299999999',
            'password' => 'secret123',
        ]);
        $nasabahBaru->forceFill([
            'saldo' => 500000,
            'status' => 'aktif',
            'created_at' => now()->subMonths(2),
        ])->save();

        $service = app(PenarikanService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Penarikan belum dapat diajukan. Penarikan saldo baru dapat dilakukan paling cepat pada tanggal');

        $service->ajukan($nasabahBaru, 50000);
    }

    /**
     * 29. T18-C: Nasabah sudah 6 bulan terdaftar dapat mengajukan penarikan.
     */
    public function test_pengajuan_diterima_jika_nasabah_sudah_6_bulan_terdaftar(): void
    {
        $nasabahLama = Nasabah::create([
            'nama' => 'Nasabah Lama 7 Bulan',
            'nik' => '3201010101010098',
            'alamat' => 'Jl. Lama No. 8',
            'no_telp' => '6281288888888',
            'password' => 'secret123',
        ]);
        $nasabahLama->forceFill([
            'saldo' => 500000,
            'status' => 'aktif',
            'created_at' => now()->subMonths(7),
        ])->save();

        $service = app(PenarikanService::class);
        $penarikan = $service->ajukan($nasabahLama, 100000);

        $this->assertNotNull($penarikan);
        $this->assertSame(100000, $penarikan->nominal);
        $this->assertSame('menunggu', $penarikan->status);
    }

    /**
     * 30. T20: Tautan dashboard Pengelola dan Ketua mengarah sesuai tujuan tanpa mengubah desain.
     */
    public function test_t20_tautan_dashboard_pengelola_dan_ketua(): void
    {
        // Dashboard Pengelola
        $resPengelola = $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('pengelola.dashboard'));
        $resPengelola->assertOk();
        $resPengelola->assertSee(route('pengelola.nasabah'));
        $resPengelola->assertSee(route('pengelola.laporan'));

        // Menu sidebar Transaksi dan tautan Selengkapnya memakai pengelola.transaksi; kartu Setoran Pekan Ini memakai pengelola.laporan
        $htmlPengelola = $resPengelola->getContent();
        $this->assertSame(2, substr_count($htmlPengelola, route('pengelola.transaksi')), 'Menu sidebar Transaksi dan tautan Selengkapnya harus memakai pengelola.transaksi.');

        // Dashboard Ketua
        $jenis = JenisSampah::create([
            'kode' => 'P-T20',
            'nama' => 'Plastik Uji T20',
            'kategori' => 'Plastik',
        ]);
        Setoran::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'petugas_id' => $this->petugasPengelola->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.0,
            'harga_per_kg' => 3000,
            'total_nilai' => 30000,
            'bagian_nasabah' => 27000,
            'bagian_bsse' => 3000,
            'tanggal' => now(),
        ]);

        $resKetua = $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('ketua.dashboard'));
        $resKetua->assertOk();
        $resKetua->assertSee(route('ketua.laporan'));
        $resKetua->assertSee('Plastik Uji T20');
        $resKetua->assertSee('filterPeriodeSetoran');
        $resKetua->assertSee('sortSetoran');
        $resKetua->assertSee('searchNasabah');
        $resKetua->assertSee('searchSetoran');
        $resKetua->assertDontSee('Rp. 1.250.000');
    }

    /**
     * 31. T20: Jabatan Ketua hanya membaca — dilarang (403) mengakses route tulis transaksi, setoran, atau penjualan.
     */
    public function test_t20_ketua_dilarang_tulis_transaksi_setoran_penjualan(): void
    {
        $transaksi = TransaksiKeuangan::create([
            'petugas_id' => $this->petugasBendahara->id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'pemasukan',
            'nominal' => 50000,
            'keterangan' => 'Uji read-only ketua',
        ]);

        $penjualan = Penjualan::create([
            'nomor' => 'T00099',
            'tanggal_pengangkutan' => now()->toDateString(),
            'total_berat' => 120,
            'total_nilai' => 600000,
        ]);

        $this->actingAs($this->petugasKetua, 'petugas');

        // Transaksi keuangan (Bendahara)
        $this->post(route('bendahara.transaksi.store'), [])->assertStatus(403);
        $this->put(route('bendahara.transaksi.update', $transaksi->id), [])->assertStatus(403);
        $this->delete(route('bendahara.transaksi.destroy', $transaksi->id))->assertStatus(403);

        // Setoran / Penimbangan (Pengelola)
        $this->post(route('pengelola.penimbangan.store'), [])->assertStatus(403);

        // Penjualan ke BSI (Pengelola)
        $this->post(route('pengelola.penjualan.store'), [])->assertStatus(403);
        $this->put(route('pengelola.penjualan.update', $penjualan->id), [])->assertStatus(403);
        $this->delete(route('pengelola.penjualan.destroy', $penjualan->id))->assertStatus(403);
    }
}
