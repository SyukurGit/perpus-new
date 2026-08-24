<?php

namespace App\Actions\Checkout;

use App\Models\LaporanPembayaran;
// use App\Models\AdminLog;  <-- HAPUS INI (Sudah tidak perlu)
// use Illuminate\Support\Facades\Auth; <-- HAPUS INI (Sudah dihandle service)
use Illuminate\Support\Facades\DB;
use App\Services\LoanService;

class ProcessOfflinePaymentAction
{
    protected $loanService;

    /**
     * Inject LoanService via Constructor
     */
    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    /**
     * Menangani proses pembayaran OFFLINE (Tunai).
     *
     * @param LaporanPembayaran $laporan
     */
    public function handle(LaporanPembayaran $laporan): bool
    {
        $laporan->loadMissing('items');
        $successCount = 0;
        $failCount = 0;
        $processedCount = 0;

        foreach ($laporan->items as $item) {
            if (empty($item->loan_id)) {
                continue;
            }

            $processedCount++;

            try {
                // Eksekusi POST /opac/loan/{id}/return di luar transaksi database lokal.
                $result = $this->loanService->returnLoan($item->loan_id, [
                    'laporan_pembayaran_id' => $laporan->id,
                    'laporan_item_id' => $item->id,
                    'member_id' => $laporan->member_id,
                    'member_name' => $laporan->member_name,
                    'item_code' => $item->item_code,
                    'title' => $item->title,
                    'return_date' => $item->return_date,
                    'payment_method' => $laporan->metode_pembayaran,
                    'source' => 'offline_payment',
                ]);

                if ($result) {
                    $successCount++;
                    \Log::info("Successfully returned loan_id: {$item->loan_id}");
                } else {
                    $failCount++;
                    \Log::warning("Failed to return loan_id: {$item->loan_id} but continuing");
                }
            } catch (\Exception $e) {
                $failCount++;
                \Log::error("Exception returning loan_id {$item->loan_id}: " . $e->getMessage());
            }
        }

        $isCompleted = $processedCount > 0 && $failCount === 0;
        DB::transaction(function () use ($laporan, $isCompleted, $successCount, $failCount, $processedCount) {
            if ($isCompleted) {
                $laporan->update([
                    'status_pembayaran' => 'completed',
                ]);
            }

            \App\Services\LogActivity::record(
                'PAYMENT',
                'OFFLINE',
                ($isCompleted ? 'Menyelesaikan' : 'Membatalkan') . " pembayaran Tunai (Offline) Rp " . number_format($laporan->total_denda_final) . " dari NIM: {$laporan->member_id}",
                $isCompleted ? $laporan->id : null,
                [
                    'total' => $laporan->total_denda_final,
                    'metode' => 'offline',
                    'status_pembayaran' => $isCompleted ? 'completed' : 'cancelled_loan_update_failed',
                    'loan_update_success' => $successCount,
                    'loan_update_failed' => $failCount,
                    'loan_update_total' => $processedCount,
                ]
            );

            if (!$isCompleted) {
                $laporan->delete();
            }
        });

        \Log::info("Return loan summary: {$successCount} success, {$failCount} failed out of " . $laporan->items->count() . " items");

        return $isCompleted;
    }
}
