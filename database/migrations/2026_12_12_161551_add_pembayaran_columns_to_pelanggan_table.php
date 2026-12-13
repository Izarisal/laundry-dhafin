<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('metode_bayar', 30)->nullable()->after('status_bayar');
            $table->string('bukti_bayar')->nullable()->after('metode_bayar');
            $table->string('catatan_bayar')->nullable()->after('bukti_bayar');
            $table->timestamp('dibayar_at')->nullable()->after('catatan_bayar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['metode_bayar', 'bukti_bayar', 'catatan_bayar', 'dibayar_at']);
        });
    }
};
