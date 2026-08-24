<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('surat_bebas_pustaka', function (Blueprint $table) {
        $table->integer('urutan')->after('id')->default(0); // Menyimpan angka murni (1, 2, 3...)
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_bebas_pustaka', function (Blueprint $table) {
            //
        });
    }
};
