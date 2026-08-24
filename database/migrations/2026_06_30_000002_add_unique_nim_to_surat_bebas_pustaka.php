<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('INFORMATION_SCHEMA.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', 'surat_bebas_pustaka')
            ->where('INDEX_NAME', 'surat_bebas_pustaka_nim_unique')
            ->exists();

        if (!$exists) {
            DB::statement('ALTER TABLE surat_bebas_pustaka ADD UNIQUE KEY surat_bebas_pustaka_nim_unique (nim)');
        }
    }

    public function down(): void
    {
        $exists = DB::table('INFORMATION_SCHEMA.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', 'surat_bebas_pustaka')
            ->where('INDEX_NAME', 'surat_bebas_pustaka_nim_unique')
            ->exists();

        if ($exists) {
            DB::statement('ALTER TABLE surat_bebas_pustaka DROP INDEX surat_bebas_pustaka_nim_unique');
        }
    }
};
