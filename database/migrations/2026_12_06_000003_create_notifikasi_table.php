<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 4: notifikasi update status laundry untuk pelanggan.
 *
 * Sengaja bernama `notifikasi` (bukan `notifications`) supaya tidak bentrok dengan
 * tabel bawaan Laravel (trait Notifiable) yang skemanya berbeda (uuid, type, data, read_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Pesanan terkait (opsional); bila pesanan dihapus, notifikasi tetap ada sebagai riwayat.
            $table->unsignedInteger('pelanggan_id')->nullable();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
