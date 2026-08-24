<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_logs', function (Blueprint $table) {
            // 1. Hapus Foreign Key lama (jika ada error, comment baris ini)
            // Kita buat nullable agar data lama tidak error, tapi ke depan kita pakai target_id
            $table->unsignedBigInteger('laporan_pembayaran_id')->nullable()->change();

            // 2. Tambah Kolom Baru yang Lebih Fleksibel
            $table->string('module')->after('admin_id')->index(); // Contoh: 'PAYMENT', 'SURAT', 'SETTING'
            $table->string('action')->after('module'); // Contoh: 'CREATE', 'UPDATE', 'PRINT'
            $table->text('description')->after('action'); // Pesan text: "Mencetak surat untuk NIM..."
            
            // 3. Kolom untuk menyimpan ID target (misal: ID Laporan, ID Surat, atau null)
            $table->unsignedBigInteger('target_id')->nullable()->after('description'); 
            
            // 4. Simpan data detail dalam JSON (misal: data lama vs data baru saat update setting)
            $table->json('data')->nullable()->after('target_id');
            
            // 5. Hapus kolom lama yang kurang relevan (action_type diganti action)
            // $table->dropColumn('action_type'); // Opsional, biarkan dulu biar aman
        });
    }

    public function down(): void
    {
        Schema::table('admin_logs', function (Blueprint $table) {
            $table->dropColumn(['module', 'action', 'description', 'target_id', 'data']);
        });
    }
};