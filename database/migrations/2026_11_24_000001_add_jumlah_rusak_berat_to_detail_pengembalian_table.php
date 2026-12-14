<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `jumlah_rusak` tetap berarti rusak ringan; rusak berat dicatat terpisah
     * supaya denda bisa memakai aturan `kerusakan_berat`.
     */
    public function up(): void
    {
        Schema::table('detail_pengembalian', function (Blueprint $table) {
            $table->integer('jumlah_rusak_berat')->default(0)->after('jumlah_rusak');
        });
    }

    public function down(): void
    {
        Schema::table('detail_pengembalian', function (Blueprint $table) {
            $table->dropColumn('jumlah_rusak_berat');
        });
    }
};
