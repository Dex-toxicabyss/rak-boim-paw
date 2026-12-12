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
        Schema::create('cucian', function (Blueprint $table) {
            $table->id('id_cucian');
            $table->string('no_nota', 50)->unique();
            $table->string('kode_lacak', 50)->unique();
            $table->string('nama_pelangggan', 100);
            $table->foreignId('diterima_oleh')->constrained('users');
            $table->timestamp('tanggal_masuk')->useCurrent();
            $table->string('status_cucian', 30)->default('diproses');
            $table->string('status_bayar', 30)->default('belum_lunas');
            $table->decimal('jumlah_bayar', 12, 2)->default(0);
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamp('waktu_diambil')->nullable();
            $table->timestamp('dihapus_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cucian');
    }
};
