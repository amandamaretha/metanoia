<?php

namespace Tests\Feature;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\Nota;
use App\Models\Petugas;
use App\Models\Setoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NasabahManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Utama',
            'no_telp' => '6281999999999',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();
    }

    /**
     * Pencarian nama nasabah dengan wildcard LIKE di-escape dengan benar.
     */
    public function test_pencarian_nama_nasabah_dengan_escape_wildcard_like(): void
    {
        Nasabah::create([
            'nama' => 'Budi % Spesial',
            'nik' => '3201012345670005',
            'alamat' => 'Alamat 1',
            'no_telp' => '6281400000005',
            'password' => 'secret123',
        ]);

        Nasabah::create([
            'nama' => 'Budi _ Garis',
            'nik' => '3201012345670006',
            'alamat' => 'Alamat 2',
            'no_telp' => '6281400000006',
            'password' => 'secret123',
        ]);

        Nasabah::create([
            'nama' => 'Budi Biasa',
            'nik' => '3201012345670007',
            'alamat' => 'Alamat 3',
            'no_telp' => '6281400000007',
            'password' => 'secret123',
        ]);

        // Cari 'Budi %': hanya menemukan 'Budi % Spesial'
        $responsePercent = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.nasabah', ['cari' => 'Budi %']));

        $responsePercent->assertStatus(200);
        $responsePercent->assertSee('Budi % Spesial');
        $responsePercent->assertDontSee('Budi Biasa');
        $responsePercent->assertDontSee('Budi _ Garis');

        // Cari 'Budi _': hanya menemukan 'Budi _ Garis'
        $responseUnderscore = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.nasabah', ['cari' => 'Budi _']));

        $responseUnderscore->assertStatus(200);
        $responseUnderscore->assertSee('Budi _ Garis');
        $responseUnderscore->assertDontSee('Budi Biasa');
        $responseUnderscore->assertDontSee('Budi % Spesial');
    }

    /**
     * 5. Hapus nasabah yang memiliki setoran atau mutasi saldo ditolak.
     */
    public function test_hapus_nasabah_bertransaksi_ditolak(): void
    {
        $nasabah = Nasabah::create([
            'nama' => 'Nasabah Transaksi',
            'nik' => '3201012345670008',
            'alamat' => 'Jl. Dahlia',
            'no_telp' => '6281500000008',
            'password' => 'secret123',
        ]);

        $sampah = JenisSampah::create([
            'nama' => 'Kaleng Minuman',
            'kode' => 'KLG-01',
            'kategori' => 'Logam',
        ]);

        $setoran = Setoran::create([
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $this->pengelola->id,
            'jenis_sampah_id' => $sampah->id,
            'kondisi' => 'sudah_dipilah',
            'berat' => 2.0,
            'harga_per_kg' => 12000,
            'total_nilai' => 24000,
            'tanggal' => now(),
        ]);

        // Coba hapus nasabah yang punya setoran
        $response = $this->actingAs($this->pengelola, 'petugas')
            ->delete(route('pengelola.nasabah.destroy', $nasabah->id));

        $response->assertRedirect(route('pengelola.nasabah'));
        $response->assertSessionHas('error');

        // Nasabah tetap ada di database
        $this->assertDatabaseHas('nasabah', ['id' => $nasabah->id]);

        // Nasabah baru tanpa transaksi bisa dihapus
        $nasabahPolos = Nasabah::create([
            'nama' => 'Nasabah Kosong',
            'nik' => '3201012345670009',
            'alamat' => 'Jl. Cempaka',
            'no_telp' => '6281500000009',
            'password' => 'secret123',
        ]);

        $responseHapus = $this->actingAs($this->pengelola, 'petugas')
            ->delete(route('pengelola.nasabah.destroy', $nasabahPolos->id));

        $responseHapus->assertRedirect(route('pengelola.nasabah'));
        $responseHapus->assertSessionHas('success');
        $this->assertDatabaseMissing('nasabah', ['id' => $nasabahPolos->id]);
    }

    /**
     * 6. Saldo tidak bisa diubah lewat form edit nasabah.
     */
    public function test_saldo_tidak_bisa_diubah_lewat_form_edit_nasabah(): void
    {
        $nasabah = Nasabah::create([
            'nama' => 'Nasabah Saldo Aman',
            'nik' => '3201012345670010',
            'alamat' => 'Jl. Flamboyan',
            'no_telp' => '6281600000010',
            'password' => 'secret123',
        ]);
        $nasabah->forceFill(['saldo' => 50000])->save();

        // Kirim perubahan form dengan payload saldo palsu 999.999.999
        $payload = [
            'nama' => 'Nasabah Saldo Aman Terupdate',
            'alamat' => 'Jl. Flamboyan Baru No. 10',
            'no_telp' => '081600000010',
            'status' => 'aktif',
            'saldo' => '999999999', // Usaha manipulasi saldo
        ];

        $response = $this->actingAs($this->pengelola, 'petugas')
            ->put(route('pengelola.nasabah.update', $nasabah->id), $payload);

        $response->assertRedirect(route('pengelola.nasabah'));
        $response->assertSessionHas('success');

        $fresh = $nasabah->fresh();
        $this->assertSame('Nasabah Saldo Aman Terupdate', $fresh->nama);
        $this->assertSame('Jl. Flamboyan Baru No. 10', $fresh->alamat);
        // Saldo tetap 50.000, tidak berubah
        $this->assertSame(50000, $fresh->saldo);
    }

    /**
     * 7. Halaman indeks dan edit nasabah merender data nyata tanpa data tiruan.
     */
    public function test_halaman_nasabah_dan_edit_merender_data_nyata_tanpa_data_dummy(): void
    {
        $nasabah = Nasabah::create([
            'nama' => 'Nasabah Asli Nyata',
            'nik' => '3201012345670099',
            'alamat' => 'Jl. Asli No. 99',
            'no_telp' => '6281900000099',
            'password' => 'secret123',
        ]);
        $nasabah->forceFill(['saldo' => 150000])->save();

        // 1. Indeks nasabah
        $responseIndex = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.nasabah'));

        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('Nasabah Asli Nyata');
        $responseIndex->assertSee('Jl. Asli No. 99');
        $responseIndex->assertSee('Rp 150.000');
        $responseIndex->assertDontSee('Hafidh Tedi Setiawan');
        $responseIndex->assertDontSee('Ujang sueb');
        $responseIndex->assertDontSee('Asep Surahmat');

        // 2. Edit nasabah
        $responseEdit = $this->actingAs($this->pengelola, 'petugas')
            ->get(route('pengelola.nasabah.edit', $nasabah->id));

        $responseEdit->assertStatus(200);
        $responseEdit->assertSee('Nasabah Asli Nyata');
        $responseEdit->assertSee('Jl. Asli No. 99');
        $responseEdit->assertSee('3201012345670099');
        $responseEdit->assertDontSee('Hafidh Tedi Setiawan');
        $responseEdit->assertDontSee('Hafidh2345!');
    }
}
