<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bukti pengantaran laundry (foto yang diunggah petugas antar-jemput).
 * Hanya menambah kolom nullable; data pesanan lama tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('bukti_antar')->nullable()->after('dibayar_at');
            $table->timestamp('bukti_antar_at')->nullable()->after('bukti_antar');
            $table->unsignedBigInteger('bukti_antar_oleh')->nullable()->after('bukti_antar_at'); // users.id pengunggah
        });
    }

    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['bukti_antar', 'bukti_antar_at', 'bukti_antar_oleh']);
        });
    }
};
