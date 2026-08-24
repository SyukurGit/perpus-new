<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Status;
use App\Services\EdLinkService;
use App\Services\OnlinePaymentSyncService;
use App\Services\PaymentService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Actions\Checkout\Exports\EdLinkInvoiceExport;
use Carbon\Carbon;
use ZipArchive;
use Illuminate\Support\Facades\Storage;

class StatusController extends Controller
{
    protected $edLinkService;
    protected $paymentService;
    protected $onlinePaymentSyncService;

    // Inject Service yang dibutuhkan
    public function __construct(EdLinkService $edLinkService, PaymentService $paymentService, OnlinePaymentSyncService $onlinePaymentSyncService)
    {
        $this->edLinkService = $edLinkService;
        $this->paymentService = $paymentService;
        $this->onlinePaymentSyncService = $onlinePaymentSyncService;
    }

    /**
     * Tampilkan halaman status transaksi dengan filter lengkap.
     */
    public function index(Request $request): View
    {
        $searchNim    = $request->input('search_nim');
        $filterStatus = $request->input('filter_status', 'all');
        $perPage      = (int) $request->input('per_page', 20);
        $sortOrder    = $request->input('sort_order', 'desc');
        $timeFilter   = $request->input('time_filter', 'all');

        $query = Status::query();

        // SEARCH
        if ($searchNim) {
            $query->where(function($q) use ($searchNim) {
                $q->where('member_id', 'LIKE', "%$searchNim%")
                  ->orWhere('member_name', 'LIKE', "%$searchNim%");
            });
        }

        // STATUS FILTER
        if ($filterStatus !== 'all') {
            $query->where('status', $filterStatus);
        }

        // TIME FILTER
        if ($timeFilter === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($timeFilter === '30_days') {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        }

        $daftar_status = $query
            ->orderBy('created_at', $sortOrder)
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.status.index', compact(
            'daftar_status',
            'searchNim',
            'filterStatus',
            'perPage',
            'sortOrder',
            'timeFilter'
        ));
    }
    
    /**
     * Sinkronisasi Manual: Cek status ke EdLink dan Update jika lunas.
     * 
     * @param int $id Status ID
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sync(Request $request, $id)
    {
        $status = Status::with('laporanPembayaran')->findOrFail($id);

        if ($status->status === 'completed') {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'state' => 'already_completed',
                    'level' => 'info',
                    'message' => 'Status ini sudah diselesaikan sebelumnya.',
                    'status_id' => $status->id,
                    'current_status' => $status->status,
                ]);
            }

            return back()->with('info', 'Status ini sudah diselesaikan sebelumnya.');
        }

        $result = $this->onlinePaymentSyncService->syncStatus($status, 'admin_direct_sync');

        if ($request->expectsJson()) {
            return response()->json($result, $result['level'] === 'error' ? 422 : 200);
        }

        return back()->with($result['level'], $result['message']);
    }

    /**
     * Download Excel Invoice untuk NIM tertentu.
     * 
     * @param int $status Status pembayaran online
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\RedirectResponse
     */
    public function downloadInvoice($status)
    {
        $status = Status::with('laporanPembayaran')->findOrFail($status);
        $laporan = $status->resolvePendingLaporanPembayaran();
        
        if (!$laporan) {
            return back()->with('error', '❌ Invoice tidak ditemukan untuk NIM: ' . $status->member_id . '. Pastikan ada laporan pembayaran pending.');
        }
        
        try {
            // Format filename dengan detik untuk mencegah collision
            $fileName = 'invoice-' . $status->member_id . '-' . $status->id . '-' . now()->format('YmdHis') . '.xlsx';
            return Excel::download(new EdLinkInvoiceExport($status), $fileName);
        } catch (\Exception $e) {
            \Log::error("Error downloading invoice for NIM {$status->member_id}: " . $e->getMessage());
            return back()->with('error', '❌ Gagal membuat invoice. Silakan coba lagi atau hubungi administrator.');
        }
    }




    /**
     * Bulk export invoices ke ZIP file.
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\RedirectResponse
     */
    public function bulkExportZip(Request $request)
{
    $range = $request->input('range', 'all');
    $query = Status::with('laporanPembayaran')->where('status', 'pending');

    if ($range == 'today') {
        $query->whereDate('created_at', Carbon::today());
    } elseif ($range == '30_days') {
        $query->where('created_at', '>=', Carbon::now()->subDays(30));
    }

    // LIMIT: Maksimal 500 data untuk mencegah timeout
    $statuses = $query->limit(500)->get();

    if ($statuses->isEmpty()) {
        return back()->with('error', '❌ Tidak ada data pending untuk periode tersebut.');
    }

    // Cek apakah terlalu banyak
    if ($statuses->count() >= 500) {
        return back()->with('warning', '⚠️ Data terlalu banyak (500+). Harap filter dengan range yang lebih spesifik.');
    }

    try {
        // PREVENT RACE CONDITION: Gunakan unique folder per request
        $uniqueId = uniqid('bulk_', true);
        $tempFolder = 'public/temp_' . $uniqueId;
        $zipFileName = 'bulk-invoices-' . $range . '-' . now()->format('YmdHis') . '.zip';
        $zipPath = storage_path('app/public/' . $zipFileName);
        
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
            \Log::error("Failed to create ZIP file: {$zipPath}");
            return back()->with('error', '❌ Gagal membuat file ZIP. Silakan coba lagi.');
        }

        $successCount = 0;
        $errorCount = 0;

        foreach ($statuses as $status) {
            try {
                $fileName = 'invoice-' . $status->member_id . '-' . $status->id . '.xlsx';
                $filePath = $tempFolder . '/' . $fileName;
                
                // Cek apakah ada laporan untuk NIM ini
                $hasLaporan = (bool) $status->resolvePendingLaporanPembayaran();
                
                if (!$hasLaporan) {
                    \Log::warning("Skipping NIM {$status->member_id}: No pending laporan found");
                    $errorCount++;
                    continue;
                }
                
                // Simpan excel ke temporary storage
                Excel::store(new EdLinkInvoiceExport($status), $filePath);
                
                // Masukkan ke zip
                $absolutePath = storage_path('app/' . $filePath);
                if (file_exists($absolutePath)) {
                    $zip->addFile($absolutePath, $fileName);
                    $successCount++;
                } else {
                    \Log::error("File not found after Excel::store: {$absolutePath}");
                    $errorCount++;
                }
                
            } catch (\Exception $e) {
                \Log::error("Error processing NIM {$status->member_id}: " . $e->getMessage());
                $errorCount++;
            }
        }

        $zip->close();

        // MEMORY LEAK FIX: Bersihkan file temp SETELAH zip.close()
        Storage::deleteDirectory($tempFolder);

        if ($successCount === 0) {
            // Hapus zip kosong
            if (file_exists($zipPath)) {
                unlink($zipPath);
            }
            return back()->with('error', '❌ Tidak ada invoice yang berhasil dibuat. Pastikan semua NIM memiliki laporan pembayaran pending.');
        }

        \Log::info("Bulk export completed: {$successCount} success, {$errorCount} errors");

        // Return dengan info
        $message = "✅ Berhasil membuat {$successCount} invoice.";
        if ($errorCount > 0) {
            $message .= " ({$errorCount} gagal, lihat log untuk detail)";
        }

        // Flash message to session before download
        session()->flash('success', $message);

        return response()->download($zipPath)
            ->deleteFileAfterSend(true);

    } catch (\Exception $e) {
        \Log::error("Bulk export fatal error: " . $e->getMessage());
        \Log::error($e->getTraceAsString());
        
        // Cleanup jika error
        if (isset($tempFolder)) {
            Storage::deleteDirectory($tempFolder);
        }
        if (isset($zipPath) && file_exists($zipPath)) {
            unlink($zipPath);
        }
        
        return back()->with('error', '❌ Terjadi kesalahan saat membuat ZIP. Silakan coba lagi atau hubungi administrator.');
    }
}





    /**
     * Sinkron massal tanpa queue.
     * Browser akan memanggil endpoint sync per status satu per satu.
     * 
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncAll()
    {
        \Log::info("====== DIRECT SYNC ALL REQUESTED ======");

        $pendingStatuses = Status::whereIn('status', ['pending', 'loan_update_failed'])
            ->orderByRaw("CASE WHEN status = 'loan_update_failed' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->get(['id', 'member_id', 'member_name', 'status', 'total_denda']);

        if ($pendingStatuses->isEmpty()) {
            \Log::warning("No pending statuses found, returning...");

            if (request()->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Tidak ada data pending untuk disinkronkan.',
                    'items' => [],
                ]);
            }

            return back()->with('info', 'Tidak ada data pending untuk disinkronkan.');
        }

        $items = $pendingStatuses->map(fn (Status $status) => [
            'id' => $status->id,
            'member_id' => $status->member_id,
            'member_name' => $status->member_name,
            'status' => $status->status,
            'total_denda' => (int) $status->total_denda,
        ])->values();

        if (request()->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Daftar transaksi pending siap disinkronkan langsung dari browser.',
                'items' => $items,
                'total' => $items->count(),
            ]);
        }

        return back()->with('info', 'Sinkron massal sekarang diproses dari browser. Gunakan tombol Sinkron Semua di halaman status.');
    }

}
