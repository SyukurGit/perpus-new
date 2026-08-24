<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoanService;
use Illuminate\Http\Request;
use App\Models\Status;
use Illuminate\Pagination\LengthAwarePaginator;

class DaftarPinjamController extends Controller
{
    protected $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    // Halaman daftar denda
    public function index(Request $request)
    {
        $allowedSorts = ['member_id', 'member_name', 'item_code', 'keterlambatan', 'denda'];
        $sort = in_array($request->input('sort'), $allowedSorts, true)
            ? $request->input('sort')
            : 'member_name';
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

        // PRE-CHECK: Test koneksi API Loan
        \Log::info("🔍 Pre-checking Loan API connection for daftar denda");
        $connectionTest = $this->loanService->testConnection();
        
        if (!$connectionTest['success']) {
            \Log::error("❌ DAFTAR DENDA ABORTED: API Connection Failed");
            \Log::error("Error Type: {$connectionTest['type']} | Error: {$connectionTest['error']}");
            
            // Return view dengan error message
            $errorType = $connectionTest['type'];
            $errorMessage = '';
            
            if ($errorType === 'auth') {
                $errorMessage = "❌ Gagal memuat data! 🔑 " . $connectionTest['error'] . 
                    " Hubungi administrator untuk memeriksa konfigurasi API Token.";
            } elseif ($errorType === 'connection') {
                $errorMessage = "❌ Gagal memuat data! 🌐 " . $connectionTest['error'] . 
                    " Periksa koneksi internet atau jaringan Anda.";
            } elseif ($errorType === 'server') {
                $errorMessage = "❌ Gagal memuat data! ⚠️ " . $connectionTest['error'] . 
                    " Silakan coba beberapa saat lagi.";
            } else {
                $errorMessage = "❌ Gagal memuat data! " . $connectionTest['error'];
            }
            
            // Return empty paginator dengan error message
            $perPage = (int) $request->input('per_page', 15);
            $emptyPaginator = new LengthAwarePaginator(
                [],
                0,
                $perPage,
                1,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            
            return view('admin.daftar_denda.index', [
                'daftar_denda' => $emptyPaginator,
                'api_error' => true,
                'error_message' => $errorMessage,
                'sort' => $sort,
                'direction' => $direction,
            ]);
        }
        
        \Log::info("✅ Loan API connection OK, fetching overdue loans");

        try {
            // 1. Ambil per_page dari request
            $perPageInput = (int) $request->input('per_page', 15);
            $perPage = in_array($perPageInput, [15, 30, 50]) ? $perPageInput : 15;

            // 2. Ambil NIM yang sedang diproses agar tidak ditagihkan ulang.
            $pendingNims = Status::whereIn('status', ['pending', 'loan_update_failed'])
                ->pluck('member_id')
                ->all();

            // 3. AMBIL SEMUA DATA SIRKULASI DARI SERVICE
            $overdueLoansRaw = $this->loanService->getAllLoans();

            if (empty($overdueLoansRaw)) {
                \Log::info("No overdue loans found from API");
                
                // Return empty paginator, bukan collection
                $emptyPaginator = new LengthAwarePaginator(
                    [],
                    0,
                    $perPage,
                    1,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
                
                return view('admin.daftar_denda.index', [
                    'daftar_denda' => $emptyPaginator,
                    'no_data' => true,
                    'sort' => $sort,
                    'direction' => $direction,
                ]);
            }

            // 4. FILTER DATA MENTAH
            $filteredLoansRaw = array_filter($overdueLoansRaw, function ($loan) use ($pendingNims) {
                // Cek 1: Apakah NIM sedang transaksi online (pending)?
                if (in_array($loan['member_id'], $pendingNims)) {
                    return false;
                }

                return true;
            });

            // 5. DATA SUDAH DIPROSES (keterlambatan & denda dihitung oleh LoanService)
            $processedLoans = $filteredLoansRaw;

            // 6. Terapkan pencarian (jika ada)
            if ($request->filled('search')) {
                $searchTerm = strtolower($request->input('search'));
                $processedLoans = array_filter($processedLoans, function ($loan) use ($searchTerm) {
                    return str_contains(strtolower($loan['member_id']), $searchTerm) ||
                           str_contains(strtolower($loan['member_name']), $searchTerm) ||
                           str_contains(strtolower($loan['item_code']), $searchTerm);
                });
            }

            // 7. Sorting dan pagination manual
            $page = (int) $request->input('page', 1);
            $processedCollection = collect($processedLoans);
            $descending = $direction === 'desc';

            if (in_array($sort, ['keterlambatan', 'denda'], true)) {
                $processedCollection = $processedCollection->sortBy(
                    fn ($loan) => (int) ($loan[$sort] ?? 0),
                    SORT_REGULAR,
                    $descending
                );
            } else {
                $processedCollection = $processedCollection->sortBy(
                    fn ($loan) => (string) ($loan[$sort] ?? ''),
                    SORT_NATURAL | SORT_FLAG_CASE,
                    $descending
                );
            }

            $processedCollection = $processedCollection->values();

            $paginatedLoans = new LengthAwarePaginator(
                $processedCollection->forPage($page, $perPage)->values()->all(),
                $processedCollection->count(),
                $perPage,
                $page,
                [
                    'path'  => $request->url(),
                    'query' => $request->query(),
                ]
            );

            // 8. Kirim data final ke view
            return view('admin.daftar_denda.index', [
                'daftar_denda' => $paginatedLoans,
                'sort' => $sort,
                'direction' => $direction,
            ]);
            
        } catch (\Exception $e) {
            \Log::error("Error in daftar denda index: " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            // Return empty paginator dengan error flag
            $emptyPaginator = new LengthAwarePaginator(
                [],
                0,
                $perPage,
                1,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            
            return view('admin.daftar_denda.index', [
                'daftar_denda' => $emptyPaginator,
                'api_error' => true,
                'error_message' => '❌ Terjadi kesalahan saat memuat data. Silakan coba lagi atau hubungi administrator.',
                'sort' => $sort,
                'direction' => $direction,
            ]);
        }
    }

    // Halaman detail denda
    public function show($loan_id)
    {
        // PRE-CHECK: Test koneksi API Loan
        \Log::info("🔍 Pre-checking Loan API connection for detail loan_id: {$loan_id}");
        $connectionTest = $this->loanService->testConnection();
        
        if (!$connectionTest['success']) {
            \Log::error("❌ DETAIL DENDA ABORTED: API Connection Failed");
            \Log::error("Error Type: {$connectionTest['type']} | Error: {$connectionTest['error']}");
            
            $errorType = $connectionTest['type'];
            
            if ($errorType === 'auth') {
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', "❌ Gagal memuat detail! 🔑 " . $connectionTest['error'] . 
                        " Hubungi administrator untuk memeriksa konfigurasi API Token.");
            } elseif ($errorType === 'connection') {
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', "❌ Gagal memuat detail! 🌐 " . $connectionTest['error'] . 
                        " Periksa koneksi internet atau jaringan Anda.");
            } elseif ($errorType === 'server') {
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', "❌ Gagal memuat detail! ⚠️ " . $connectionTest['error'] . 
                        " Silakan coba beberapa saat lagi.");
            } else {
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', "❌ Gagal memuat detail! " . $connectionTest['error']);
            }
        }
        
        \Log::info("✅ Loan API connection OK, fetching detail for loan_id: {$loan_id}");

        try {
            $peminjaman = $this->loanService->getLoanById($loan_id);
            
            if (!$peminjaman) {
                \Log::warning("Loan ID {$loan_id} not found in API");
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', '🔍 Data denda dengan ID ' . $loan_id . ' tidak ditemukan.');
            }
            
            return view('admin.daftar_denda.detail', compact('peminjaman'));
            
        } catch (\Exception $e) {
            \Log::error("Error fetching detail loan_id {$loan_id}: " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            return redirect()->route('admin.daftar_denda.index')
                ->with('error', '❌ Terjadi kesalahan saat memuat detail. Silakan coba lagi atau hubungi administrator.');
        }
    }
}
