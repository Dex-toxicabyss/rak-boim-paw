<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rak', function (Blueprint $table): void {
            $table->id('id_rak');
            $table->string('kode_rak', 30)->unique();
            $table->string('nama_rak', 100);
            $table->decimal('kapasitas_kg', 8, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rak');
    }
};
