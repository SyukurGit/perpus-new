<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Setting::updateOrCreate(
            ['key' => 'surat_penomoran_mode'],
            ['value' => 'manual']
        );

        Setting::updateOrCreate(
            ['key' => 'surat_nomor_mulai'],
            ['value' => '0001']
        );
    }

    public function down(): void
    {
        Setting::whereIn('key', [
            'surat_penomoran_mode',
            'surat_nomor_mulai',
        ])->delete();
    }
};
