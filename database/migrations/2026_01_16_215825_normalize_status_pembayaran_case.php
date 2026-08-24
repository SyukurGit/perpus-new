<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Normalisasi semua status_pembayaran ke lowercase untuk konsistensi
     */
    public function up(): void
    {
        // Normalisasi tabel laporan_pembayaran
        DB::statement("
            UPDATE laporan_pembayaran 
            SET status_pembayaran = LOWER(status_pembayaran)
            WHERE status_pembayaran IN ('Pending', 'PENDING', 'Completed', 'COMPLETED')
        ");

        // Normalisasi tabel status (jika ada kolom status yang mixed case)
        DB::statement("
            UPDATE status 
            SET status = LOWER(status)
            WHERE status IN ('Pending', 'PENDING', 'Completed', 'COMPLETED')
        ");

        // Log untuk tracking
        \Log::info('Migration: Normalized all status_pembayaran and status to lowercase');
    }

    /**
     * Reverse the migrations.
     * Kembalikan ke format Title Case (opsional, bisa skip jika tidak perlu rollback)
     */
    public function down(): void
    {
        // Rollback tidak diperlukan karena lowercase lebih konsisten
        // Tapi jika diperlukan:
        DB::statement("
            UPDATE laporan_pembayaran 
            SET status_pembayaran = CONCAT(UPPER(SUBSTRING(status_pembayaran, 1, 1)), SUBSTRING(status_pembayaran, 2))
        ");
        
        DB::statement("
            UPDATE status 
            SET status = CONCAT(UPPER(SUBSTRING(status, 1, 1)), SUBSTRING(status, 2))
        ");
    }
};
