<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_logs', function (Blueprint $table) {
            // 1. Hapus kolom 'action_type' yang bikin error (karena required tapi kosong)
            if (Schema::hasColumn('admin_logs', 'action_type')) {
                $table->dropColumn('action_type'); 
            }

            // 2. Pastikan 'laporan_pembayaran_id' sudah nullable (jika belum)
            // Ini untuk jaga-jaga kalau migration sebelumnya gagal mengubah ini
            $table->unsignedBigInteger('laporan_pembayaran_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('admin_logs', function (Blueprint $table) {
            // Kembalikan kolom jika di-rollback
            $table->string('action_type')->nullable(); 
        });
    }
};