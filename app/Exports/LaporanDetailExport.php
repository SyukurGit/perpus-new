<?php

namespace App\Exports;

use App\Models\LaporanPembayaran;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// 1. Import kedua Sheet yang akan kita buat
use App\Exports\Sheets\RingkasanLaporanSheet;
use App\Exports\Sheets\RincianItemSheet;

class LaporanDetailExport implements WithMultipleSheets
{
    use Exportable;

    protected $laporan;

    public function __construct(LaporanPembayaran $laporan)
    {
        $this->laporan = $laporan;
    }

    /**
     * @return array
     */
    public function sheets(): array
    {
        // Fungsi ini memberi tahu Excel untuk membuat 2 sheet
        $sheets = [
            new RingkasanLaporanSheet($this->laporan), // Sheet 1
            new RincianItemSheet($this->laporan),    // Sheet 2
        ];

        return $sheets;
    }
}