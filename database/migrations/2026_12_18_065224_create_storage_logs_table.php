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
        Schema::create('storage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('log_code')->unique();
            $table->unsignedBigInteger('laundry_storage_id'); // relasi ke tabel laundry_storages
            $table->foreignId('handled_by')->constrained('users')->cascadeOnDelete();
            $table->string('ironer_name');
            $table->decimal('verified_weight', 8, 2);
            $table->enum('action_type', ['masuk_rak', 'pindah_rak', 'serah_terima_ambil']);
            $table->timestamp('logged_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storage_logs');
    }
};