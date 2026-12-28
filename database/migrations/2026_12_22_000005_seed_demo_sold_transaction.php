<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Dua akun awal (penjual + pembeli) dengan satu transaksi rekber
// yang sudah Selesai. Listingnya berstatus Terjual sehingga tidak
// tampil di katalog/market, tapi riwayat transaksinya tetap ada
// di halaman Transaksi kedua akun dan panel admin.
return new class extends Migration
{
    public function up(): void
    {
        $penjualId = $this->akun('Triverse Official Store', 'penjual@triversestore.test');
        $pembeliId = $this->akun('Pembeli Triverse', 'pembeli@triversestore.test');

        $productId = DB::table('products')->where('kode', 'SOLD1')->value('id');
        if (! $productId) {
            $productId = DB::table('products')->insertGetId([
                'user_id' => $penjualId,
                'kode' => 'SOLD1',
                'judul' => 'Akun Valorant Immortal — 24 Skin Premium',
                'game' => 'Valorant',
                'kategori' => 'FPS',
                'seller_nama' => 'Triverse Official Store',
                'seller_rating' => 5.0,
                'seller_penjualan' => 1,
                'seller_kota' => 'Malang',
                'harga' => 650000,
                'diskon' => 0,
                'status' => 'Terjual',
                'gambar' => null,
                'deskripsi_singkat' => 'Sudah terjual lewat rekber TriverseStore.',
                'deskripsi' => 'Akun Valorant rank Immortal dengan 24 skin premium. Transaksi selesai lewat escrow admin.',
                'platform' => 'PC',
                'level' => 'Immortal 2',
                'item_unggulan' => 'Skin Vandal Champions',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(1),
            ]);
        }

        if (! DB::table('transactions')->where('kode', 'TRX-2026-0001')->exists()) {
            DB::table('transactions')->insert([
                'kode' => 'TRX-2026-0001',
                'product_id' => $productId,
                'buyer_id' => $pembeliId,
                'seller_id' => $penjualId,
                'harga' => 650000,
                'status' => 'Selesai',
                'catatan_admin' => 'Dana diteruskan ke penjual sesudah pembeli mengonfirmasi akun diterima.',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(1),
            ]);
        }
    }

    private function akun(string $name, string $email): int
    {
        $id = DB::table('users')->where('email', $email)->value('id');
        if ($id) {
            return $id;
        }

        return DB::table('users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);
    }

    public function down(): void
    {
        DB::table('transactions')->where('kode', 'TRX-2026-0001')->delete();
        DB::table('products')->where('kode', 'SOLD1')->delete();
    }
};
