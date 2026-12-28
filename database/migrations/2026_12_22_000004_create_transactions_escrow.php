<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('harga');
            // Menunggu Pembayaran -> Dana Ditahan Admin -> Akun Diserahkan
            // -> Selesai | Sengketa -> Selesai/Refund | Batal
            $table->string('status')->default('Menunggu Pembayaran');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });

        // Admin hanya mengelola dan jadi escrow, tidak jual beli:
 // listing seeder dipindah dari admin ke akun penjual awal.
        $sellerId = DB::table('users')->where('email', 'user@example.com')->value('id');
        if (! $sellerId) {
            $sellerId = DB::table('users')->insertGetId([
                'name' => 'Pengguna Triverse',
                'email' => 'user@example.com',
                'password' => Hash::make('password'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $adminIds = DB::table('users')->where('is_admin', true)->pluck('id');
        DB::table('products')->whereIn('user_id', $adminIds)->update(['user_id' => $sellerId]);
        DB::table('products')->whereNull('user_id')->update(['user_id' => $sellerId]);
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
