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
        Schema::table('laporan_pembayaran', function (Blueprint $table) {
            // Kita hapus kolom JSON yang bermasalah
            $table->dropColumn('items_json');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporan_pembayaran', function (Blueprint $table) {
            // Jika kita rollback, kita buat lagi kolomnya
            $table->json('items_json')->nullable();
        });
    }
};