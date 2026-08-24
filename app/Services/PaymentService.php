<?php

namespace App\Services;

use App\Models\LaporanPembayaran;
use App\Models\LoanReturnLog;
use App\Models\Status;
use App\Models\AdminLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\LoanService; 

class PaymentService
{
    protected $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    public function finalizePayment(LaporanPembayaran $laporan, ?Status $status = null, string $source = 'payment_finalize'): bool
    {
        $laporan->loadMissing('items');
        $loanUpdate = $this->returnLoanItems($laporan, $source);
        $finalStatus = $this->loanUpdateStatus($loanUpdate);

        DB::transaction(function () use ($laporan, $status, $finalStatus, $loanUpdate) {

            // 1. Update Status Laporan
            $laporan->update([
                'status_pembayaran' => $finalStatus
            ]);

            // 2. Update hanya status sinkronisasi yang terkait transaksi ini.
            $statusToUpdate = $status;

            if (!$statusToUpdate) {
                $statusToUpdate = Status::where('laporan_pembayaran_id', $laporan->id)
                    ->where('status', '!=', 'completed')
                    ->latest()
                    ->first();
            }

            if (!$statusToUpdate) {
                $statusToUpdate = Status::whereNull('laporan_pembayaran_id')
                    ->where('member_id', $laporan->member_id)
                    ->where('total_denda', $laporan->total_denda_final)
                    ->where('status', '!=', 'completed')
                    ->latest()
                    ->first();
            }

            if ($statusToUpdate) {
                $statusToUpdate->update([
                    'laporan_pembayaran_id' => $statusToUpdate->laporan_pembayaran_id ?: $laporan->id,
                    'status' => $finalStatus,
                ]);

                Log::info("Status table updated after payment finalization", [
                    'status_id' => $statusToUpdate->id,
                    'laporan_id' => $laporan->id,
                    'member_id' => $laporan->member_id,
                    'status' => $finalStatus,
                ]);
            } else {
                Log::warning("No matching status row found during payment finalization", [
                    'laporan_id' => $laporan->id,
                    'member_id' => $laporan->member_id,
                    'total' => $laporan->total_denda_final,
                ]);
            }

            // 3. Catat Log Admin
            \App\Services\LogActivity::record(
                'PAYMENT', 
                'CREATE', 
                "Memproses pembayaran {$laporan->metode_pembayaran} (Rp " . number_format($laporan->total_denda_final) . ") untuk NIM: {$laporan->member_id} - {$laporan->member_name}",
                $laporan->id,
                [
                    'metode' => $laporan->metode_pembayaran,
                    'total' => $laporan->total_denda_final,
                    'status_pembayaran' => $finalStatus,
                    'loan_update_success' => $loanUpdate['success'],
                    'loan_update_failed' => $loanUpdate['failed'],
                    'loan_update_total' => $loanUpdate['processed'],
                ]
            );

        });

        return $finalStatus === 'completed';
    }

    public function retryLoanUpdate(LaporanPembayaran $laporan, ?Status $status = null, string $source = 'loan_update_retry'): bool
    {
        $laporan->loadMissing('items');
        $loanUpdate = $this->returnLoanItems($laporan, $source, true);
        $finalStatus = $this->loanUpdateStatus($loanUpdate);

        DB::transaction(function () use ($laporan, $status, $finalStatus, $loanUpdate) {
            $laporan->update([
                'status_pembayaran' => $finalStatus,
            ]);

            $statusToUpdate = $status;

            if (!$statusToUpdate) {
                $statusToUpdate = Status::where('laporan_pembayaran_id', $laporan->id)
                    ->where('status', '!=', 'completed')
                    ->latest()
                    ->first();
            }

            if ($statusToUpdate) {
                $statusToUpdate->update([
                    'laporan_pembayaran_id' => $statusToUpdate->laporan_pembayaran_id ?: $laporan->id,
                    'status' => $finalStatus,
                ]);
            }

            \App\Services\LogActivity::record(
                'PAYMENT',
                'UPDATE',
                "Retry update Loan API untuk pembayaran online NIM: {$laporan->member_id} - {$laporan->member_name}",
                $laporan->id,
                [
                    'status_pembayaran' => $finalStatus,
                    'loan_update_success' => $loanUpdate['success'],
                    'loan_update_failed' => $loanUpdate['failed'],
                    'loan_update_skipped' => $loanUpdate['skipped'],
                    'loan_update_total' => $loanUpdate['processed'],
                ]
            );
        });

        return $finalStatus === 'completed';
    }

    private function returnLoanItems(LaporanPembayaran $laporan, string $source, bool $skipSuccessful = false): array
    {
        $successCount = 0;
        $failCount = 0;
        $processedCount = 0;
        $skippedCount = 0;

        foreach ($laporan->items as $item) {
            if (!$item->loan_id) {
                continue;
            }

            $processedCount++;

            if ($skipSuccessful && $this->loanItemAlreadyReturned($item->id, $item->loan_id)) {
                $successCount++;
                $skippedCount++;
                continue;
            }

            $result = $this->loanService->returnLoan($item->loan_id, [
                'laporan_pembayaran_id' => $laporan->id,
                'laporan_item_id' => $item->id,
                'member_id' => $laporan->member_id,
                'member_name' => $laporan->member_name,
                'item_code' => $item->item_code,
                'title' => $item->title,
                'return_date' => $item->return_date,
                'payment_method' => $laporan->metode_pembayaran,
                'source' => $source,
            ]);

            if ($result) {
                $successCount++;
            } else {
                $failCount++;
            }
        }

        return [
            'success' => $successCount,
            'failed' => $failCount,
            'processed' => $processedCount,
            'skipped' => $skippedCount,
        ];
    }

    private function loanUpdateStatus(array $loanUpdate): string
    {
        return $loanUpdate['failed'] === 0 && $loanUpdate['processed'] > 0
            ? 'completed'
            : 'loan_update_failed';
    }

    private function loanItemAlreadyReturned(int $laporanItemId, string $loanId): bool
    {
        return LoanReturnLog::where('laporan_item_id', $laporanItemId)
            ->where('loan_id', (string) $loanId)
            ->where('success', true)
            ->exists();
    }
}
