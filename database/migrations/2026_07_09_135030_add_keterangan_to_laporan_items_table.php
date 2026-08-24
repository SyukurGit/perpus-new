<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_items', function (Blueprint $table) {
            $table->text('keterangan')->nullable()->after('diskon_per_item');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_items', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });
    }
};
