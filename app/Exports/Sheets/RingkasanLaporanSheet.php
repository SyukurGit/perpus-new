<?php

namespace App\Exports\Sheets;

use App\Models\LaporanPembayaran;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Collection;

class RingkasanLaporanSheet implements FromCollection, WithTitle, WithHeadings
{
    private $laporan;

    public function __construct(LaporanPembayaran $laporan)
    {
        $this->laporan = $laporan;
    }

    public function title(): string
    {
        return 'Ringkasan Transaksi'; // Ini akan menjadi nama tab
    }

    public function headings(): array
    {
        return [ 'Field', 'Data' ];
    }

    public function collection()
    {
        // Ambil nama admin dari relasi
        $adminName = $this->laporan->adminLog->admin->name ?? 'N/A';

        return new Collection([
            ['ID Transaksi', '#' . $this->laporan->id],
            ['Tanggal Transaksi', $this->laporan->created_at->format('d M Y, H:i')],
            ['NIM', $this->laporan->member_id],
            ['Nama Peminjam', $this->laporan->member_name],
            ['Metode Bayar', $this->laporan->metode_pembayaran],
            ['Status', $this->laporan->status_pembayaran],
            ['Admin Pemroses', $adminName],
            [], // Baris kosong sebagai pemisah
            ['Total Denda Asli', $this->laporan->total_denda_asli],
            ['Total Diskon', $this->laporan->total_diskon],
            ['Total Final Dibayar', $this->laporan->total_denda_final],
        ]);
    }
}