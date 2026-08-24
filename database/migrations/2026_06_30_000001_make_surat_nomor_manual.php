<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_bebas_pustaka', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_bebas_pustaka', 'nomor_b')) {
                $table->string('nomor_b')->nullable()->after('nomor_surat');
            }

            if (!Schema::hasColumn('surat_bebas_pustaka', 'nomor_surat_assigned_at')) {
                $table->timestamp('nomor_surat_assigned_at')->nullable()->after('nomor_b');
            }

            if (!Schema::hasColumn('surat_bebas_pustaka', 'nomor_surat_assigned_by')) {
                $table->string('nomor_surat_assigned_by')->nullable()->after('nomor_surat_assigned_at');
            }
        });

        DB::statement('ALTER TABLE surat_bebas_pustaka MODIFY nomor_surat VARCHAR(255) NULL');
        DB::statement('ALTER TABLE surat_bebas_pustaka MODIFY urutan INT NULL');
    }

    public function down(): void
    {
        Schema::table('surat_bebas_pustaka', function (Blueprint $table) {
            if (Schema::hasColumn('surat_bebas_pustaka', 'nomor_surat_assigned_by')) {
                $table->dropColumn('nomor_surat_assigned_by');
            }

            if (Schema::hasColumn('surat_bebas_pustaka', 'nomor_surat_assigned_at')) {
                $table->dropColumn('nomor_surat_assigned_at');
            }

            if (Schema::hasColumn('surat_bebas_pustaka', 'nomor_b')) {
                $table->dropColumn('nomor_b');
            }
        });
    }
};
