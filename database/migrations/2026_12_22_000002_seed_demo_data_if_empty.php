<?php

use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Di Railway database SQLite dibuat ulang tiap deploy dan seeder
// tidak dijalankan otomatis, jadi data demo diisi dari migrasi
// ini kalau tabelnya masih kosong.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('products')->count() === 0) {
            (new ProductSeeder)->run();
        }

        if (DB::table('users')->count() === 0) {
            (new UserSeeder)->run();
        }
    }

    public function down(): void
    {
        //
    }
};
