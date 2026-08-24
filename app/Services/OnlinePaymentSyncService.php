<?php

namespace App\Services;

use App\Models\Status;
use Illuminate\Support\Facades\Log;

class OnlinePaymentSyncService
{
    public function __construct(
        private readonly EdLinkService $edLinkService,
        private readonly PaymentService $paymentService
    ) {}

    public function syncStatus(Status $status, string $source = 'direct_sync'): array
    {
        $status->loadMissing('laporanPembayaran');

        if ($status->status === 'completed') {
            return $this->result(true, 'already_completed', 'Transaksi ini sudah completed sebelumnya.', 'info', $status);
        }

        $laporan = $status->resolvePendingLaporanPembayaran();
        if (!$laporan) {
            return $this->result(false, 'local_laporan_missing', 'Laporan pembayaran lokal tidak ditemukan atau sudah tidak pending.', 'error', $status);
        }

        if ($status->status === 'loan_update_failed') {
            $finalized = $this->paymentService->retryLoanUpdate($laporan, $status, $source);
            $status->refresh();

            if ($finalized) {
                return $this->result(true, 'loan_retry_completed', 'Denda berhasil dihapus dari sistem perpustakaan. Status pembayaran sekarang completed.', 'success', $status);
            }

            return $this->result(false, 'loan_update_failed', 'Pembayaran sudah lunas, tetapi update denda ke API perpustakaan masih gagal. Cek Riwayat Update Loan.', 'error', $status);
        }

        $check = $this->edLinkService->checkPaymentStatusDetailed(
            $status->member_id,
            $status->id_periode,
            $status->total_denda
        );

        $sevimaStatus = $check['status'] ?? 'error_api';

        if ($sevimaStatus === 'paid') {
            $finalized = $this->paymentService->finalizePayment($laporan, $status, $source);
            $status->refresh();

            if ($finalized) {
                return $this->result(true, 'paid_completed', 'Pembayaran lunas di Sevima dan denda berhasil diselesaikan di API perpustakaan.', 'success', $status);
            }

            return $this->result(false, 'loan_update_failed', 'Pembayaran sudah lunas di Sevima, tetapi update denda ke API perpustakaan gagal. Cek Riwayat Update Loan.', 'error', $status);
        }

        if ($sevimaStatus === 'unpaid') {
            return $this->result(false, 'unpaid', $check['message'] ?? 'Invoice ditemukan di Sevima, tetapi belum lunas.', 'warning', $status);
        }

        if ($sevimaStatus === 'not_found') {
            return $this->result(false, 'not_found', $check['message'] ?? 'Invoice belum ditemukan di Sevima.', 'warning', $status);
        }

        $type = $check['type'] ?? 'api_error';
        $message = $check['message'] ?? 'Gagal mengecek pembayaran ke Sevima.';

        Log::warning('Direct online payment sync failed before finalization', [
            'status_id' => $status->id,
            'member_id' => $status->member_id,
            'state' => $type,
            'message' => $message,
        ]);

        return $this->result(false, 'sevima_' . $type, $message, 'error', $status);
    }

    private function result(bool $ok, string $state, string $message, string $level, Status $status): array
    {
        return [
            'ok' => $ok,
            'state' => $state,
            'level' => $level,
            'message' => $message,
            'status_id' => $status->id,
            'member_id' => $status->member_id,
            'member_name' => $status->member_name,
            'current_status' => $status->status,
        ];
    }
}
