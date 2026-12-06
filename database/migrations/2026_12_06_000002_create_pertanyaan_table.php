<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pertanyaan dari form "Hubungi kami" di landing page (sebelumnya tidak disimpan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 255);
            $table->text('pertanyaan');
            $table->string('status', 20)->default('baru')->index(); // baru | dibalas
            $table->timestamp('dibalas_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertanyaan');
    }
};
