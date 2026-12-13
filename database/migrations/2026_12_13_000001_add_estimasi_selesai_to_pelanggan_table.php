<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prioritas pengerjaan: kolom `estimasi_selesai` (deadline) per pesanan.
 * Waktu masuk pesanan = `created_at` (sudah ada). Durasi: express +3 jam, kiloan +2 hari, satuan +3 hari.
 * Pesanan lama otomatis diisi dari created_at + durasi layanannya.
 */
return new class extends Migration
{
    // Salinan sengaja (bukan memakai konstanta model) agar migrasi ini tetap stabil walau model berubah.
    private const DURASI_JAM = [
        'laundry express' => 3,
        'laundry kiloan'  => 48,
        'laundry satuan'  => 72,
    ];

    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->timestamp('estimasi_selesai')->nullable()->after('status_cucian')->index();
        });

        // Backfill pesanan lama: created_at + durasi layanan (layanan tak dikenal dianggap kiloan).
        DB::table('pelanggan')->whereNull('estimasi_selesai')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                $mulai = $r->created_at ? Carbon::parse($r->created_at) : Carbon::now();
                $jam   = self::DURASI_JAM[$r->jenis_laundry] ?? self::DURASI_JAM['laundry kiloan'];

                DB::table('pelanggan')->where('pelanggan_id', $r->pelanggan_id)
                    ->update(['estimasi_selesai' => $mulai->copy()->addHours($jam)->format('Y-m-d H:i:s')]);
            }
        }, 'pelanggan_id');
    }

    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropIndex(['estimasi_selesai']);
            $table->dropColumn('estimasi_selesai');
        });
    }
};
