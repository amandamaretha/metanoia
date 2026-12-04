<?php

namespace Tests\Feature;

use App\Models\Nasabah;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilPengelolaTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $pengelola;

    protected Petugas $bendahara;

    protected Petugas $ketua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Awal',
            'no_telp' => '6281200002001',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();

        $this->bendahara = new Petugas([
            'nama' => 'Bendahara Awal',
            'no_telp' => '6281200002002',
            'password' => 'secret123',
        ]);
        $this->bendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->ketua = new Petugas([
            'nama' => 'Ketua Awal',
            'no_telp' => '6281200002003',
            'password' => 'secret123',
        ]);
        $this->ketua->forceFill(['jabatan' => 'ketua'])->save();
    }

    public function test_unggah_foto_profil_pengelola_simpan_hapus_lama_dan_tampil_di_sidebar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pengelola, 'petugas');

        $fotoPertama = UploadedFile::fake()->image('pertama.jpg', 200, 200);
        $res1 = $this->postJson(route('pengelola.profil.foto'), [
            'foto' => $fotoPertama,
        ]);

        $res1->assertOk()->assertJson(['success' => true]);
        $this->pengelola->refresh();
        $pathPertama = $this->pengelola->foto;
        $this->assertNotNull($pathPertama);
        $this->assertStringStartsWith('foto-petugas/', $pathPertama);
        Storage::disk('public')->assertExists($pathPertama);

        $fotoKedua = UploadedFile::fake()->image('kedua.png', 200, 200);
        $res2 = $this->postJson(route('pengelola.profil.foto'), [
            'foto' => $fotoKedua,
        ]);

        $res2->assertOk()->assertJson(['success' => true]);
        $this->pengelola->refresh();
        $pathKedua = $this->pengelola->foto;
        $this->assertNotSame($pathPertama, $pathKedua);
        Storage::disk('public')->assertMissing($pathPertama);
        Storage::disk('public')->assertExists($pathKedua);

        $expectedUrl = asset('storage/'.$pathKedua);
        $this->get(route('pengelola.dashboard'))->assertOk()->assertSee($expectedUrl, false);
        $this->get(route('pengelola.pengaturan'))->assertOk()->assertSee($expectedUrl, false);

        // Hanya pemilik akun yang berubah; akun lain tetap
        $this->bendahara->refresh();
        $this->assertNull($this->bendahara->foto);
    }

    public function test_avatar_cadangan_dicebear_stabil_berdasarkan_id_saat_nama_diubah_semua_role(): void
    {
        foreach ([
            [$this->pengelola, 'pengelola.dashboard'],
            [$this->bendahara, 'bendahara.dashboard'],
            [$this->ketua, 'ketua.dashboard'],
        ] as [$petugas, $routeName]) {
            $this->actingAs($petugas, 'petugas');
            $expectedSeed = 'https://api.dicebear.com/7.x/avataaars/svg?seed='.$petugas->id.'&backgroundColor=1f2937';

            $this->get(route($routeName))->assertOk()->assertSee(e($expectedSeed), false);

            $petugas->nama = 'Nama Baru '.$petugas->id;
            $petugas->save();

            $this->get(route($routeName))->assertOk()->assertSee(e($expectedSeed), false);
        }
    }

    public function test_pengelola_ubah_nama_dan_telepon_normalisasi_validasi_dan_login(): void
    {
        $this->actingAs($this->pengelola, 'petugas');

        // Nama kosong ditolak
        $this->postJson(route('pengaturan.profil.update'), [
            'nama' => '',
            'telepon' => '081277778888',
        ])->assertStatus(422);

        // Telepon < 9 digit ditolak
        $this->postJson(route('pengaturan.profil.update'), [
            'nama' => 'Nama Valid',
            'telepon' => '08123456',
        ])->assertStatus(422);

        // Telepon > 15 digit ditolak
        $this->postJson(route('pengaturan.profil.update'), [
            'nama' => 'Nama Valid',
            'telepon' => '0812345678901234',
        ])->assertStatus(422);

        // Telepon duplikat dengan petugas lain atau nasabah ditolak
        $this->postJson(route('pengaturan.profil.update'), [
            'nama' => 'Nama Valid',
            'telepon' => '081200002002',
        ])->assertStatus(422);

        Nasabah::create([
            'nama' => 'Nasabah Pembanding',
            'nik' => '3201010101018002',
            'alamat' => 'Jl. Contoh',
            'no_telp' => '6281399990000',
            'password' => 'secret123',
        ]);

        $this->postJson(route('pengaturan.profil.update'), [
            'nama' => 'Nama Valid',
            'telepon' => '081399990000',
        ])->assertStatus(422);

        // Sukses ubah nama & telepon
        $resOk = $this->postJson(route('pengaturan.profil.update'), [
            'nama' => 'Pengelola Baru Teruji',
            'telepon' => '081277778888',
        ]);

        $resOk->assertOk()->assertJson(['success' => true]);

        $this->pengelola->refresh();
        $this->assertSame('Pengelola Baru Teruji', $this->pengelola->nama);
        $this->assertSame('6281277778888', $this->pengelola->no_telp);

        // Login dengan 08... berhasil
        auth('petugas')->logout();
        $this->post(route('login.attempt', ['role' => 'petugas']), [
            'telepon' => '081277778888',
            'password' => 'secret123',
        ])->assertRedirect(route('pengelola.dashboard'));
        $this->assertAuthenticatedAs($this->pengelola, 'petugas');

        // Login dengan 62... berhasil
        auth('petugas')->logout();
        $this->post(route('login.attempt', ['role' => 'petugas']), [
            'telepon' => '6281277778888',
            'password' => 'secret123',
        ])->assertRedirect(route('pengelola.dashboard'));
        $this->assertAuthenticatedAs($this->pengelola, 'petugas');
    }
}
