<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ini akan mencatat SETIAP aksi yg dilakukan admin
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();

            // Kunci penghubung (SIAPA yang melakukan)
            $table->foreignId('admin_id')
                  ->constrained('users') // Merujuk ke tabel 'users'
                  ->onDelete('cascade');

            // Kunci penghubung (Transaksi APA yang diproses)
            $table->foreignId('laporan_pembayaran_id')
                  ->constrained('laporan_pembayaran') // Merujuk ke tabel 'laporan_pembayaran'
                  ->onDelete('cascade');

            // Info Aksi (Offline / Online)
            $table->string('action_type'); // misal: 'offline', 'online'

            $table->timestamps(); // Kapan aksi ini terjadi
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }
};