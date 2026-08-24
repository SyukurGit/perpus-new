@extends('layouts.admin')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8">

    @php
        $previousYear = $selectedYear - 1;
        $nextYear = $selectedYear + 1;
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">
                Laporan Pendapatan
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Grafik dan export uang masuk denda perpustakaan tahun {{ $selectedYear }} berdasarkan transaksi completed.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.laporan.pendapatan', ['year' => $previousYear]) }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                <span>&larr;</span>
                <span>{{ $previousYear }}</span>
            </a>

            <div class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-1.5 text-sm font-semibold text-white">
                {{ $selectedYear }}
            </div>

            <a href="{{ route('admin.laporan.pendapatan', ['year' => $nextYear]) }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                <span>{{ $nextYear }}</span>
                <span>&rarr;</span>
            </a>

            <a href="{{ route('admin.dashboard.index') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-blue-600 bg-blue-600 px-3 py-1.5 text-sm font-medium text-white transition hover:border-blue-400 hover:bg-blue-400">
                <span class="text-base text-white">&larr;</span>
                <span>Dashboard</span>
            </a>
        </div>

    </div>

    @if (session('info'))
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
            {{ session('info') }}
        </div>
    @endif

    {{-- Card Grafik --}}
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm">
        <div class="px-4 sm:px-5 py-3 sm:py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h6 class="text-sm font-semibold text-slate-900">
                    Grafik Uang Masuk Bulanan {{ $selectedYear }}
                </h6>
                <p class="mt-0.5 text-xs text-slate-500">
                    Periode Januari sampai Desember {{ $selectedYear }}, hanya menghitung pembayaran dengan status completed.
                </p>
            </div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="h-[360px] sm:h-[400px]">
                <canvas id="myBarChart"></canvas>
            </div>
        </div>
    </div>

    @php
        $total12Months = collect($monthlySummaries)->sum('total');
        $totalTransactions = collect($monthlySummaries)->sum('transaction_count');
        $totalItems = collect($monthlySummaries)->sum('item_count');
    @endphp

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Total {{ $selectedYear }}</p>
            <p class="mt-2 text-2xl font-bold text-emerald-950">Rp {{ number_format($total12Months, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Transaksi Completed</p>
            <p class="mt-2 text-2xl font-bold text-sky-950">{{ number_format($totalTransactions) }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Item/Buku Denda</p>
            <p class="mt-2 text-2xl font-bold text-amber-950">{{ number_format($totalItems) }}</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Download Laporan Bulanan {{ $selectedYear }}</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Satu tahun dipisah menjadi 12 bulan supaya halaman tetap ringkas dan mudah dibaca.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex w-fit rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                        Completed only
                    </span>
                    <a href="{{ route('admin.laporan.pendapatan', ['year' => now()->format('Y')]) }}"
                       class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-200">
                        Tahun berjalan
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($monthlySummaries as $summary)
                <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 transition hover:border-emerald-200 hover:bg-white hover:shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $summary['label'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $summary['transaction_count'] }} transaksi · {{ $summary['item_count'] }} item</p>
                        </div>
                        @if($summary['transaction_count'] > 0)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Ada data</span>
                        @else
                            <span class="rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-500">Kosong</span>
                        @endif
                    </div>

                    <div class="mt-4 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Uang Masuk</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format($summary['total'], 0, ',', '.') }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-600">
                            <div class="rounded-lg bg-slate-50 p-2">
                                <p class="text-slate-400">Online</p>
                                <p class="font-semibold text-slate-800">Rp {{ number_format($summary['online_total'], 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-2">
                                <p class="text-slate-400">Offline</p>
                                <p class="font-semibold text-slate-800">Rp {{ number_format($summary['offline_total'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        @if($summary['transaction_count'] > 0)
                            <a href="{{ $summary['download_url'] }}"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                <i class="fas fa-file-excel text-xs"></i>
                                <span>Download Excel</span>
                            </a>
                        @else
                            <button type="button" disabled
                                    class="inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-400">
                                Tidak ada data
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection

{{-- Push script Chart.js untuk halaman ini --}}
@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Ambil data dari controller
    const chartLabels = {!! $chartLabels !!};
    const chartData   = {!! $chartData !!};

    const ctx = document.getElementById("myBarChart");
    if (ctx) {
        const myBarChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels, // Contoh: "Nov 2025", "Des 2025", ...
                datasets: [{
                    label: "Total Pendapatan",
                    backgroundColor: "rgba(37, 99, 235, 1)",   // biru soft
                    hoverBackgroundColor: "rgba(37, 99, 235, 0.55)",
                    borderColor: "rgba(37, 99, 235, 1)",
                    borderWidth: 1,
                    data: chartData, // Contoh: 0, 0, 50000, ...
                    maxBarThickness: 40,
                }],
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                layout: {
                    padding: { left: 10, right: 25, top: 20, bottom: 10 }
                },
                scales: {
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            maxTicksLimit: 12,
                            color: "#6b7280", // slate-500
                            font: { size: 11 }
                        }
                    },
                    y: {
                        ticks: {
                            min: 0,
                            maxTicksLimit: 6,
                            padding: 10,
                            color: "#6b7280",
                            font: { size: 11 },
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        },
                        grid: {
                            color: "rgb(241, 245, 249)",        // slate-100
                            zeroLineColor: "rgb(241, 245, 249)",
                            drawBorder: false,
                            borderDash: [3],
                            zeroLineBorderDash: [3]
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: "rgb(255, 255, 255)",
                        titleColor: "#111827", // slate-900
                        bodyColor: "#4b5563",  // slate-600
                        borderColor: "#e5e7eb", // slate-200
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(tooltipItem) {
                                let label = tooltipItem.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += 'Rp ' + new Intl.NumberFormat('id-ID').format(tooltipItem.raw);
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
