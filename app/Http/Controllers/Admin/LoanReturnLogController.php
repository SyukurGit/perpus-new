<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanReturnLog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class LoanReturnLogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');
        $source = $request->input('source', 'all');
        $paymentMethod = $request->input('payment_method', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [20, 50, 100], true) ? $perPage : 20;

        if (!Schema::hasTable('loan_return_logs')) {
            $logs = new LengthAwarePaginator([], 0, $perPage, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
            $sources = collect();
            $schemaMissing = true;

            return view('admin.loan_return_logs.index', compact(
                'logs',
                'search',
                'status',
                'source',
                'sources',
                'paymentMethod',
                'dateFrom',
                'dateTo',
                'perPage',
                'schemaMissing'
            ));
        }

        $query = LoanReturnLog::with('laporanPembayaran')
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('member_id', 'like', "%{$search}%")
                    ->orWhere('member_name', 'like', "%{$search}%")
                    ->orWhere('loan_id', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($status === 'success') {
            $query->where('success', true);
        } elseif ($status === 'failed') {
            $query->where('success', false);
        }

        if ($source !== 'all') {
            $query->where('source', $source);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->paginate($perPage)->withQueryString();

        $sources = LoanReturnLog::query()
            ->whereNotNull('source')
            ->distinct()
            ->orderBy('source')
            ->pluck('source');

        $schemaMissing = false;

        return view('admin.loan_return_logs.index', compact(
            'logs',
            'search',
            'status',
            'source',
            'sources',
            'paymentMethod',
            'dateFrom',
            'dateTo',
            'perPage',
            'schemaMissing'
        ));
    }
}
