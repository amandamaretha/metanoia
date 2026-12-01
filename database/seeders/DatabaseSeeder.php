<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Dikosongkan dari data uji agar produksi/serah terima bersih.
     */
    public function run(): void
    {
        // Gunakan: php artisan db:seed --class=AkunAwalSeeder
    }
}
