<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;


class SettingSeeder extends Seeder
{
    public function run(): void
    {
        // ======================
        // PENGATURAN DENDA
        // ======================
        Setting::updateOrCreate(
            ['key' => 'denda_per_hari'],
            ['value' => '1000']
        );

        // ======================
        // PERIODE AKADEMIK
        // ======================
        Setting::updateOrCreate(
            ['key' => 'kode_periode'],
            ['value' => '20251']
        );

        // ======================
        // SETTING SURAT (BARU)
        // ======================
        Setting::updateOrCreate(
            ['key' => 'surat_kode_satker'],
            ['value' => 'Un.08']
        );

        Setting::updateOrCreate(
            ['key' => 'surat_kode_unit'],
            ['value' => 'Pust']
        );

        Setting::updateOrCreate(
            ['key' => 'surat_tahun'],
            ['value' => now()->format('Y')]
        );

        Setting::updateOrCreate(
            ['key' => 'surat_penomoran_mode'],
            ['value' => 'auto']
        );

        Setting::updateOrCreate(
            ['key' => 'surat_nomor_mulai'],
            ['value' => '0001']
        );

        Setting::updateOrCreate(
            ['key' => 'kepala_perpustakaan_nama'],
            ['value' => 'Suherman, S. Ag., S.IP., M.Ec.']
        );

        Setting::updateOrCreate(
            ['key' => 'kepala_perpustakaan_nip'],
            ['value' => '197001011999031001']
        );
    }
}
