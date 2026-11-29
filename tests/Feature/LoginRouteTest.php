<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRouteTest extends TestCase
{
    use RefreshDatabase;
    public function test_halaman_login_utama_berhasil_dibuka(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('login.show', config('metanoia.portals.petugas')));
        $response->assertSee(route('login.show', config('metanoia.portals.nasabah')));
    }

    public function test_halaman_login_role_petugas_berhasil_dibuka(): void
    {
        $response = $this->get(route('login.show', config('metanoia.portals.petugas')));

        $response->assertStatus(200);
        $response->assertSee(config('metanoia.portal_labels.petugas'));
        $response->assertSee(route('login.attempt', config('metanoia.portals.petugas')));
    }

    public function test_halaman_login_role_nasabah_berhasil_dibuka(): void
    {
        $response = $this->get(route('login.show', config('metanoia.portals.nasabah')));

        $response->assertStatus(200);
        $response->assertSee(config('metanoia.portal_labels.nasabah'));
        $response->assertSee(route('login.attempt', config('metanoia.portals.nasabah')));
    }

    public function test_role_tidak_dikenal_menghasilkan_404(): void
    {
        $response = $this->get('/login/role-tak-dikenal');

        $response->assertStatus(404);
    }

    public function test_role_lama_pengelola_dan_bendahara_menghasilkan_404(): void
    {
        $this->get('/login/pengelola')->assertStatus(404);
        $this->get('/login/bendahara')->assertStatus(404);
    }

    public function test_post_login_petugas_tanpa_data_menghasilkan_error_validasi(): void
    {
        $response = $this->post(route('login.attempt', config('metanoia.portals.petugas')), []);

        $response->assertSessionHasErrors(['telepon', 'password']);
    }

    public function test_post_login_nasabah_tanpa_data_menghasilkan_error_validasi(): void
    {
        $response = $this->post(route('login.attempt', config('metanoia.portals.nasabah')), []);

        $response->assertSessionHasErrors(['telepon', 'password']);
    }

    public function test_login_ketua_mendarat_di_dashboard_ketua(): void
    {
        $ketua = new Petugas([
            'nama' => 'Ketua Test',
            'no_telp' => '6281200000003',
            'password' => 'secret123',
        ]);
        $ketua->jabatan = 'ketua';
        $ketua->save();

        $response = $this->post(route('login.attempt', 'petugas'), [
            'telepon' => '6281200000003',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('ketua.dashboard'));
        $this->assertAuthenticatedAs($ketua, 'petugas');

        $this->actingAs($ketua, 'petugas')
            ->get(route('ketua.dashboard'))
            ->assertStatus(200);
    }

    public function test_login_bendahara_mendarat_di_dashboard_bendahara(): void
    {
        $bendahara = new Petugas([
            'nama' => 'Bendahara Test',
            'no_telp' => '6281200000002',
            'password' => 'secret123',
        ]);
        $bendahara->jabatan = 'bendahara';
        $bendahara->save();

        $response = $this->post(route('login.attempt', 'petugas'), [
            'telepon' => '6281200000002',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('bendahara.dashboard'));
        $this->assertAuthenticatedAs($bendahara, 'petugas');

        $this->actingAs($bendahara, 'petugas')
            ->get(route('bendahara.dashboard'))
            ->assertStatus(200);
    }

    public function test_login_pengelola_mendarat_di_dashboard_pengelola(): void
    {
        $pengelola = new Petugas([
            'nama' => 'Pengelola Test',
            'no_telp' => '6281200000001',
            'password' => 'secret123',
        ]);
        $pengelola->jabatan = 'pengelola';
        $pengelola->save();

        $response = $this->post(route('login.attempt', 'petugas'), [
            'telepon' => '6281200000001',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('pengelola.dashboard'));
        $this->assertAuthenticatedAs($pengelola, 'petugas');
    }

    public function test_halaman_petugas_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get(route('ketua.dashboard'))->assertRedirect(route('login.show', ['role' => 'petugas']));
        $this->get(route('bendahara.dashboard'))->assertRedirect(route('login.show', ['role' => 'petugas']));
        $this->get(route('pengelola.dashboard'))->assertRedirect(route('login.show', ['role' => 'petugas']));
    }

    public function test_petugas_dengan_jabatan_salah_ditolak(): void
    {
        $bendahara = new Petugas([
            'nama' => 'Bendahara Test',
            'no_telp' => '6281200000002',
            'password' => 'secret123',
        ]);
        $bendahara->jabatan = 'bendahara';
        $bendahara->save();

        $this->actingAs($bendahara, 'petugas')
            ->get(route('ketua.dashboard'))
            ->assertStatus(403);

        $ketua = new Petugas([
            'nama' => 'Ketua Test',
            'no_telp' => '6281200000003',
            'password' => 'secret123',
        ]);
        $ketua->jabatan = 'ketua';
        $ketua->save();

        $this->actingAs($ketua, 'petugas')
            ->get(route('bendahara.dashboard'))
            ->assertStatus(403);
    }

    public function test_logout_kembali_ke_halaman_login(): void
    {
        $ketua = new Petugas([
            'nama' => 'Ketua Test',
            'no_telp' => '6281200000003',
            'password' => 'secret123',
        ]);
        $ketua->jabatan = 'ketua';
        $ketua->save();

        $response = $this->actingAs($ketua, 'petugas')->post(route('logout'));
        $response->assertRedirect('/');
        $this->assertGuest('petugas');
    }
}
