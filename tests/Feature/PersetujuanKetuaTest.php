<?php

namespace Tests\Feature;

use App\Models\Nasabah;
use App\Models\Penarikan;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanKetuaTest extends TestCase
{
    use RefreshDatabase;

    public function test_persetujuan_ketua_sekali_potong_saldo_dan_badge_hilang_di_sesi_baru(): void
    {
        $ketua = new Petugas([
            'nama' => 'Ketua Uji',
            'no_telp' => '6281200003001',
            'password' => 'secret123',
        ]);
        $ketua->forceFill(['jabatan' => 'ketua'])->save();

        $nasabah = Nasabah::create([
            'nama' => 'Nasabah Penarikan',
            'nik' => '3201010101018003',
            'alamat' => 'Jl. Penarikan No. 1',
            'no_telp' => '6281300008003',
            'password' => 'secret123',
        ]);
        $nasabah->forceFill([
            'status' => 'aktif',
            'saldo' => 250000,
        ]);
        $nasabah->created_at = now()->subMonths(7);
        $nasabah->save();

        $penarikan = Penarikan::create([
            'nasabah_id' => $nasabah->id,
            'tanggal_pengajuan' => now('Asia/Jakarta')->toDateString(),
            'nominal' => 100000,
            'metode' => 'transfer',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'status' => 'menunggu',
        ]);

        // Setujui sebagai Ketua
        $this->actingAs($ketua, 'petugas');
        $this->get(route('ketua.dashboard'))
            ->assertOk()
            ->assertViewHas('jumlahPengajuanMenunggu', 1);

        $this->post(route('ketua.pengajuan-penarikan.setujui', $penarikan))
            ->assertRedirect(route('ketua.pengajuan-penarikan'));

        // Setujui kedua kali tidak memotong saldo lagi
        $this->post(route('ketua.pengajuan-penarikan.setujui', $penarikan))
            ->assertRedirect(route('ketua.pengajuan-penarikan'));

        $nasabah->refresh();
        $penarikan->refresh();
        $this->assertSame(150000, $nasabah->saldo);
        $this->assertSame('disetujui', $penarikan->status);

        // Sesi baru Ketua -> badge 0 dan pengajuan hilang dari daftar menunggu
        auth('petugas')->logout();
        $this->post(route('login.attempt', ['role' => 'petugas']), [
            'telepon' => '6281200003001',
            'password' => 'secret123',
        ])->assertRedirect(route('ketua.dashboard'));

        $resDash = $this->get(route('ketua.dashboard'))->assertOk();
        $resDash->assertViewHas('jumlahPengajuanMenunggu', 0);

        $resPengajuan = $this->get(route('ketua.pengajuan-penarikan', ['status' => 'menunggu']))->assertOk();
        $ringkasan = $resPengajuan->viewData('ringkasan');
        $pengajuanList = $resPengajuan->viewData('pengajuanList');
        $this->assertSame(0, $ringkasan['menunggu']);
        $this->assertCount(0, $pengajuanList);
    }
}
