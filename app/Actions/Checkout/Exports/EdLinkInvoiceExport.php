<?php

namespace App\Actions\Checkout\Exports;

use App\Models\Status;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\Models\Setting;
use Carbon\Carbon;

class EdLinkInvoiceExport extends StringValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithColumnWidths,
    WithEvents,
    WithTitle,
    WithCustomValueBinder
{
    protected $status;

    public function __construct(Status $status)
    {
        $this->status = $status;
    }

    public function title(): string
    {
        return 'Format Inputan';
    }

    /**
     * Mengambil data untuk Excel.
     * PERBAIKAN: Menggunakan latest()->take(1) untuk mencegah double row jika ada data ghost.
     */
    public function collection()
    {
        $laporan = $this->status->resolvePendingLaporanPembayaran();

        if ($laporan) {
            $laporan->loadMissing('items');
        }

        return $laporan ? collect([$laporan]) : collect();
    }

    public function headings(): array
    {
        return [
            'Penerima (M atau P)',
            'NIM / Kode Pendaftar',
            'Tgl Tagihan (YYYY-MM-DD)',
            'Kode Periode (Isi Dari Daftar Periode)',
            'Bulan (1-12)',
            'Tahun',
            'Kode Jenis Tagihan (Isi Dari Daftar Jenis Akun)',
            'Cicilan Ke-',
            'Tgl Terbit Tagihan (YYYY-MM-DD)',
            'Tgl Jatuh Tempo (YYYY-MM-DD)',
            'Nominal',
            'Denda',
            'Potongan Langsung',
            'Tgl Akhir Dispensasi (YYYY-MM-DD)',
            'Keterangan'
        ];
    }

    public function map($laporan): array
    {
        $laporan->loadMissing('items');

        // Gunakan created_at dari status yang sedang diexport agar invoice tidak tertukar saat NIM punya beberapa pending.
        $tglTagihanRaw = $this->status->created_at ?: now();
        
        // Format menjadi YYYY-MM-DD sesuai permintaan excel
        $tglTagihan = Carbon::parse($tglTagihanRaw)->format('Y-m-d');

        $kodePeriode = $this->status->id_periode ?: (Setting::where('key', 'kode_periode')->value('value') ?? '20251');
        $keterangan = $laporan->items
            ->pluck('keterangan')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->implode('; ');
        
        return [
            'M',
            (string) $laporan->member_id,
            $tglTagihan,
            (string) $kodePeriode,
            '',
            '',
            (string) config('services.sevima.invoice_account_id'),
            '1',
            '',
            '',
            (string) $laporan->total_denda_final,
            '',
            '',
            '',
            $keterangan,
        ];
    }

    /* ===================== STYLING ONLY ===================== */

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [ // Header row
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_GENERAL,
                    'vertical'   => Alignment::VERTICAL_BOTTOM,
                    'wrapText'   => false,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F79646'],
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 23.42578125,
            'B' => 24.7109375,
            'C' => 29.42578125,
            'D' => 45.85546875,
            'E' => 15.28515625,
            'F' => 7,
            'G' => 56.5703125,
            'H' => 14,
            'I' => 37.7109375,
            'J' => 34.140625,
            'K' => 9.28515625,
            'L' => 7,
            'M' => 21.140625,
            'N' => 40,
            'O' => 12.85546875,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getStyle('A1:O2000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $sheet->getStyle('A1:O2000')->getAlignment()->setVertical(Alignment::VERTICAL_BOTTOM);
                $sheet->getStyle('A1:O2000')->getAlignment()->setWrapText(false);
                $sheet->getStyle('A1:O1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
