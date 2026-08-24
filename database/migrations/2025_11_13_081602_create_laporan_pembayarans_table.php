<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pembayaran', function (Blueprint $table) {
            $table->id();

            // Info Transaksi
            $table->string('member_id'); // NIM Peminjam
            $table->string('member_name');
            $table->string('metode_pembayaran'); // 'offline' atau 'online'
            $table->string('status_pembayaran'); // 'completed' atau 'pending'
            $table->string('invoice_id')->nullable(); // Untuk E-link/Online

            // Info Keuangan (Total)
            $table->integer('total_denda_asli');
            $table->integer('total_diskon')->default(0);
            $table->integer('total_denda_final');

            // Info Item (PALING PENTING)
            // Menyimpan semua detail item sebagai JSON
            $table->json('items_json'); 

            $table->timestamps(); // Kapan transaksi ini dibuat
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pembayaran');
    }
};