<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('status', function (Blueprint $table) {
            $table->foreignId('laporan_pembayaran_id')
                ->nullable()
                ->after('id')
                ->constrained('laporan_pembayaran')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('status', function (Blueprint $table) {
            $table->dropConstrainedForeignId('laporan_pembayaran_id');
        });
    }
};
