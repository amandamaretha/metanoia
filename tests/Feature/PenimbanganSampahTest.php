<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\MutasiSaldo;
use App\Models\Nasabah;
use App\Models\Nota;
use App\Models\Petugas;
use App\Models\Setoran;
use App\Services\ManualWeighingSource;
use App\Services\QrSessionService;
use App\Services\SetoranService;
use App\Support\TransactionCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class PenimbanganSampahTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $petugasPengelola;

    protected Petugas $petugasKetua;

    protected Petugas $petugasBendahara;

    protected Nasabah $nasabahAktif;

    protected Nasabah $nasabahTidakAktif;

    protected JenisSampah $jenisSampah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugasPengelola = new Petugas([
            'nama' => 'Petugas Timbang',
            'no_telp' => '6281200000010',
            'password' => 'secret123',
        ]);
        $this->petugasPengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->petugasKetua = new Petugas([
            'nama' => 'Ketua Bank',
            'no_telp' => '6281200000011',
            'password' => 'secret123',
        ]);
        $this->petugasKetua->forceFill(['jabatan' => 'ketua'])->save();

        $this->petugasBendahara = new Petugas([
            'nama' => 'Bendahara Bank',
            'no_telp' => '6281200000012',
            'password' => 'secret123',
        ]);
        $this->petugasBendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->nasabahAktif = Nasabah::create([
            'nama' => 'Ahmad Nasabah',
            'nik' => '3201010101010020',
            'alamat' => 'Jl. Kenari No. 10',
            'no_telp' => '6281300000020',
            'password' => 'secret123',
        ]);
        $this->nasabahAktif->forceFill(['saldo' => 50000, 'status' => 'aktif'])->save();

        $this->nasabahTidakAktif = Nasabah::create([
            'nama' => 'Bambang Nonaktif',
            'nik' => '3201010101010021',
            'alamat' => 'Jl. Kenari No. 11',
            'no_telp' => '6281300000021',
            'password' => 'secret123',
        ]);
        $this->nasabahTidakAktif->forceFill(['saldo' => 10000, 'status' => 'tidak_aktif'])->save();

        $this->jenisSampah = JenisSampah::create([
            'kode' => 'PL-01',
            'nama' => 'Botol Plastik PET',
            'deskripsi' => 'Botol air mineral bersih',
            'kategori' => 'Plastik',
        ]);

        // Harga aktif hari ini untuk 3 kondisi berbeda
        HargaSampah::create([
            'jenis_sampah_id' => $this->jenisSampah->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 4000,
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_berakhir' => null,
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $this->jenisSampah->id,
            'kondisi' => 'belum_dipilah',
            'harga_per_kg' => 2500,
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_berakhir' => null,
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $this->jenisSampah->id,
            'kondisi' => 'campuran',
            'harga_per_kg' => 1500,
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_berakhir' => null,
        ]);
    }

    /**
     * 1. Halaman penimbangan hanya dapat diakses oleh petugas dengan jabatan pengelola.
     */
    public function test_halaman_penimbangan_hanya_dapat_diakses_pengelola(): void
    {
        // Pengelola sukses 200
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('pengelola.penimbangan'))
            ->assertStatus(200)
            ->assertSee('Penimbangan')
            ->assertSee('Ahmad Nasabah');

        // Ketua ditolak 403
        $this->actingAs($this->petugasKetua, 'petugas')
            ->get(route('pengelola.penimbangan'))
            ->assertStatus(403);

        // Bendahara ditolak 403
        $this->actingAs($this->petugasBendahara, 'petugas')
            ->get(route('pengelola.penimbangan'))
            ->assertStatus(403);
    }

    /**
     * 2. Nasabah tidak aktif tetap bisa ditimbang dan aktif otomatis saat setoran terkonfirmasi.
     */
    public function test_nasabah_tidak_aktif_bisa_ditimbang_dan_otomatis_aktif_saat_setoran(): void
    {
        $response = $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.check-nasabah', $this->nasabahTidakAktif));

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        Cache::put('idempotency:setoran:nonaktif-ok', true, now()->addHour());

        $responsePost = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahTidakAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 2.5,
                'idempotency_token' => 'nonaktif-ok',
            ]);

        $responsePost->assertOk();
        $this->assertDatabaseCount('setoran', 1);
        $this->assertSame('aktif', $this->nasabahTidakAktif->fresh()->status);
    }

    /**
     * 3. Harga aktif per kondisi diambil dengan benar sesuai kondisi sampah.
     */
    public function test_harga_aktif_per_kondisi_terambil_dengan_benar(): void
    {
        // Sudah dipilah: Rp 4.000
        $resSudah = $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.get-harga', [
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
            ]));
        $resSudah->assertStatus(200)->assertJson(['harga_per_kg' => 4000]);

        // Belum dipilah: Rp 2.500
        $resBelum = $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.get-harga', [
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'belum_dipilah',
            ]));
        $resBelum->assertStatus(200)->assertJson(['harga_per_kg' => 2500]);

        // Campuran: Rp 1.500
        $resCampur = $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.get-harga', [
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'campuran',
            ]));
        $resCampur->assertStatus(200)->assertJson(['harga_per_kg' => 1500]);
    }

    /**
     * 4. Berat nol atau negatif ditolak oleh SetoranService dan validasi HTTP.
     */
    public function test_berat_nol_atau_negatif_ditolak(): void
    {
        $responseNol = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 0,
            ]);
        $responseNol->assertStatus(422);

        $responseNeg = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => -1.5,
            ]);
        $responseNeg->assertStatus(422);

        $service = app(SetoranService::class);
        $this->expectException(InvalidArgumentException::class);
        $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            0
        );
    }

    /**
     * 5. SetoranService memproses setoran: simpan setoran snapshot, tambah saldo, catat mutasi, buat nota unik.
     * Invarian: saldo nasabah = saldo_sesudah mutasi terakhir.
     */
    public function test_setoran_service_menyimpan_transaksi_dan_menjaga_invarian_saldo(): void
    {
        $service = app(SetoranService::class);

        // Saldo awal: 50.000. Berat: 2.4 kg. Harga: 4.000.
        // Total = TransactionCalculator::calculate(2.4, 4000) = 9600.
        $result = $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            2.4
        );

        $setoran = $result['setoran'];
        $nota = $result['nota'];
        $mutasi = $result['mutasi'];
        $nasabah = $result['nasabah'];

        $this->assertInstanceOf(Setoran::class, $setoran);
        $this->assertInstanceOf(Nota::class, $nota);
        $this->assertInstanceOf(MutasiSaldo::class, $mutasi);

        // Verifikasi setoran tersimpan dengan snapshot harga & pembagian 90/10 dibulatkan ke bawah kelipatan 100
        $this->assertSame(4000, $setoran->harga_per_kg);
        $this->assertSame(9600, $setoran->total_nilai);
        $this->assertSame(8600, $setoran->bagian_nasabah);
        $this->assertSame(1000, $setoran->bagian_bsse);
        $this->assertSame('2.40', (string) $setoran->berat);

        // Verifikasi saldo nasabah bertambah 90% dibulatkan ke bawah kelipatan 100: 50.000 + 8.600 = 58.600
        $this->assertSame(58600, $nasabah->saldo);
        $this->assertSame(58600, $this->nasabahAktif->fresh()->saldo);

        // Verifikasi mutasi saldo memakai bagian_nasabah
        $this->assertSame('setoran', $mutasi->jenis);
        $this->assertSame(8600, $mutasi->jumlah);
        $this->assertSame(58600, $mutasi->saldo_sesudah);

        // INVARIAN MUTLAK: Saldo nasabah == saldo_sesudah mutasi terakhir
        $latestMutasi = MutasiSaldo::where('nasabah_id', $this->nasabahAktif->id)->latest('id')->first();
        $this->assertSame($this->nasabahAktif->fresh()->saldo, $latestMutasi->saldo_sesudah);

        // Verifikasi nota dibuat dan terhubung ke setoran
        $this->assertSame($setoran->id, $nota->setoran_id);
        $this->assertStringStartsWith('NOTA-', $nota->nomor);
    }

    /**
     * 6. Konfirmasi setoran melalui HTTP endpoint mengembalikan nomor nota unik dan pesan sukses.
     */
    public function test_konfirmasi_setoran_berhasil_via_http(): void
    {
        $token = 'token-setoran-test-'.Str::random(10);
        Cache::put("idempotency:setoran:{$token}", true, 60);

        $response = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 3.5,
                'idempotency_token' => $token,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Setoran Berhasil',
            ])
            ->assertJsonStructure([
                'data' => ['setoran_id', 'nomor_nota', 'total_nilai', 'saldo_terbaru', 'next_idempotency_token'],
            ]);

        $this->assertDatabaseHas('nota', [
            'nomor' => $response->json('data.nomor_nota'),
        ]);
    }

    /**
     * 7. Concurrency: Dua setoran beruntun / bersamaan pada nasabah yang sama menjaga konsistensi saldo.
     */
    public function test_dua_setoran_bersamaan_tidak_merusak_saldo(): void
    {
        $service = app(SetoranService::class);

        // Setoran 1: 1.0 kg x 4.000 = 4.000 (90% = 3.600) -> Saldo: 50.000 + 3.600 = 53.600
        $res1 = $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            1.0
        );

        // Setoran 2: 2.5 kg x 4.000 = 10.000 (90% = 9.000) -> Saldo: 53.600 + 9.000 = 62.600
        $res2 = $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            2.5
        );

        $freshSaldo = $this->nasabahAktif->fresh()->saldo;
        $this->assertSame(62600, $freshSaldo);

        // Nomor nota kedua setoran harus berbeda (unik)
        $this->assertNotSame($res1['nota']->nomor, $res2['nota']->nomor);

        // Invarian mutasi saldo
        $mutasiList = MutasiSaldo::where('nasabah_id', $this->nasabahAktif->id)->orderBy('id')->get();
        $this->assertCount(2, $mutasiList);
        $this->assertSame(53600, $mutasiList[0]->saldo_sesudah);
        $this->assertSame(62600, $mutasiList[1]->saldo_sesudah);
    }

    /**
     * 8. QrSessionService: Pembuatan token, TTL 120s, terikat petugas, dan tombol 'Perbarui QR' mematikan token lama.
     */
    public function test_qr_session_terikat_petugas_dan_refresh_mematikan_token_lama(): void
    {
        $qrService = app(QrSessionService::class);

        // 1. Buat sesi pertama
        $session1 = $qrService->createSession($this->petugasPengelola->id);
        $token1 = $session1['token'];
        $this->assertNotEmpty($token1);
        $this->assertSame(120, $session1['expires_in']);

        // Token 1 aktif di cache
        $check1 = $qrService->checkSession($token1, $this->petugasPengelola->id);
        $this->assertSame('pending', $check1['status']);

        // 2. Perbarui QR -> menerbitkan token baru dan mematikan token lama
        $session2 = $qrService->refreshSession($this->petugasPengelola->id);
        $token2 = $session2['token'];
        $this->assertNotSame($token1, $token2);

        // Token 1 sekarang telah dimatikan / expired
        $checkOld = $qrService->checkSession($token1, $this->petugasPengelola->id);
        $this->assertSame('expired', $checkOld['status']);

        // Token 2 aktif
        $checkNew = $qrService->checkSession($token2, $this->petugasPengelola->id);
        $this->assertSame('pending', $checkNew['status']);
    }

    /**
     * 9. QrSessionService: Nasabah memindai token QR yang valid berhasil (sekali pakai).
     */
    public function test_qr_session_klaim_oleh_nasabah_dan_sekali_pakai(): void
    {
        $qrService = app(QrSessionService::class);
        $session = $qrService->createSession($this->petugasPengelola->id);
        $token = $session['token'];

        // Nasabah login memindai QR via service
        $result = $qrService->claimSession($token, $this->nasabahAktif);

        $this->assertTrue($result['success']);
        $this->assertSame('QR Code berhasil dipindai.', $result['message']);

        // Sisi petugas membaca status sesi: harus 'claimed' dan menampilkan nasabah
        $checkPetugas = $qrService->checkSession($token, $this->petugasPengelola->id);
        $this->assertSame('claimed', $checkPetugas['status']);
        $this->assertSame($this->nasabahAktif->id, $checkPetugas['nasabah']['id']);

        // Uji SEKALI PAKAI: Pemindaian kedua dengan token yang sama harus ditolak
        $resultKedua = $qrService->claimSession($token, $this->nasabahAktif);

        $this->assertFalse($resultKedua['success']);
        $this->assertSame('Token QR sudah digunakan (sekali pakai).', $resultKedua['message']);
    }

    /**
     * 10. QrSessionService: Token tidak valid atau kedaluwarsa ditolak saat dipindai.
     */
    public function test_qr_session_token_invalid_atau_expired_ditolak(): void
    {
        $qrService = app(QrSessionService::class);
        $result = $qrService->claimSession('token_palsu_tidak_ada', $this->nasabahAktif);

        $this->assertFalse($result['success']);
        $this->assertSame('Token QR tidak valid atau sudah kedaluwarsa.', $result['message']);
    }

    /**
     * 11. QrSessionService: Nasabah tidak aktif tetap diizinkan memindai token QR.
     */
    public function test_nasabah_tidak_aktif_memindai_qr_diizinkan(): void
    {
        $qrService = app(QrSessionService::class);
        $session = $qrService->createSession($this->petugasPengelola->id);
        $token = $session['token'];

        $result = $qrService->claimSession($token, $this->nasabahTidakAktif);

        $this->assertTrue($result['success']);
        $this->assertSame($this->nasabahTidakAktif->id, $result['nasabah']['id']);
    }

    /**
     * 12. ManualWeighingSource membaca berat dari konteks secara benar.
     */
    public function test_manual_weighing_source(): void
    {
        $source = new ManualWeighingSource;

        $this->assertSame(2.45, $source->getWeight(['berat' => 2.45]));
        $this->assertSame(3.5, $source->getWeight(['berat' => '3,5']));
        $this->assertSame(0.0, $source->getWeight([]));
    }

    /**
     * 13. Form-driven penimbangan setelah produk tersimpan & uji klik ganda (double-submit).
     */
    public function test_form_driven_penimbangan_dan_uji_klik_ganda(): void
    {
        // 1. Simpan produk baru beserta gambar dan harga aktif
        $produkBaru = JenisSampah::create([
            'kode' => 'KDG-99',
            'nama' => 'Kardus Gelombang Tebal',
            'kategori' => 'Kertas',
            'gambar' => 'sampah/kardus_99.png',
        ]);

        $tanggalMulai = now()->subDay()->toDateString();
        HargaSampah::create([
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 3500,
            'tanggal_mulai' => $tanggalMulai,
        ]);
        HargaSampah::create([
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'belum_dipilah',
            'harga_per_kg' => 2500,
            'tanggal_mulai' => $tanggalMulai,
        ]);
        HargaSampah::create([
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'campuran',
            'harga_per_kg' => 1500,
            'tanggal_mulai' => $tanggalMulai,
        ]);

        // 2. Akses halaman penimbangan: pastikan produk tampil (nama, kode, gambar)
        $halaman = $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('pengelola.penimbangan'));

        $halaman->assertStatus(200);
        $halaman->assertSee('KDG-99');
        $halaman->assertSee('Kardus Gelombang Tebal');
        $halaman->assertSee('sampah/kardus_99.png');

        // 3. Memilih jenis dan kondisi, timbang manual (2.0 kg), Konfirmasi Setoran
        $saldoAwal = $this->nasabahAktif->saldo; // 50.000
        $berat = 2.0;
        $hargaPerKg = 3500;
        $totalNilai = (int) ($berat * $hargaPerKg); // 7.000
        $bagianNasabah = intdiv($totalNilai * 90, 100); // 6.300

        $token = 'test-idemp-'.Str::random(10);
        Cache::put("idempotency:setoran:{$token}", true, 60);

        $payload = [
            'nasabah_id' => $this->nasabahAktif->id,
            'jenis_sampah_id' => $produkBaru->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => $berat,
            'idempotency_token' => $token,
        ];

        $post1 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), $payload);

        $post1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Setoran Berhasil',
                'data' => [
                    'total_nilai' => $totalNilai,
                    'saldo_terbaru' => $saldoAwal + $bagianNasabah,
                ],
            ]);

        // Verifikasi saldo naik 90%, mutasi saldo terbuat, nota terbuat
        $this->assertSame($saldoAwal + $bagianNasabah, $this->nasabahAktif->fresh()->saldo);
        $this->assertDatabaseHas('mutasi_saldo', [
            'nasabah_id' => $this->nasabahAktif->id,
            'jenis' => 'setoran',
            'jumlah' => $bagianNasabah,
            'saldo_sesudah' => $saldoAwal + $bagianNasabah,
        ]);
        $nomorNota1 = $post1->json('data.nomor_nota');
        $this->assertDatabaseHas('nota', ['nomor' => $nomorNota1]);

        // 4. Kirim ulang POST yang sama (klik ganda / idempotensi)
        $post2 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), $payload);

        // Verifikasi ditolak karena token sudah terpakai
        $post2->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Setoran ini sudah diproses.',
            ]);

        $jumlahSetoran = Setoran::where('nasabah_id', $this->nasabahAktif->id)
            ->where('jenis_sampah_id', $produkBaru->id)
            ->count();

        // Saldo hanya naik satu kali dan hanya satu setoran dibuat
        $this->assertSame(1, $jumlahSetoran);
        $this->assertSame($saldoAwal + $bagianNasabah, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 14. Idempotensi setoran: kirim dua kali menghasilkan satu setoran dan saldo naik sekali.
     */
    public function test_idempotensi_kirim_dua_kali_menghasilkan_satu_setoran_dan_saldo_naik_sekali(): void
    {
        $token = 'idempotency-token-'.Str::random(12);
        Cache::put("idempotency:setoran:{$token}", true, 60);

        $saldoAwal = $this->nasabahAktif->saldo;
        $berat = 2.0;
        $hargaPerKg = 4000;
        $totalNilai = TransactionCalculator::calculate($berat, $hargaPerKg); // 8.000
        $bagianNasabah = intdiv($totalNilai * 90, 100); // 7.200

        $payload = [
            'nasabah_id' => $this->nasabahAktif->id,
            'jenis_sampah_id' => $this->jenisSampah->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => $berat,
            'idempotency_token' => $token,
        ];

        // Pengiriman pertama
        $res1 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), $payload);

        $res1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Setoran Berhasil',
            ]);

        // Pengiriman kedua dengan token yang sama (double click / replay)
        $res2 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), $payload);

        $res2->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Setoran ini sudah diproses.',
            ]);

        // Verifikasi setoran hanya 1
        $count = Setoran::where('nasabah_id', $this->nasabahAktif->id)
            ->where('jenis_sampah_id', $this->jenisSampah->id)
            ->count();
        $this->assertSame(1, $count);

        // Saldo nasabah hanya naik sekali (90%)
        $this->assertSame($saldoAwal + $bagianNasabah, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 15. T18-A/B: Setoran menghitung 90% nasabah dan 10% BSSE, serta baris lama tanpa nilai memakai fallback.
     */
    public function test_pembagian_90_persen_nasabah_dan_fallback_baris_lama(): void
    {
        $service = app(SetoranService::class);
        $saldoAwal = $this->nasabahAktif->saldo;

        // 1. Setoran baru: 5.0 kg x 4.000 = 20.000 -> 90% = 18.000, 10% = 2.000
        $res = $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            5.0
        );

        $this->assertSame(20000, $res['setoran']->total_nilai);
        $this->assertSame(18000, $res['setoran']->bagian_nasabah);
        $this->assertSame(2000, $res['setoran']->bagian_bsse);
        $this->assertSame(18000, $res['mutasi']->jumlah);
        $this->assertSame($saldoAwal + 18000, $this->nasabahAktif->fresh()->saldo);

        // 2. Baris lama (bagian_nasabah dan bagian_bsse NULL di DB) dengan contoh T23: 7200 -> 6400 / 800
        $setoranLama = Setoran::create([
            'nasabah_id' => $this->nasabahAktif->id,
            'petugas_id' => $this->petugasPengelola->id,
            'jenis_sampah_id' => $this->jenisSampah->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 1.8,
            'harga_per_kg' => 4000,
            'total_nilai' => 7200,
            'bagian_nasabah' => null,
            'bagian_bsse' => null,
            'tanggal' => now(),
        ]);

        $this->assertSame(6400, $setoranLama->bagian_nasabah);
        $this->assertSame(800, $setoranLama->bagian_bsse);

        // 3. Setoran baru 1.8 kg * 4000 = 7200 -> nasabah 6400, BSSE 800
        $res7200 = $service->processSetoran(
            $this->nasabahAktif->id,
            $this->petugasPengelola->id,
            $this->jenisSampah->id,
            'sudah_dipilah',
            1.8
        );

        $this->assertSame(7200, $res7200['setoran']->total_nilai);
        $this->assertSame(6400, $res7200['setoran']->bagian_nasabah);
        $this->assertSame(800, $res7200['setoran']->bagian_bsse);
        $this->assertSame(6400, $res7200['mutasi']->jumlah);
        $this->assertSame($saldoAwal + 18000 + 6400, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 16. T21: Multi-item keranjang (3 item) menyimpan 3 setoran, 3 nota, dan saldo naik sesuai total bagian_nasabah.
     */
    public function test_t21_keranjang_3_item_menyimpan_3_setoran_3_nota_dan_saldo_benar(): void
    {
        $saldoAwal = $this->nasabahAktif->saldo; // 50.000
        $token = 'multi-3-'.Str::random(10);
        Cache::put("idempotency:setoran:{$token}", true, 60);

        // Item 1: 2.0 kg * 4.000 = 8.000 -> 90% = 7.200
        // Item 2: 2.0 kg * 2.500 = 5.000 -> 90% = 4.500
        // Item 3: 4.0 kg * 1.500 = 6.000 -> 90% = 5.400
        // Total kenaikan saldo = 7.200 + 4.500 + 5.400 = 17.100 -> 67.100
        $items = [
            ['jenis_sampah_id' => $this->jenisSampah->id, 'kondisi' => 'sudah_dipilah', 'berat' => 2.0],
            ['jenis_sampah_id' => $this->jenisSampah->id, 'kondisi' => 'belum_dipilah', 'berat' => 2.0],
            ['jenis_sampah_id' => $this->jenisSampah->id, 'kondisi' => 'campuran', 'berat' => 4.0],
        ];

        $currentToken = $token;
        foreach ($items as $item) {
            $res = $this->actingAs($this->petugasPengelola, 'petugas')
                ->postJson(route('pengelola.penimbangan.store'), [
                    'nasabah_id' => $this->nasabahAktif->id,
                    'jenis_sampah_id' => $item['jenis_sampah_id'],
                    'kondisi' => $item['kondisi'],
                    'berat' => $item['berat'],
                    'idempotency_token' => $currentToken,
                ]);

            $res->assertOk()->assertJson(['success' => true]);
            $currentToken = $res->json('data.next_idempotency_token');
        }

        $this->assertDatabaseCount('setoran', 3);
        $this->assertDatabaseCount('nota', 3);
        $this->assertDatabaseCount('mutasi_saldo', 3);
        $this->assertSame($saldoAwal + 17100, $this->nasabahAktif->fresh()->saldo);

        // Uji juga payload batch 'items' (3 item sekaligus)
        $tokenBatch = 'batch-3-'.Str::random(10);
        Cache::put("idempotency:setoran:{$tokenBatch}", true, 60);
        $resBatch = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'items' => $items,
                'idempotency_token' => $tokenBatch,
            ]);

        $resBatch->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'count' => 3,
                    'saldo_terbaru' => $saldoAwal + 17100 + 17100,
                ],
            ]);
        $this->assertDatabaseCount('setoran', 6);
        $this->assertDatabaseCount('nota', 6);
    }

    /**
     * 17. T21: Kegagalan di item ke-2 menghentikan proses, tidak menduplikasi item 1, dan membiarkan sisa keranjang diproses ulang.
     */
    public function test_t21_kegagalan_di_item_ke_2_tidak_menggandakan_item_1(): void
    {
        $saldoAwal = $this->nasabahAktif->saldo; // 50.000

        // Produk ke-2 hanya punya harga 'sudah_dipilah' (tidak punya harga 'campuran') -> item ke-2 gagal domain
        $sampahTanpaCampuran = JenisSampah::create([
            'kode' => 'KT-02',
            'nama' => 'Kertas Koran',
            'kategori' => 'Kertas',
        ]);
        HargaSampah::create([
            'jenis_sampah_id' => $sampahTanpaCampuran->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 3000,
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
        ]);

        // Simulasi alur JS keranjang 3 item:
        // Item 1 valid (2.0 kg * 4.000 = 8.000 -> bagian_nasabah 7.200)
        // Item 2 gagal ('campuran' pada KT-02 tidak ada harga)
        // Item 3 valid (1.0 kg * 3.000 = 3.000 -> bagian_nasabah 2.700)
        $token1 = 'fail-item2-'.Str::random(10);
        Cache::put("idempotency:setoran:{$token1}", true, 60);

        $res1 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 2.0,
                'idempotency_token' => $token1,
            ]);
        $res1->assertOk();
        $token2 = $res1->json('data.next_idempotency_token');

        // Item ke-2 gagal (422)
        $res2 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $sampahTanpaCampuran->id,
                'kondisi' => 'campuran',
                'berat' => 2.0,
                'idempotency_token' => $token2,
            ]);
        $res2->assertStatus(422)->assertJson(['success' => false]);

        // Baru 1 setoran & 1 nota tersimpan
        $this->assertDatabaseCount('setoran', 1);
        $this->assertDatabaseCount('nota', 1);
        $this->assertSame($saldoAwal + 7200, $this->nasabahAktif->fresh()->saldo);

        // Token item 1 tidak dapat dipakai ulang (tidak menggandakan item 1)
        $replayItem1 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $this->jenisSampah->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 2.0,
                'idempotency_token' => $token1,
            ]);
        $replayItem1->assertStatus(422);
        $this->assertDatabaseCount('setoran', 1);

        // Setelah item 2 diperbaiki (kondisi 'sudah_dipilah'), lanjutkan sisa keranjang (item 2 & 3) memakai $token2
        $res2Fixed = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $sampahTanpaCampuran->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 2.0, // 6.000 -> 90% = 5.400
                'idempotency_token' => $token2,
            ]);
        $res2Fixed->assertOk();
        $token3 = $res2Fixed->json('data.next_idempotency_token');

        $res3 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.store'), [
                'nasabah_id' => $this->nasabahAktif->id,
                'jenis_sampah_id' => $sampahTanpaCampuran->id,
                'kondisi' => 'sudah_dipilah',
                'berat' => 1.0, // 3.000 -> 90% = 2.700
                'idempotency_token' => $token3,
            ]);
        $res3->assertOk();

        // Total 3 setoran (tanpa duplikasi item 1), 3 nota, saldo = 50.000 + 7.200 + 5.400 + 2.700 = 65.300
        $this->assertDatabaseCount('setoran', 3);
        $this->assertDatabaseCount('nota', 3);
        $this->assertSame($saldoAwal + 7200 + 5400 + 2700, $this->nasabahAktif->fresh()->saldo);
    }

    /**
     * 18. T21: Halaman penimbangan memuat guard nonaktif dan pembaruan saldo tanpa reload.
     */
    public function test_t21_view_penimbangan_memuat_sinkronisasi_saldo_dan_guard_nonaktif(): void
    {
        $res = $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('pengelola.penimbangan'));

        $res->assertOk();
        $res->assertSee('keranjangSetoran.shift()', false);
        $res->assertSee('updateSaldoDaftarNasabah', false);
        $res->assertSee('updateKartuNasabah(currentNasabah)', false);
        $res->assertSee('/ 100 / 100) * 100', false);
        $res->assertSee('Nonaktif');
    }

    public function test_view_penimbangan_tersambung_ke_route_qr_tanpa_simulasi_dummy(): void
    {
        $res = $this->actingAs($this->petugasPengelola, 'petugas')
            ->get(route('pengelola.penimbangan'));

        $res->assertOk();
        $res->assertDontSee('Mensimulasikan pemindaian QR Code', false);
        $res->assertSee(route('pengelola.penimbangan.qr.create'), false);
        $res->assertSee(route('pengelola.penimbangan.qr.refresh'), false);
        $res->assertSee(route('pengelola.penimbangan.qr.status'), false);
        $res->assertSee(route('pengelola.penimbangan.qr.cancel'), false);

        // Verifikasi siklus HTTP create -> refresh -> claim -> check status -> cancel
        $createRes = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.qr.create'));
        $createRes->assertOk()->assertJsonStructure(['token', 'expires_in']);
        $token1 = $createRes->json('token');

        $refreshRes = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.qr.refresh'));
        $refreshRes->assertOk()->assertJsonStructure(['token', 'expires_in']);
        $token2 = $refreshRes->json('token');
        $this->assertNotSame($token1, $token2);

        // Token lama sudah mati, token baru pending
        $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.qr.status', ['token' => $token1]))
            ->assertOk()
            ->assertJsonPath('status', 'expired');

        $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.qr.status', ['token' => $token2]))
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        // Klaim oleh nasabah -> check status mengembalikan data nasabah untuk masuk keranjang/pilih sampah
        app(\App\Services\QrSessionService::class)->claimSession($token2, $this->nasabahAktif);

        $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.qr.status', ['token' => $token2]))
            ->assertOk()
            ->assertJsonPath('status', 'claimed')
            ->assertJsonPath('nasabah.id', $this->nasabahAktif->id)
            ->assertJsonPath('nasabah.status', 'aktif');

        // Batal sesi QR baru
        $createRes2 = $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.qr.create'));
        $token3 = $createRes2->json('token');

        $this->actingAs($this->petugasPengelola, 'petugas')
            ->postJson(route('pengelola.penimbangan.qr.cancel'), ['token' => $token3])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($this->petugasPengelola, 'petugas')
            ->getJson(route('pengelola.penimbangan.qr.status', ['token' => $token3]))
            ->assertOk()
            ->assertJsonPath('status', 'expired');
    }
}
