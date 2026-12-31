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
        Schema::table('cucian', function (Blueprint $table) {
            $table->decimal('uang_diterima', 12, 2)->nullable()->after('jumlah_bayar');
            $table->decimal('kembalian', 12, 2)->nullable()->after('uang_diterima');
            $table->decimal('selisih_bayar', 12, 2)->default(0)->after('kembalian');
            $table->timestamp('refund_diselesaikan_pada')->nullable()->after('selisih_bayar');
        });

        Schema::table('permintaan_hapus', function (Blueprint $table) {
            $table->json('penyesuaian_bayar')->nullable()->after('data_sebelumnya');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permintaan_hapus', function (Blueprint $table) {
            $table->dropColumn('penyesuaian_bayar');
        });

        Schema::table('cucian', function (Blueprint $table) {
            $table->dropColumn([
                'uang_diterima',
                'kembalian',
                'selisih_bayar',
                'refund_diselesaikan_pada',
            ]);
        });
    }
};
