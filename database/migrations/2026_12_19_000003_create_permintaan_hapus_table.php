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
        Schema::create('permintaan_hapus', function (Blueprint $table) {
            $table->id('id_permintaan');
            $table->foreignId('id_cucian')->constrained('cucian', 'id_cucian')->cascadeOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->text('alasan_pengajuan');
            $table->string('status_verifikasi', 30)->default('menunggu');
            $table->timestamp('diajukan_pada')->useCurrent();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permintaan_hapus');
    }
};
