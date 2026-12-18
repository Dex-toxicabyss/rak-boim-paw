<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('layanan', function (Blueprint $table): void {
            $table->id('id_layanan');
            $table->string('nama_layanan', 100);
            $table->string('kategori', 50); // kiloan, express, satuan
            $table->string('satuan', 30);   // kg, pcs, m, trip
            $table->decimal('tarif_aktif', 12, 2);
            $table->decimal('minimal_jumlah', 8, 2)->default(1.00);
            $table->integer('durasi_jam')->default(24);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan');
    }
};
