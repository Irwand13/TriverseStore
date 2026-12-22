<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Week 12: kolom gambar boleh kosong, produk dari API tidak
// wajib membawa file. Upload user kini disimpan di disk
// public dan path-nya dicatat di kolom ini.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('gambar')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('gambar')->nullable(false)->change();
        });
    }
};
