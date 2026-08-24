@extends('layouts.admin')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Monitoring Loan API</p>
            <h1 class="mt-1 text-2xl font-semibold text-slate-950">Riwayat Update Loan</h1>
            <p class="mt-2 text-sm text-slate-600">Read-only log setiap percobaan update buku kembali ke Loan API.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600 shadow-sm">
            Total tampil: <span class="font-bold text-slate-950">{{ $logs->total() }}</span>
        </div>
    </div>

    @if($schemaMissing ?? false)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Tabel log belum tersedia. Jalankan migrasi database agar riwayat update Loan dapat dicatat dan ditampilkan.
        </div>
    @endif

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="{{ route('admin.loan-return-logs.index') }}" method="GET" class="grid gap-4 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <label for="search" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Cari</label>
                <input id="search" name="search" type="search" value="{{ $search }}" placeholder="NIM, nama, loan ID, kode buku, judul..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                <select id="status" name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="success" {{ $status === 'success' ? 'selected' : '' }}>Berhasil</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Gagal</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="payment_method" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Metode</label>
                <select id="payment_method" name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="all" {{ $paymentMethod === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="offline" {{ $paymentMethod === 'offline' ? 'selected' : '' }}>Offline</option>
                    <option value="online" {{ $paymentMethod === 'online' ? 'selected' : '' }}>Online</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="source" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Source</label>
                <select id="source" name="source" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="all" {{ $source === 'all' ? 'selected' : '' }}>Semua</option>
                    @foreach($sources as $sourceOption)
                        <option value="{{ $sourceOption }}" {{ $source === $sourceOption ? 'selected' : '' }}>{{ str_replace('_', ' ', $sourceOption) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="per_page" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Baris</label>
                <select id="per_page" name="per_page" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="20" {{ $perPage === 20 ? 'selected' : '' }}>20</option>
                    <option value="50" {{ $perPage === 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ $perPage === 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="date_from" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Dari</label>
                <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="lg:col-span-2">
                <label for="date_to" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Sampai</label>
                <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div class="flex items-end gap-2 lg:col-span-8">
                <button type="submit" class="rounded-xl bg-slate-950 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
                <a href="{{ route('admin.loan-return-logs.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Buku</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Source</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Response</th>
                        <th class="px-4 py-3 text-right">Laporan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($logs as $log)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">
                                {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}
                                <div class="text-xs text-slate-400">{{ $log->created_at?->timezone('Asia/Jakarta')->format('H:i:s') }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-slate-950">{{ $log->member_id ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $log->member_name ?? '-' }}</div>
                            </td>
                            <td class="min-w-[260px] px-4 py-4">
                                <div class="font-semibold text-slate-950">{{ $log->title ?? 'Judul tidak tersedia' }}</div>
                                <div class="mt-1 text-xs text-slate-500">Loan: {{ $log->loan_id }} • Kode: {{ $log->item_code ?? '-' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ strtoupper($log->payment_method ?? '-') }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ str_replace('_', ' ', $log->source ?? '-') }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                @if($log->success)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Berhasil</span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Gagal</span>
                                @endif
                                <div class="mt-1 text-xs text-slate-500">HTTP: {{ $log->http_status ?? '-' }}</div>
                            </td>
                            <td class="min-w-[280px] px-4 py-4 text-xs text-slate-600">
                                @if($log->error_message)
                                    <div class="font-semibold text-red-700">{{ $log->error_message }}</div>
                                @elseif($log->response_body)
                                    <div class="max-w-md truncate">{{ $log->response_body }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                                @if($log->attempted_by)
                                    <div class="mt-1 text-slate-400">Oleh: {{ $log->attempted_by }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                @if($log->laporan_pembayaran_id)
                                    <a href="{{ route('admin.laporan.show', $log->laporan_pembayaran_id) }}" class="font-semibold text-blue-600 hover:underline">#{{ $log->laporan_pembayaran_id }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada log update Loan API.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-4 py-3">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
