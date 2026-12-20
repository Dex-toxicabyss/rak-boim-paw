<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatan_rak', function (Blueprint $table) {
            $table->id('id_penempatan');
            $table->unsignedBigInteger('id_cucian');
            $table->foreignId('id_rak')->constrained('rak', 'id_rak')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->decimal('berat_kg', 8, 2);
            $table->timestamp('masuk_rak_pada')->useCurrent();
            $table->timestamp('keluar_rak_pada')->nullable();
            $table->timestamps();

            $table->index(['id_cucian', 'keluar_rak_pada']);
            $table->index(['id_rak', 'keluar_rak_pada']);
            $table->index('masuk_rak_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_rak');
    }
};
