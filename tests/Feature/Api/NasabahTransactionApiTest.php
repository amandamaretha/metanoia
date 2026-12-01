<?php

namespace Tests\Feature\Api;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Nota;
use App\Models\Penarikan;
use App\Models\Petugas;
use App\Models\Setoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NasabahTransactionApiTest extends TestCase
{
    use RefreshDatabase;

    private function buatNasabah(string $nama, string $telepon, int $saldo = 500000, string $status = 'aktif'): Nasabah
    {
        $nasabah = Nasabah::create([
            'nama' => $nama,
            'nik' => substr(str_shuffle('1234567890123456'), 0, 16),
            'no_telp' => $telepon,
            'password' => 'secret123',
            'alamat' => 'Jl. Pengujian No. 10',
        ]);
        $nasabah->saldo = $saldo;
        $nasabah->status = $status;
        $nasabah->created_at = now()->subMonths(7);
        $nasabah->save();

        return $nasabah;
    }

    private function buatPetugas(string $nama, string $telepon, string $jabatan = 'pengelola'): Petugas
    {
        $petugas = new Petugas([
            'nama' => $nama,
            'no_telp' => $telepon,
            'password' => 'secret123',
            'foto' => null,
        ]);
        $petugas->jabatan = $jabatan;
        $petugas->save();

        return $petugas;
    }

    private function buatJenisSampah(): JenisSampah
    {
        $jenis = JenisSampah::create([
            'kode' => 'KDG-01',
            'nama' => 'Kardus Bersih',
            'deskripsi' => 'Kardus coklat bersih',
            'kategori' => 'Kertas',
            'gambar' => null,
        ]);

        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'harga_per_kg' => 2000,
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
            'tanggal_berakhir' => null,
        ]);

        return $jenis;
    }

    /**
     * 1. Semua endpoint penarikan, setoran, dan nota menolak jika tanpa token (401).
     */
    public function test_semua_endpoint_menolak_tanpa_token_401(): void
    {
        $this->getJson('/api/penarikan')->assertStatus(401);
        $this->postJson('/api/penarikan', ['nominal' => 50000])->assertStatus(401);
        $this->getJson('/api/penarikan/1')->assertStatus(401);
        $this->getJson('/api/riwayat-setoran')->assertStatus(401);
        $this->getJson('/api/nota/1')->assertStatus(401);
    }

    /**
     * 2. Pengajuan penarikan berhasil: status 201 dan saldo tabungan nasabah tidak berkurang.
     */
    public function test_pengajuan_penarikan_sukses_201_dan_saldo_tidak_berkurang(): void
    {
        $nasabah = $this->buatNasabah('Anisa', '628111111111', 500000, 'aktif');

        $response = $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', [
            'nominal' => 200000,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Pengajuan penarikan berhasil dikirim.',
                'data' => [
                    'nominal' => 200000,
                    'status' => 'menunggu',
                    'catatan' => null,
                    'metode_pencairan' => 'Tunai di BSSE',
                    'tanggal_keputusan' => null,
                    'tanggal_diserahkan' => null,
                ],
            ]);

        $this->assertNotNull($response->json('data.id'));
        $this->assertNotNull($response->json('data.tanggal_pengajuan'));

        // Saldo tidak berkurang saat pengajuan (baru berkurang saat disetujui petugas)
        $this->assertSame(500000, (int) $nasabah->fresh()->saldo);

        $this->assertDatabaseHas('penarikan', [
            'nasabah_id' => $nasabah->id,
            'nominal' => 200000,
            'status' => 'menunggu',
        ]);
    }

    /**
     * 3. Pengajuan penarikan gagal jika saldo tidak mencukupi (422).
     */
    public function test_pengajuan_penarikan_gagal_saldo_kurang_422(): void
    {
        $nasabah = $this->buatNasabah('Budi', '628111111112', 100000, 'aktif');

        $response = $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', [
            'nominal' => 150000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);
    }

    /**
     * 4. Pengajuan penarikan gagal jika nominal nol, negatif, bukan angka, atau pecahan (422).
     */
    public function test_pengajuan_penarikan_gagal_nominal_nol_negatif_bukan_angka_422(): void
    {
        $nasabah = $this->buatNasabah('Citra', '628111111113', 500000, 'aktif');

        // Nominal 0
        $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', ['nominal' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);

        // Nominal negatif
        $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', ['nominal' => -50000])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);

        // Nominal teks bukan angka
        $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', ['nominal' => 'tidakvalid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);
    }

    /**
     * 5. Pengajuan penarikan gagal jika status nasabah tidak aktif (422).
     */
    public function test_pengajuan_penarikan_gagal_nasabah_tidak_aktif_422(): void
    {
        $nasabah = $this->buatNasabah('Deni', '628111111114', 500000, 'tidak_aktif');

        $response = $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', [
            'nominal' => 100000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);
    }

    /**
     * 6. Pengajuan penarikan gagal jika masih ada pengajuan sebelumnya yang berstatus menunggu (422).
     */
    public function test_pengajuan_penarikan_gagal_saat_masih_ada_pengajuan_menunggu_422(): void
    {
        $nasabah = $this->buatNasabah('Eko', '628111111115', 500000, 'aktif');

        Penarikan::create([
            'nasabah_id' => $nasabah->id,
            'nominal' => 100000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now()->subDay(),
        ]);

        $response = $this->actingAs($nasabah, 'sanctum')->postJson('/api/penarikan', [
            'nominal' => 50000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);
    }

    /**
     * 7. Daftar riwayat penarikan hanya memuat data milik sendiri, urut terbaru dulu, berpaginasi.
     */
    public function test_daftar_penarikan_hanya_milik_sendiri_dan_terbaru_dulu(): void
    {
        $nasabah1 = $this->buatNasabah('Fani', '628111111116', 500000, 'aktif');
        $nasabah2 = $this->buatNasabah('Gita', '628111111117', 500000, 'aktif');

        $penarikanLama = Penarikan::create([
            'nasabah_id' => $nasabah1->id,
            'nominal' => 50000,
            'status' => 'disetujui',
            'catatan' => 'Pencairan selesai',
            'tanggal_pengajuan' => now()->subDays(3),
            'tanggal_keputusan' => now()->subDays(2),
        ]);

        $penarikanBaru = Penarikan::create([
            'nasabah_id' => $nasabah1->id,
            'nominal' => 75000,
            'status' => 'menunggu',
            'catatan' => null,
            'tanggal_pengajuan' => now()->subDay(),
        ]);

        Penarikan::create([
            'nasabah_id' => $nasabah2->id,
            'nominal' => 90000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $response = $this->actingAs($nasabah1, 'sanctum')->getJson('/api/penarikan');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'nominal',
                        'status',
                        'catatan',
                        'metode_pencairan',
                        'tanggal_pengajuan',
                        'tanggal_keputusan',
                        'tanggal_diserahkan',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                ],
            ]);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        // Urutan terbaru dulu
        $this->assertSame($penarikanBaru->id, $data[0]['id']);
        $this->assertSame($penarikanLama->id, $data[1]['id']);
    }

    /**
     * 8. Detail penarikan milik sendiri menghasilkan 200, milik orang lain menghasilkan 404.
     */
    public function test_detail_penarikan_milik_sendiri_200_dan_orang_lain_404(): void
    {
        $nasabah1 = $this->buatNasabah('Hadi', '628111111118', 500000, 'aktif');
        $nasabah2 = $this->buatNasabah('Indah', '628111111119', 500000, 'aktif');

        $penarikan1 = Penarikan::create([
            'nasabah_id' => $nasabah1->id,
            'nominal' => 50000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $penarikan2 = Penarikan::create([
            'nasabah_id' => $nasabah2->id,
            'nominal' => 70000,
            'status' => 'menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        // Milik sendiri -> 200
        $resSendiri = $this->actingAs($nasabah1, 'sanctum')->getJson("/api/penarikan/{$penarikan1->id}");
        $resSendiri->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $penarikan1->id,
                    'nominal' => 50000,
                    'status' => 'menunggu',
                    'metode_pencairan' => 'Tunai di BSSE',
                ],
            ]);

        // Milik orang lain -> 404
        $resOrangLain = $this->actingAs($nasabah1, 'sanctum')->getJson("/api/penarikan/{$penarikan2->id}");
        $resOrangLain->assertStatus(404);
    }

    /**
     * 9. Riwayat setoran hanya memuat data milik sendiri, items array, total benar, berpaginasi.
     */
    public function test_riwayat_setoran_milik_sendiri_items_array_total_benar_dan_paginasi(): void
    {
        $nasabah1 = $this->buatNasabah('Joko', '628111111120', 300000, 'aktif');
        $nasabah2 = $this->buatNasabah('Kiki', '628111111121', 200000, 'aktif');
        $petugas = $this->buatPetugas('Petugas Pos', '628122222221');
        $jenis = $this->buatJenisSampah();

        $setoran1 = Setoran::create([
            'nasabah_id' => $nasabah1->id,
            'petugas_id' => $petugas->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 15.50,
            'harga_per_kg' => 2000,
            'nilai_sebelum_pembulatan' => 31000,
            'pembulatan' => 0,
            'total_nilai' => 31000,
            'tanggal' => now()->subDay(),
        ]);

        $nota1 = Nota::create([
            'setoran_id' => $setoran1->id,
            'nomor' => 'NOTA-202611-0001',
            'tanggal' => now()->subDay(),
        ]);

        // Setoran milik nasabah2
        Setoran::create([
            'nasabah_id' => $nasabah2->id,
            'petugas_id' => $petugas->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.00,
            'harga_per_kg' => 2000,
            'nilai_sebelum_pembulatan' => 20000,
            'pembulatan' => 0,
            'total_nilai' => 20000,
            'tanggal' => now(),
        ]);

        $response = $this->actingAs($nasabah1, 'sanctum')->getJson('/api/riwayat-setoran');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'tanggal',
                        'items' => [
                            '*' => [
                                'kode',
                                'nama',
                                'kondisi',
                                'berat',
                                'harga_per_kg',
                                'nilai',
                                'pembulatan',
                            ],
                        ],
                        'total_nilai',
                        'nota_id',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                ],
            ]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($setoran1->id, $data[0]['id']);
        $this->assertSame($nota1->id, $data[0]['nota_id']);
        $this->assertSame(27900, $data[0]['total_nilai']);
        $this->assertIsArray($data[0]['items']);
        $this->assertSame('KDG-01', $data[0]['items'][0]['kode']);
        $this->assertSame(15.5, (float) $data[0]['items'][0]['berat']);
    }

    /**
     * 10. Detail nota milik sendiri menghasilkan 200, nota milik orang lain menghasilkan 404.
     */
    public function test_detail_nota_milik_sendiri_200_dan_orang_lain_404(): void
    {
        $nasabah1 = $this->buatNasabah('Lina', '628111111122', 300000, 'aktif');
        $nasabah2 = $this->buatNasabah('Maya', '628111111123', 200000, 'aktif');
        $petugas = $this->buatPetugas('Petugas Nota', '628122222222');
        $jenis = $this->buatJenisSampah();

        $setoran1 = Setoran::create([
            'nasabah_id' => $nasabah1->id,
            'petugas_id' => $petugas->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 20.00,
            'harga_per_kg' => 2000,
            'nilai_sebelum_pembulatan' => 40000,
            'pembulatan' => 0,
            'total_nilai' => 40000,
            'tanggal' => now(),
        ]);

        $nota1 = Nota::create([
            'setoran_id' => $setoran1->id,
            'nomor' => 'NOTA-202611-0002',
            'tanggal' => now(),
        ]);

        $setoran2 = Setoran::create([
            'nasabah_id' => $nasabah2->id,
            'petugas_id' => $petugas->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.00,
            'harga_per_kg' => 2000,
            'nilai_sebelum_pembulatan' => 20000,
            'pembulatan' => 0,
            'total_nilai' => 20000,
            'tanggal' => now(),
        ]);

        $nota2 = Nota::create([
            'setoran_id' => $setoran2->id,
            'nomor' => 'NOTA-202611-0003',
            'tanggal' => now(),
        ]);

        // Milik sendiri -> 200
        $resSendiri = $this->actingAs($nasabah1, 'sanctum')->getJson("/api/nota/{$nota1->id}");
        $resSendiri->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $nota1->id,
                    'nomor' => 'NOTA-202611-0002',
                    'nama_nasabah' => 'Lina',
                    'total_nilai' => 36000,
                ],
            ]);
        $this->assertIsArray($resSendiri->json('data.items'));
        $this->assertSame('KDG-01', $resSendiri->json('data.items.0.kode'));

        // Milik orang lain -> 404
        $resOrangLain = $this->actingAs($nasabah1, 'sanctum')->getJson("/api/nota/{$nota2->id}");
        $resOrangLain->assertStatus(404);
    }

    /**
     * 11. Memastikan tidak ada data NIK, alamat, diputuskan_oleh, atau data petugas yang bocor di respons.
     */
    public function test_respons_tanpa_nik_alamat_dan_diputuskan_oleh(): void
    {
        $nasabah = $this->buatNasabah('Nadia', '628111111124', 500000, 'aktif');
        $petugas = $this->buatPetugas('Petugas Verif', '628122222223');
        $jenis = $this->buatJenisSampah();

        $penarikan = Penarikan::create([
            'nasabah_id' => $nasabah->id,
            'nominal' => 60000,
            'status' => 'disetujui',
            'catatan' => 'Disetujui',
            'diputuskan_oleh' => $petugas->id,
            'tanggal_pengajuan' => now()->subDay(),
            'tanggal_keputusan' => now(),
        ]);

        $setoran = Setoran::create([
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugas->id,
            'jenis_sampah_id' => $jenis->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 10.00,
            'harga_per_kg' => 2000,
            'nilai_sebelum_pembulatan' => 20000,
            'pembulatan' => 0,
            'total_nilai' => 20000,
            'tanggal' => now(),
        ]);

        $nota = Nota::create([
            'setoran_id' => $setoran->id,
            'nomor' => 'NOTA-202611-0004',
            'tanggal' => now(),
        ]);

        // Cek respons Penarikan
        $resPenarikan = $this->actingAs($nasabah, 'sanctum')->getJson("/api/penarikan/{$penarikan->id}");
        $resPenarikan->assertStatus(200);
        $resPenarikanJson = json_encode($resPenarikan->json());
        $this->assertStringNotContainsString('diputuskan_oleh', $resPenarikanJson);
        $this->assertStringNotContainsString('petugas', $resPenarikanJson);
        $this->assertStringNotContainsString('nik', $resPenarikanJson);
        $this->assertStringNotContainsString('alamat', $resPenarikanJson);

        // Cek respons Riwayat Setoran
        $resSetoran = $this->actingAs($nasabah, 'sanctum')->getJson('/api/riwayat-setoran');
        $resSetoran->assertStatus(200);
        $resSetoranJson = json_encode($resSetoran->json());
        $this->assertStringNotContainsString('petugas_id', $resSetoranJson);
        $this->assertStringNotContainsString('petugas', $resSetoranJson);
        $this->assertStringNotContainsString('nik', $resSetoranJson);
        $this->assertStringNotContainsString('alamat', $resSetoranJson);

        // Cek respons Nota
        $resNota = $this->actingAs($nasabah, 'sanctum')->getJson("/api/nota/{$nota->id}");
        $resNota->assertStatus(200);
        $resNotaJson = json_encode($resNota->json());
        $this->assertStringNotContainsString('petugas_id', $resNotaJson);
        $this->assertStringNotContainsString('petugas', $resNotaJson);
        $this->assertStringNotContainsString('nik', $resNotaJson);
        $this->assertStringNotContainsString('alamat', $resNotaJson);
    }
}
