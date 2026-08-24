<?php

namespace App\Services;

use App\Models\LoanReturnLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LoanReturnLogService
{
    public function record(array $data): void
    {
        try {
            if (!Schema::hasTable('loan_return_logs')) {
                return;
            }

            LoanReturnLog::create([
                'laporan_pembayaran_id' => $data['laporan_pembayaran_id'] ?? null,
                'laporan_item_id' => $data['laporan_item_id'] ?? null,
                'loan_id' => (string) ($data['loan_id'] ?? ''),
                'member_id' => $data['member_id'] ?? null,
                'member_name' => $data['member_name'] ?? null,
                'item_code' => $data['item_code'] ?? null,
                'title' => $data['title'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'source' => $data['source'] ?? null,
                'success' => (bool) ($data['success'] ?? false),
                'http_status' => $data['http_status'] ?? null,
                'request_payload' => $data['request_payload'] ?? null,
                'response_body' => isset($data['response_body']) ? Str::limit((string) $data['response_body'], 2000, '...') : null,
                'error_message' => isset($data['error_message']) ? Str::limit((string) $data['error_message'], 2000, '...') : null,
                'attempted_by' => $data['attempted_by'] ?? Auth::user()?->name,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to write Loan return log', [
                'loan_id' => $data['loan_id'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
