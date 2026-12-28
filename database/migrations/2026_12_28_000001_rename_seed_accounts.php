<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Nama akun awal diganti nama toko/pengguna yang wajar untuk tampilan publik.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('name', 'Penjual Demo')->update(['name' => 'Triverse Official Store']);
            DB::table('users')->where('name', 'Pembeli Demo')->update(['name' => 'Pembeli Triverse']);
            DB::table('users')->where('name', 'Demo User')->update(['name' => 'Pengguna Triverse']);
        }
        if (Schema::hasTable('transactions')) {
            DB::table('transactions')->where('kode', 'TRX-DEMO-SOLD')->update(['kode' => 'TRX-2026-0001']);
        }
        if (Schema::hasTable('products')) {
            DB::table('products')->where('seller_nama', 'Penjual Demo')->update(['seller_nama' => 'Triverse Official Store']);
        }
    }

    public function down(): void
    {
        // Nama tampilan tidak dikembalikan.
    }
};
