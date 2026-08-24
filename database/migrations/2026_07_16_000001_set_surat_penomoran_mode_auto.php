<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Setting::updateOrCreate(
            ['key' => 'surat_penomoran_mode'],
            ['value' => 'auto']
        );
    }

    public function down(): void
    {
        Setting::updateOrCreate(
            ['key' => 'surat_penomoran_mode'],
            ['value' => 'manual']
        );
    }
};
