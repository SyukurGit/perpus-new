<?php

namespace App\Exports\Sheets;

use App\Models\LaporanPembayaran;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RingkasanLaporanSheet implements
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
        return 'Ringkasan Transaksi';
    }

    public function headings(): array
    {
        return ['Field', 'Data'];
    }

    public function collection()
    {
        $adminName = $this->laporan->adminLog->admin->name ?? 'N/A';

        return new Collection([
            ['ID Transaksi', '#' . $this->laporan->id],
            ['Tanggal Transaksi', $this->laporan->created_at->format('d M Y, H:i')],
            ['NIM', $this->laporan->member_id],
            ['Nama Peminjam', $this->laporan->member_name],
            ['Metode Bayar', ucfirst($this->laporan->metode_pembayaran)],
            ['Status', strtoupper($this->laporan->status_pembayaran)],
            ['Admin Pemroses', $adminName],
            ['', ''],
            ['Total Denda Asli', $this->laporan->total_denda_asli],
            ['Total Diskon', $this->laporan->total_diskon],
            ['Total Final Dibayar', $this->laporan->total_denda_final],
        ]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 35,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'E5E7EB'],
                ],
            ],

            // Section Total
            9 => ['font' => ['bold' => true]],
            10 => ['font' => ['bold' => true]],
            11 => ['font' => ['bold' => true]],
        ];
    }
}
