<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class MonthlyRevenueExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    private array $rows = [];
    private int $dataStartRow = 6;
    private int $dataEndRow = 5;
    private int $summaryStartRow = 7;
    private int $summaryEndRow = 10;
    private int $totalDendaAsli = 0;
    private int $totalDibayar = 0;
    private int $totalOffline = 0;
    private int $totalOnline = 0;
    private int $itemCount = 0;

    public function __construct(
        private readonly Collection $laporans,
        private readonly Carbon $month,
        private readonly int $tarifDenda
    ) {
        $this->buildRows();
    }

    public function title(): string
    {
        return $this->formatMonthLabel($this->month);
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 28,
            'C' => 16,
            'D' => 18,
            'E' => 36,
            'F' => 14,
            'G' => 14,
            'H' => 18,
            'I' => 12,
            'J' => 14,
            'K' => 16,
            'L' => 16,
            'M' => 18,
            'N' => 28,
            'O' => 22,
            'P' => 34,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);

                $sheet->mergeCells('A1:P1');
                $sheet->mergeCells('A2:P2');
                $sheet->mergeCells('A3:P3');

                $sheet->getStyle('A1:P3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
                ]);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '134E4A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'CCFBF1']],
                ]);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                ]);

                $sheet->getStyle('A5:P5')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                if ($this->dataEndRow >= $this->dataStartRow) {
                    $sheet->setAutoFilter("A5:P{$this->dataEndRow}");
                    $sheet->getStyle("A{$this->dataStartRow}:P{$this->dataEndRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                    ]);
                    $sheet->getStyle("A{$this->dataStartRow}:A{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I{$this->dataStartRow}:I{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("J{$this->dataStartRow}:L{$this->dataEndRow}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("M{$this->dataStartRow}:M{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getStyle("A{$this->summaryStartRow}:P{$this->summaryEndRow}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'A7F3D0']]],
                ]);
                $sheet->getStyle("L{$this->summaryStartRow}:L{$this->summaryEndRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("A{$this->summaryEndRow}:P{$this->summaryEndRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '064E3B']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'A7F3D0']],
                ]);

                $sheet->freezePane('A6');
                $sheet->getStyle("A1:P{$highestRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            },
        ];
    }

    private function buildRows(): void
    {
        $this->rows = [
            ['LAPORAN DENDA PERPUSTAKAAN UIN AR-RANIRY'],
            ['Periode: ' . $this->formatMonthLabel($this->month) . ' | Status: Completed / Uang Masuk'],
            ['Diunduh pada: ' . now()->format('d/m/Y H:i') . ' WIB'],
            [''],
            [
                'NO',
                'NAMA',
                'NIM',
                'BARCODE_BUKU',
                'JUDUL_BUKU',
                'TGL_PINJAM',
                'TGL_KEMBALI',
                'TGL_DIKEMBALIKAN',
                'TERLAMBAT',
                'PERHARI',
                'SEHARUSNYA',
                'DIBAYAR',
                'METODE PEMBAYARAN',
                'CATATAN',
                'ADMIN',
                'KETERANGAN',
            ],
        ];

        $rowNumber = 1;

        foreach ($this->laporans as $laporan) {
            $items = $laporan->items->isNotEmpty() ? $laporan->items : collect([null]);
            $adminName = $laporan->adminLog?->admin?->name ?? '-';

            foreach ($items as $item) {
                $dendaAsli = (int) ($item?->denda_asli ?? $laporan->total_denda_asli);
                $dendaFinal = (int) ($item?->denda_final ?? $laporan->total_denda_final);
                $keterlambatan = (int) ($item?->keterlambatan ?? 0);
                $perHari = $keterlambatan > 0 ? (int) round($dendaAsli / $keterlambatan) : $this->tarifDenda;

                $this->rows[] = [
                    $rowNumber++,
                    $laporan->member_name,
                    $laporan->member_id,
                    $item?->item_code ?? '-',
                    $item?->title ?? '-',
                    $this->formatDate($item?->loan_date),
                    $this->formatDate($item?->due_date),
                    $this->formatDate($item?->return_date),
                    $keterlambatan,
                    $perHari,
                    $dendaAsli,
                    $dendaFinal,
                    ucfirst((string) $laporan->metode_pembayaran),
                    'Transaksi #' . $laporan->id,
                    $adminName,
                    $item?->keterangan ?? '-',
                ];

                $this->itemCount++;
                $this->totalDendaAsli += $dendaAsli;
                $this->totalDibayar += $dendaFinal;
            }

            if ($laporan->metode_pembayaran === 'offline') {
                $this->totalOffline += (int) $laporan->total_denda_final;
            } elseif ($laporan->metode_pembayaran === 'online') {
                $this->totalOnline += (int) $laporan->total_denda_final;
            }
        }

        $this->dataEndRow = count($this->rows);

        $this->rows[] = [''];
        $this->summaryStartRow = count($this->rows) + 1;
        $this->rows[] = ['', '', '', '', '', '', '', '', '', 'TOTAL TRANSAKSI', $this->laporans->count(), $this->totalDibayar, '', '', '', ''];
        $this->rows[] = ['', '', '', '', '', '', '', '', '', 'TOTAL ITEM/BUKU', $this->itemCount, '', '', '', '', ''];
        $this->rows[] = ['', '', '', '', '', '', '', '', '', 'TOTAL OFFLINE', '', $this->totalOffline, '', '', '', ''];
        $this->rows[] = ['', '', '', '', '', '', '', '', '', 'TOTAL ONLINE', '', $this->totalOnline, '', '', '', ''];
        $this->rows[] = ['', '', '', '', '', '', '', '', '', 'TOTAL UANG MASUK', '', $this->totalDibayar, '', '', '', ''];
        $this->summaryEndRow = count($this->rows);
    }

    private function formatDate($value): string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : '-';
    }

    private function formatMonthLabel(Carbon $date): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $months[(int) $date->format('n')] . ' ' . $date->format('Y');
    }
}
