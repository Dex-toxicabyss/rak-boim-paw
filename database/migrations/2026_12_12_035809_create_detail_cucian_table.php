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
        Schema::create('detail_cucian', function (Blueprint $table) {
            $table->id('id_detail_cucian');
            $table->foreignId('id_cucian')->constrained('cucian', 'id_cucian')->cascadeOnDelete();
            $table->foreignId('id_layanan')->constrained('layanan', 'id_layanan')->restrictOnDelete();
            $table->decimal('jumlah', 8, 2);
            $table->decimal('tarif_saat_transaksi', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_cucian');
    }
};
