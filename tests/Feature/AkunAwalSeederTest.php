<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Database\Seeders\AkunAwalSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AkunAwalSeederTest extends TestCase
{
    use RefreshDatabase;

    private array $envKeys = [
        'AKUN_KETUA_NAMA',
        'AKUN_KETUA_TELP',
        'AKUN_KETUA_PASSWORD',
        'AKUN_BENDAHARA_NAMA',
        'AKUN_BENDAHARA_TELP',
        'AKUN_BENDAHARA_PASSWORD',
        'AKUN_PENGELOLA_NAMA',
        'AKUN_PENGELOLA_TELP',
        'AKUN_PENGELOLA_PASSWORD',
    ];

    protected function tearDown(): void
    {
        foreach ($this->envKeys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    public function test_akun_awal_seeder_berhenti_jika_env_kosong(): void
    {
        $seeder = new AkunAwalSeeder;

        $this->expectException(RuntimeException::class);
        $seeder->run();
    }

    public function test_akun_awal_seeder_hanya_membuat_3_petugas_dari_env_tanpa_data_uji(): void
    {
        $this->setEnv('AKUN_KETUA_NAMA', 'Ketua Produksi');
        $this->setEnv('AKUN_KETUA_TELP', '081200001001');
        $this->setEnv('AKUN_KETUA_PASSWORD', 'SandiKetua#99');

        $this->setEnv('AKUN_BENDAHARA_NAMA', 'Bendahara Produksi');
        $this->setEnv('AKUN_BENDAHARA_TELP', '081200001002');
        $this->setEnv('AKUN_BENDAHARA_PASSWORD', 'SandiBendahara#99');

        $this->setEnv('AKUN_PENGELOLA_NAMA', 'Pengelola Produksi');
        $this->setEnv('AKUN_PENGELOLA_TELP', '081200001003');
        $this->setEnv('AKUN_PENGELOLA_PASSWORD', 'SandiPengelola#99');

        $seeder = new AkunAwalSeeder;
        $seeder->run();

        // Idempotent: dijalankan 2x tetap 3 petugas
        $seeder->run();

        $this->assertDatabaseCount('petugas', 3);
        $this->assertDatabaseCount('nasabah', 0);
        $this->assertDatabaseCount('jenis_sampah', 0);
        $this->assertDatabaseCount('harga_sampah', 0);
        $this->assertDatabaseCount('setoran', 0);
        $this->assertDatabaseCount('penarikan', 0);
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('transaksi_keuangan', 0);

        $ketua = Petugas::where('jabatan', 'ketua')->firstOrFail();
        $this->assertSame('Ketua Produksi', $ketua->nama);
        $this->assertSame('6281200001001', $ketua->no_telp);
        $this->assertTrue(Hash::check('SandiKetua#99', $ketua->password));

        $bendahara = Petugas::where('jabatan', 'bendahara')->firstOrFail();
        $this->assertSame('Bendahara Produksi', $bendahara->nama);
        $this->assertSame('6281200001002', $bendahara->no_telp);
        $this->assertTrue(Hash::check('SandiBendahara#99', $bendahara->password));

        $pengelola = Petugas::where('jabatan', 'pengelola')->firstOrFail();
        $this->assertSame('Pengelola Produksi', $pengelola->nama);
        $this->assertSame('6281200001003', $pengelola->no_telp);
        $this->assertTrue(Hash::check('SandiPengelola#99', $pengelola->password));
    }

    public function test_database_seeder_tidak_memanggil_data_uji_seeder_dan_dokumen_serah_terima_lengkap(): void
    {
        $dbSeederContent = file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        $this->assertStringNotContainsString('DataUjiSeeder', $dbSeederContent);

        (new DatabaseSeeder)->run();
        $this->assertDatabaseCount('petugas', 0);
        $this->assertDatabaseCount('nasabah', 0);

        $docPath = base_path('docs/serah-terima-database.md');
        $this->assertFileExists($docPath);
        $docContent = file_get_contents($docPath);
        $this->assertStringContainsString('DB_CONNECTION=mysql', $docContent);
        $this->assertStringContainsString('php artisan migrate --force', $docContent);
        $this->assertStringContainsString('db:seed --class=AkunAwalSeeder', $docContent);
        $this->assertStringContainsString('php artisan storage:link', $docContent);
        $this->assertStringContainsString('Detail Sampah', $docContent);
    }
}
