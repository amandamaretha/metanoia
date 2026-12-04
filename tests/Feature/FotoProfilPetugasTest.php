<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoProfilPetugasTest extends TestCase
{
    use RefreshDatabase;

    protected Petugas $bendahara;

    protected Petugas $ketua;

    protected Petugas $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->bendahara = new Petugas([
            'nama' => 'Bendahara Foto',
            'no_telp' => '6281244440001',
            'password' => 'secret123',
        ]);
        $this->bendahara->forceFill(['jabatan' => 'bendahara'])->save();

        $this->ketua = new Petugas([
            'nama' => 'Ketua Foto',
            'no_telp' => '6281244440002',
            'password' => 'secret123',
        ]);
        $this->ketua->forceFill(['jabatan' => 'ketua'])->save();

        $this->pengelola = new Petugas([
            'nama' => 'Pengelola Foto',
            'no_telp' => '6281244440003',
            'password' => 'secret123',
        ]);
        $this->pengelola->forceFill(['jabatan' => 'pengelola'])->save();
    }

    public function test_unggah_foto_profil_bendahara_valid_tampil_di_sidebar_dan_hapus_file_lama(): void
    {
        $this->actingAs($this->bendahara, 'petugas');

        $this->get(route('bendahara.pengaturan'))
            ->assertOk()
            ->assertSee('api.dicebear.com')
            ->assertSee(route('bendahara.profil.foto'), false)
            ->assertSee('onclick="pilihFotoProfil()"', false);

        $foto1 = UploadedFile::fake()->image('avatar1.jpg', 200, 200);
        $res1 = $this->post(route('bendahara.profil.foto'), ['foto' => $foto1]);
        $res1->assertRedirect(route('bendahara.pengaturan'));

        $this->bendahara->refresh();
        $path1 = $this->bendahara->foto;
        $this->assertNotNull($path1);
        $this->assertStringStartsWith('foto-petugas/', $path1);
        Storage::disk('public')->assertExists($path1);

        // Foto baru tampil di sidebar halaman Bendahara
        $this->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('storage/'.$path1);
        $this->get(route('bendahara.riwayat'))
            ->assertOk()
            ->assertSee('storage/'.$path1);

        // Unggah kedua menghapus file lama
        $foto2 = UploadedFile::fake()->image('avatar2.png', 200, 200);
        $this->post(route('bendahara.profil.foto'), ['foto' => $foto2])
            ->assertRedirect(route('bendahara.pengaturan'));

        $this->bendahara->refresh();
        $path2 = $this->bendahara->foto;
        $this->assertNotSame($path1, $path2);
        Storage::disk('public')->assertMissing($path1);
        Storage::disk('public')->assertExists($path2);
    }

    public function test_unggah_foto_profil_ketua_valid_dan_tampil_di_sidebar(): void
    {
        $this->actingAs($this->ketua, 'petugas');

        $this->get(route('ketua.pengaturan'))
            ->assertOk()
            ->assertSee(route('ketua.profil.foto'), false)
            ->assertSee('onclick="pilihFotoProfil()"', false);

        $foto = UploadedFile::fake()->image('ketua.webp', 200, 200);
        $res = $this->postJson(route('ketua.profil.foto'), ['foto' => $foto]);
        $res->assertOk()->assertJson(['success' => true]);

        $this->ketua->refresh();
        $this->assertNotNull($this->ketua->foto);
        $this->assertStringStartsWith('foto-petugas/', $this->ketua->foto);
        Storage::disk('public')->assertExists($this->ketua->foto);

        $this->get(route('ketua.dashboard'))
            ->assertOk()
            ->assertSee('storage/'.$this->ketua->foto);
        $this->get(route('ketua.pengajuan-penarikan'))
            ->assertOk()
            ->assertSee('storage/'.$this->ketua->foto);
        $this->get(route('ketua.data-petugas'))
            ->assertOk()
            ->assertSee('storage/'.$this->ketua->foto);
        $this->get(route('ketua.laporan'))
            ->assertOk()
            ->assertSee('storage/'.$this->ketua->foto);
        $this->get(route('ketua.pengaturan'))
            ->assertOk()
            ->assertSee('storage/'.$this->ketua->foto);
    }

    public function test_validasi_tipe_dan_ukuran_foto_profil(): void
    {
        $this->actingAs($this->bendahara, 'petugas');

        $invalidType = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->from(route('bendahara.pengaturan'))
            ->post(route('bendahara.profil.foto'), ['foto' => $invalidType])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHasErrors('foto');

        $tooLarge = UploadedFile::fake()->image('besar.jpg')->size(2049);
        $this->from(route('bendahara.pengaturan'))
            ->post(route('bendahara.profil.foto'), ['foto' => $tooLarge])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHasErrors('foto');

        $this->assertNull($this->bendahara->fresh()->foto);
    }

    public function test_pengguna_tidak_dapat_mengubah_foto_orang_lain(): void
    {
        $this->actingAs($this->bendahara, 'petugas');

        // Coba kirim petugas_id milik Ketua -> yang berubah hanya Bendahara yang login, Ketua tetap null
        $foto = UploadedFile::fake()->image('bendahara.jpg', 100, 100);
        $this->post(route('bendahara.profil.foto'), [
            'foto' => $foto,
            'petugas_id' => $this->ketua->id,
            'id' => $this->ketua->id,
        ])->assertRedirect(route('bendahara.pengaturan'));

        $this->assertNull($this->ketua->fresh()->foto);
        $this->assertNotNull($this->bendahara->fresh()->foto);

        // Bendahara tidak boleh hit endpoint Ketua (403)
        $this->post(route('ketua.profil.foto'), [
            'foto' => UploadedFile::fake()->image('hack.jpg', 100, 100),
        ])->assertStatus(403);

        // Ketua tidak boleh hit endpoint Bendahara (403)
        $this->actingAs($this->ketua, 'petugas')
            ->post(route('bendahara.profil.foto'), [
                'foto' => UploadedFile::fake()->image('hack2.jpg', 100, 100),
            ])->assertStatus(403);
    }
}
