<?php

namespace App\Exports\Sheets;

use App\Models\LaporanPembayaran;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Collection;
use Carbon\Carbon; // <-- TAMBAHKAN IMPORT CARBON

class RincianItemSheet implements FromCollection, WithTitle, WithHeadings
{
    private $laporan;

    public function __construct(LaporanPembayaran $laporan)
    {
        $this->laporan = $laporan;
    }

    public function title(): string
    {
        return 'Rincian Item'; // Nama tab kedua
    }

    public function headings(): array
    {
        return [
            'Judul Buku',
            'Item Code',
            'Tgl Pinjam',
            'Tgl Tempo',
            'Tgl Kembali',
            'Keterlambatan (Hari)',
            'Denda Asli',
            'Diskon Item',
            'Denda Final',
            'Keterangan',
        ];
    }

    public function collection()
    {
        // Ubah data relasi 'items' agar sesuai format heading
        return $this->laporan->items->map(function ($item) {
            return [
                'title' => $item->title,
                'item_code' => $item->item_code,
                'loan_date' => Carbon::parse($item->loan_date)->format('d M Y'),
                'due_date' => Carbon::parse($item->due_date)->format('d M Y'),
                'return_date' => Carbon::parse($item->return_date)->format('d M Y'),
                'keterlambatan' => $item->keterlambatan,
                'denda_asli' => $item->denda_asli,
                'diskon_per_item' => $item->diskon_per_item,
                'denda_final' => $item->denda_final,
                'keterangan' => $item->keterangan ?? '',
            ];
        });
    }
}