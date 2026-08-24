<?php

namespace App\Exports\Sheets;

use App\Models\LaporanPembayaran;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RincianItemSheet implements
    FromCollection,
    WithTitle,
    WithHeadings,
    WithStyles,
    WithColumnWidths
{
    private $laporan;

    public function __construct(LaporanPembayaran $laporan)
    {
        $this->laporan = $laporan;
    }

    public function title(): string
    {
        return 'Rincian Item';
    }

    public function headings(): array
    {
        return [
            'Judul Buku',
            'Item Code',
            'Tgl Pinjam',
            'Tgl Tempo',
            'Tgl Kembali',
            'Terlambat (Hari)',
            'Denda Asli',
            'Diskon',
            'Denda Final',
        ];
    }

    public function collection()
    {
        return $this->laporan->items->map(function ($item) {
            return [
                $item->title,
                $item->item_code,
                Carbon::parse($item->loan_date)->format('d M Y'),
                Carbon::parse($item->due_date)->format('d M Y'),
                Carbon::parse($item->return_date)->format('d M Y'),
                $item->keterlambatan,
                $item->denda_asli,
                $item->diskon_per_item,
                $item->denda_final,
            ];
        });
    }

    public function columnWidths(): array
    {
        return [
            'A' => 35,
            'B' => 18,
            'C' => 15,
            'D' => 15,
            'E' => 15,
            'F' => 20,
            'G' => 15,
            'H' => 15,
            'I' => 15,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header
            1 => [
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'E5E7EB'],
                ],
            ],
        ];
    }
}
