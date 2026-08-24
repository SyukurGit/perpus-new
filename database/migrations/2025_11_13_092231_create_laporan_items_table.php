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
        Schema::create('laporan_items', function (Blueprint $table) {
            $table->id();

            // 1. Ini adalah KUNCI PENGHUBUNG ke tabel Induk
            $table->foreignId('laporan_pembayaran_id')
                  ->constrained('laporan_pembayaran')
                  ->onDelete('cascade'); // Jika Induk dihapus, Anak ikut terhapus

            // 2. Ini adalah semua data per-item buku
            $table->string('loan_id'); // ID pinjaman dari API
            $table->string('item_code');
            $table->string('title');
            $table->timestamp('loan_date')->nullable();
            $table->timestamp('due_date')->nullable();
            $table->timestamp('return_date')->nullable();
            $table->integer('keterlambatan');
            $table->integer('denda_asli');
            $table->integer('denda_final');
            $table->integer('diskon_per_item');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_items');
    }
};