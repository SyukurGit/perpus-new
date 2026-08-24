<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Status; 

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Data ini sekarang akan cocok dengan Model dan Migrasi
        Status::create([
            'member_id' => '150102063', // Saya jadikan string untuk konsistensi
            'member_name' => 'zaifan',
        ]);

        Status::create([
            'member_id' => '150102061',
            'member_name' => 'john',
        ]);

         Status::create([
            'member_id' => '150102063', // Boleh duplikat, karena ini status log
            'member_name' => 'rahul', // Nama seharusnya konsisten jika ID sama, tapi ini contoh
        ]);
    }
}