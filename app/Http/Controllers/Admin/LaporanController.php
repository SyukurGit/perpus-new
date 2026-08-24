<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// 1. PASTIKAN MODEL DI-IMPORT DI SINI
use App\Models\LaporanPembayaran;
use Illuminate\Support\Facades\DB; // <-- TAMBAHKAN IMPORT INI
use Carbon\Carbon; // <-- TAMBAHKAN IMPORT INI
use App\Exports\LaporanDetailExport; // Class Export utama kita
use App\Exports\MonthlyRevenueExport;
use App\Models\Setting;
use Maatwebsite\Excel\Facades\Excel; // Facade library Excel



class LaporanController extends Controller
{
    /**
     * Menampilkan halaman daftar laporan.
     * (Kode ini sudah benar)
     */
   public function index(Request $request)
{
    // 1. Ambil input filter & pagination
    $searchNim     = $request->input('search_nim');
    $sort          = $request->input('sort', 'desc');
    $paymentMethod = $request->input('payment_method', 'all');
    $perPage       = $request->input('per_page', 20); // Default 20 jika tidak dipilih

    // 2. Query data
    $query = LaporanPembayaran::query();

    if ($searchNim) {
        $query->where('member_id', 'LIKE', '%' . $searchNim . '%');
    }

    if ($paymentMethod !== 'all') {
        $query->where('metode_pembayaran', $paymentMethod);
    }

    $query->orderBy('created_at', $sort);

    // 3. Terapkan pagination dinamis
    $laporanPembayaran = $query->paginate($perPage)->withQueryString();

    return view('admin.laporan.index', [
        'daftar_laporan' => $laporanPembayaran,
        'searchNim'      => $searchNim,
        'currentSort'    => $sort,
        'currentMethod'  => $paymentMethod,
        'currentPerPage' => $perPage // Kirim variabel ini ke view
    ]);
}

    /**
     * Menampilkan halaman detail untuk satu laporan.
     * (Kode ini sudah benar dan menggunakan relasi 'items' baru kita)
     *
     * @param string $id ID dari LaporanPembayaran
     */
    public function show($id)
    {
        // Ambil data laporan "Induk" DAN "Anak" ('items')
        $laporan = LaporanPembayaran::with('items')->findOrFail($id);
        
        // Kirim data ke view 'detail'
        return view('admin.laporan.detail', [
            'laporan' => $laporan
        ]);
    }


    public function showRevenueReport(Request $request)
    {
        $year = (int) $request->input('year', now()->format('Y'));
        $year = ($year >= 2000 && $year <= 2100) ? $year : (int) now()->format('Y');
        $monthlySummaries = $this->monthlyRevenueSummaries($year);
        
        return view('admin.laporan.pendapatan', [
            'chartLabels' => json_encode(array_column($monthlySummaries, 'label_short')),
            'chartData'   => json_encode(array_column($monthlySummaries, 'total')),
            'monthlySummaries' => $monthlySummaries,
            'selectedYear' => $year,
        ]);
    }

    public function exportMonthlyRevenue(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $month = Carbon::createFromFormat('Y-m-d', $validated['month'] . '-01')->startOfMonth();
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $laporans = LaporanPembayaran::with('items', 'adminLog.admin')
            ->where('status_pembayaran', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($laporans->isEmpty()) {
            return redirect()->route('admin.laporan.pendapatan')
                ->with('info', 'Tidak ada data pendapatan completed untuk bulan ' . $this->formatMonthLabel($month) . '.');
        }

        $tarifDenda = (int) (Setting::where('key', 'denda_per_hari')->value('value') ?? 1000);
        $fileName = 'laporan-denda-' . str_replace(' ', '-', strtolower($this->formatMonthLabel($month))) . '.xlsx';

        return Excel::download(new MonthlyRevenueExport($laporans, $month, $tarifDenda), $fileName);
    }



/**
     * --- 3. METHOD 'exportExcel' YANG SUDAH BENAR ---
     *
     * Menangani permintaan download Laporan Excel.
     *
     * @param string $id ID dari LaporanPembayaran
     */
    public function exportExcel($id)
    {
        // 1. Ambil data laporan "Induk"
        //    Kita 'with()' semua relasi yang dibutuhkan
        $laporan = LaporanPembayaran::with('items', 'adminLog.admin')->findOrFail($id);

        // 2. Tentukan nama file
        $fileName = 'laporan-pembayaran-#' . $laporan->id . '-' . $laporan->member_id . '.xlsx';

        // 3. Panggil library Excel untuk men-download
        return Excel::download(new LaporanDetailExport($laporan), $fileName);
    }

    private function monthlyRevenueSummaries(int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfYear();
        $end = Carbon::create($year, 12, 31)->endOfYear();
        $summaries = [];

        for ($month = 1; $month <= 12; $month++) {
            $date = Carbon::create($year, $month, 1)->startOfMonth();
            $key = $date->format('Y-m');

            $summaries[$key] = [
                'key' => $key,
                'label' => $this->formatMonthLabel($date),
                'label_short' => $this->formatMonthShortLabel($date),
                'total' => 0,
                'transaction_count' => 0,
                'item_count' => 0,
                'offline_total' => 0,
                'online_total' => 0,
                'download_url' => route('admin.laporan.pendapatan.export', ['month' => $key]),
            ];
        }

        $laporans = LaporanPembayaran::withCount('items')
            ->where('status_pembayaran', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        foreach ($laporans as $laporan) {
            $key = $laporan->created_at->format('Y-m');

            if (!isset($summaries[$key])) {
                continue;
            }

            $total = (int) $laporan->total_denda_final;
            $summaries[$key]['total'] += $total;
            $summaries[$key]['transaction_count']++;
            $summaries[$key]['item_count'] += (int) $laporan->items_count;

            if ($laporan->metode_pembayaran === 'offline') {
                $summaries[$key]['offline_total'] += $total;
            } elseif ($laporan->metode_pembayaran === 'online') {
                $summaries[$key]['online_total'] += $total;
            }
        }

        return array_values($summaries);
    }

    private function formatMonthLabel(Carbon $date): string
    {
        return $this->monthNames()[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    private function formatMonthShortLabel(Carbon $date): string
    {
        return substr($this->monthNames()[(int) $date->format('n')], 0, 3) . ' ' . $date->format('Y');
    }

    private function monthNames(): array
    {
        return [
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
    }
}
