<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('top_up_orders', function (Blueprint $table) {
            $table->string('paket')->nullable()->after('game');
        });
    }

    public function down(): void
    {
        Schema::table('top_up_orders', function (Blueprint $table) {
            $table->dropColumn('paket');
        });
    }
};
