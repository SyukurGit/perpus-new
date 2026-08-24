<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_bebas_pustaka', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat')->unique(); // Kunci utama surat
            $table->string('nim')->index();
            $table->string('nama');
            $table->string('prodi'); // Program Studi
            $table->string('no_anggota'); // Disamakan dengan NIM
            $table->text('alamat')->nullable();
            $table->string('admin_pencetak')->nullable(); // Siapa admin yg cetak
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_bebas_pustaka');
    }
};