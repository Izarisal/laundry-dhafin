<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 2 (portal pelanggan):
 *  - status cucian: 3 nilai lama -> 5 tahap (Diterima, Dicuci, Disetrika, Siap Diantar/Diambil, Selesai)
 *  - kolom baru: antar_jemput (bool) dan status_bayar (Belum Dibayar / Lunas)
 *
 * Pemetaan data lama (arti dipertahankan):
 *   Diproses -> Dicuci | Selesai -> Siap Diantar/Diambil | Sudah Diambil -> Selesai (+ Lunas)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->boolean('antar_jemput')->default(false)->after('alamat');
            $table->string('status_bayar', 20)->default('Belum Dibayar')->after('total_harga');
        });

        // enum -> string agar bisa memuat 5 tahap baru
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('status_cucian', 30)->default('Diterima')->change();
        });

        // Urutan penting: 'Selesai' lama harus dipindah sebelum 'Sudah Diambil' menjadi 'Selesai'.
        DB::table('pelanggan')->where('status_cucian', 'Selesai')->update(['status_cucian' => 'Siap Diantar/Diambil']);
        DB::table('pelanggan')->where('status_cucian', 'Sudah Diambil')->update(['status_cucian' => 'Selesai', 'status_bayar' => 'Lunas']);
        DB::table('pelanggan')->where('status_cucian', 'Diproses')->update(['status_cucian' => 'Dicuci']);
    }

    public function down(): void
    {
        DB::table('pelanggan')->where('status_cucian', 'Selesai')->update(['status_cucian' => 'Sudah Diambil']);
        DB::table('pelanggan')->where('status_cucian', 'Siap Diantar/Diambil')->update(['status_cucian' => 'Selesai']);
        DB::table('pelanggan')->whereIn('status_cucian', ['Diterima', 'Dicuci', 'Disetrika'])->update(['status_cucian' => 'Diproses']);

        Schema::table('pelanggan', function (Blueprint $table) {
            $table->enum('status_cucian', ['Diproses', 'Selesai', 'Sudah Diambil'])->default('Diproses')->change();
        });
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['antar_jemput', 'status_bayar']);
        });
    }
};
