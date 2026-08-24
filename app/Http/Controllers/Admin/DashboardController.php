<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// IMPORT SEMUA MODEL & SERVICE
use App\Models\LaporanPembayaran;
use App\Models\Status;
use App\Models\AdminLog;
use App\Services\LoanService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    protected $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    /**
     * Tampilkan dashboard admin.
     */
    public function index()
    {
        // --- 1. METRIK KARTU STATISTIK (4 KARTU ATAS) ---
        
        $totalRevenue = LaporanPembayaran::where('status_pembayaran', 'completed')
            ->sum('total_denda_final');
        
        $revenueToday = LaporanPembayaran::whereDate('created_at', '=', Carbon::today())
                                         ->where('status_pembayaran', 'completed')
                                         ->sum('total_denda_final');
        
        $pendingTransactions = Status::whereIn('status', ['pending', 'loan_update_failed'])->count();

        // Data dari endpoint overdue adalah daftar denda yang belum selesai.
        $pendingNims = Status::whereIn('status', ['pending', 'loan_update_failed'])->pluck('member_id')->all();
        $overdueLoansRaw = $this->loanService->getAllLoans();

        $filteredLoans = array_filter($overdueLoansRaw, function ($loan) use ($pendingNims) {
            return !in_array($loan['member_id'], $pendingNims);
        });

        // Jumlah denda aktif yang valid ditampilkan di kartu dashboard.
        $liveFinesCount = count($filteredLoans);

        
        // --- 2. DATA UNTUK GRAFIK MINI (PENDAPATAN 7 HARI) ---
        $sevenDaysAgo = Carbon::today()->subDays(6);
        
        $revenueLast7Days = LaporanPembayaran::select(
                DB::raw('DATE(created_at) as tanggal'),
                DB::raw('SUM(total_denda_final) as total')
            )
            ->where('created_at', '>=', $sevenDaysAgo)
            ->where('status_pembayaran', 'completed')
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'asc')
            ->get();

        $chartLabels = [];
        $chartData = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $sevenDaysAgo->copy()->addDays($i);
            $chartLabels[] = $date->format('d M');
            $chartData[$date->format('Y-m-d')] = 0;
        }

        foreach ($revenueLast7Days as $data) {
            $formattedDate = Carbon::parse($data->tanggal)->format('Y-m-d');
            if (isset($chartData[$formattedDate])) {
                $chartData[$formattedDate] = $data->total;
            }
        }


        // --- 3. DATA UNTUK FEED AKTIVITAS TERKINI (5 LOG TERAKHIR) ---
        // PERBAIKAN: Hapus 'laporanPembayaran' dari with()
        // Cukup load 'admin' saja karena log sekarang bersifat umum (generic)
        $recentLogs = AdminLog::with('admin')
                                ->latest()
                                ->limit(5)
                                ->get();


        // 4. KIRIM SEMUA DATA KE VIEW
        return view('admin.dashboard.index', [
            'totalRevenue'        => $totalRevenue,
            'revenueToday'        => $revenueToday,
            'pendingTransactions' => $pendingTransactions,
            'liveFinesCount'      => $liveFinesCount,
            
            'chartLabels'         => json_encode(array_values($chartLabels)),
            'chartData'           => json_encode(array_values($chartData)),

            'recentLogs'          => $recentLogs,
        ]);
    }
}
