@extends('layouts.admin')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-800 tracking-tight">
            Dashboard
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Ringkasan aktivitas pembayaran denda perpustakaan.
        </p>
    </div>

    {{-- Kartu Statistik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-6">

        {{-- Total Pendapatan (Semua Waktu) --}}
        <a href="{{ route('admin.laporan.pendapatan') }}"
           class="group bg-white rounded-2xl border border-blue-200 shadow-sm hover:shadow-md transition-shadow duration-150">
            <div class="p-4 sm:p-5 flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-blue-600 uppercase">
                        Total Pendapatan (Semua Waktu)
                    </p>
                    <p class="mt-2 text-xl font-semibold text-slate-900">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 group-hover:text-blue-600">
                        Lihat detail pendapatan
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full  text-blue-500">
                    <i class="fas fa-calendar text-lg"></i>
                </div>
            </div>
        </a>

        {{-- Pendapatan Hari Ini --}}
        
        <div class="bg-white rounded-2xl border border-blue-200 shadow-sm">
            <div class="p-4 sm:p-5 flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-emerald-600 uppercase">
                        Total Pendapatan (Hari Ini)
                    </p>
                    <p class="mt-2 text-xl font-semibold text-slate-900">
                        Rp {{ number_format($revenueToday, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Pembayaran yang tercatat hari ini
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full  text-emerald-500">
                    <i class="fas fa-dollar-sign text-lg"></i>
                </div>
            </div>
        </div>

        {{-- Denda Aktif (Siap Proses) --}}
        <a href="{{ route('admin.daftar_denda.index') }}" 
   class="group bg-white rounded-2xl border border-blue-200 shadow-sm hover:shadow-md transition-shadow duration-150 block">
    <div class="p-4 sm:p-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold tracking-wide text-red-600 uppercase">
                Denda Aktif (Siap Proses)
            </p>
            <p class="mt-2 text-xl font-semibold text-slate-900">
                {{ number_format($liveFinesCount) }}
            </p>
            <p class="mt-1 text-xs text-slate-500 group-hover:text-blue-600">
                Peminjam dengan denda yang belum diproses
            </p>
        </div>

        <div class="flex h-12 w-12 items-center justify-center rounded-full text-sky-500">
            <i class="fas fa-clipboard-list text-lg"></i>
        </div>
    </div>
</a>


{{-- online pending --}}
      <a href="{{ route('admin.status.index') }}" 
   class="group bg-white rounded-2xl border border-blue-200 shadow-sm hover:shadow-md transition-shadow duration-150 block">
    <div class="p-4 sm:p-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold tracking-wide text-amber-600 uppercase">
                Transaksi Pending (Edlink/Online)
            </p>
            <p class="mt-2 text-xl font-semibold text-slate-900">
                {{ number_format($pendingTransactions) }}
            </p>
            <p class="mt-1 text-xs text-slate-500 group-hover:text-blue-600">
                Menunggu konfirmasi dari Edlink/pembayaran online
            </p>
        </div>

      {{-- LOGO EDLINK --}}
<div class="flex h-12 w-12 items-center justify-center rounded-full overflow-visible">
    <img src="{{ asset('images/edlinklogo.png') }}" 
         alt="Edlink Logo"
         class="h-12 w-12 object-contain scale-[3] -translate-x-8 -translate-y-8">
</div>




    </div>
</a>



    </div>

    {{-- Grid Bawah: Grafik & Aktivitas --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Grafik Pendapatan 7 Hari Terakhir --}}
        <div class="xl:col-span-2">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm">
                <div class="px-4 sm:px-5 py-3 sm:py-4 flex items-center justify-between border-b border-slate-100">
                    <div>
                        <h6 class="text-sm font-semibold text-slate-800">
                            Pendapatan 7 Hari Terakhir
                        </h6>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Rekap total pendapatan denda per hari.
                        </p>
                    </div>
                    <a href="{{ route('admin.laporan.pendapatan') }}"
                       class="text-xs font-medium text-blue-600 hover:text-blue-700 hover:underline">
                        Lihat Detail &rarr;
                    </a>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="h-72 sm:h-80">
                        <canvas id="myAreaChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Aktivitas Terkini --}}
       {{-- START: LOG FEED DINAMIS --}}
<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm">
    
    {{-- Header Card --}}
    <div class="px-4 sm:px-5 py-3 sm:py-4 border-b border-slate-100">
        <h6 class="text-sm font-semibold text-slate-800">
            Aktivitas Terkini
        </h6>
        <p class="mt-0.5 text-xs text-slate-500">
            Log aktivitas admin & sistem terbaru.
        </p>
    </div>

    {{-- Body --}}
    <div class="p-4 sm:p-5">
        <div class="space-y-6 relative border-l border-slate-200 ml-2">

            @forelse($recentLogs as $log)
                <div class="relative pl-6">

                    {{-- Dot Indikator --}}
                    @php
                        $dotColor = 'bg-slate-300';
                        if($log->module === 'PAYMENT') $dotColor = 'bg-emerald-500';
                        elseif($log->module === 'SURAT') $dotColor = 'bg-blue-500';
                        elseif($log->module === 'SETTING') $dotColor = 'bg-amber-500';
                    @endphp

                    <div
                        class="absolute -left-[6px] top-1 h-3 w-3 rounded-full {{ $dotColor }}
                               border border-white shadow-sm">
                    </div>

                    {{-- Module + Action --}}
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            {{ $log->module }} • {{ $log->action }}
                        </span>
                    </div>

                    {{-- Timestamp --}}
                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">
                        {{ $log->created_at->format('d M Y • H:i:s') }}
                    </p>

                    {{-- Description --}}
                    <p class="mt-1 text-sm font-medium text-slate-800 leading-snug">
                        {{ $log->description }}
                    </p>

                    {{-- Optional Action --}}
                    @if($log->module === 'PAYMENT' && $log->target_id)
                        <a href="{{ route('admin.laporan.show', $log->target_id) }}"
                           class="inline-flex items-center gap-1 text-xs text-emerald-600
                                  font-medium mt-2 hover:underline">
                            Lihat Struk Transaksi
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    @elseif($log->module === 'SURAT' && $log->action === 'PRINT')
                        <span class="block mt-2 text-xs text-slate-400 italic">
                            Surat telah diunduh.
                        </span>
                    @endif

                    {{-- Admin --}}
                    <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                        <i class="fas fa-user-circle"></i>
                        {{ $log->admin->name ?? 'System' }}
                    </div>
                </div>
            @empty
                <div class="pl-6 text-sm text-slate-400 italic">
                    Belum ada aktivitas tercatat.
                </div>
            @endforelse

        </div>
    </div>
</div>
{{-- END: LOG FEED DINAMIS --}}


    </div>

</div>
@endsection

@push('scripts')
<script>
// Menunggu dokumen siap
document.addEventListener("DOMContentLoaded", function() {

    // Ambil data yang sudah kita 'json_encode' dari controller
    const chartLabels = {!! $chartLabels !!};
    const chartData   = {!! $chartData !!};

    // Konfigurasi Chart.js
    var ctx = document.getElementById("myAreaChart");
    if (ctx) { // Hanya jalankan jika elemen canvas-nya ada
        var myLineChart = new Chart(ctx, {
            type: 'line', // Kita pakai line chart agar lebih rapi
            data: {
                labels: chartLabels, // Label sumbu X (Tgl 1, Tgl 2, ...)
                datasets: [{
                    label: "Pendapatan",
                    lineTension: 0.3,
                    backgroundColor: "rgba(78, 115, 223, 0.05)",
                    borderColor: "rgba(78, 115, 223, 1)",
                    pointRadius: 3,
                    pointBackgroundColor: "rgba(78, 115, 223, 1)",
                    pointBorderColor: "rgba(78, 115, 223, 1)",
                    pointHoverRadius: 3,
                    pointHoverBackgroundColor: "rgba(78, 115, 223, 1)",
                    pointHoverBorderColor: "rgba(78, 115, 223, 1)",
                    pointHitRadius: 10,
                    pointBorderWidth: 2,
                    data: chartData, // Data sumbu Y (0, 0, 10000, ...)
                }],
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                layout: {
                    padding: { left: 10, right: 25, top: 25, bottom: 0 }
                },
                scales: {
                    x: { // Menggunakan 'x' untuk Chart.js v3+
                        grid: { display: false, drawBorder: false },
                        ticks: { maxTicksLimit: 7 }
                    },
                    y: { // Menggunakan 'y' untuk Chart.js v3+
                        ticks: {
                            maxTicksLimit: 5,
                            padding: 10,
                            // Format angka sebagai Rupiah
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        },
                        grid: {
                            color: "rgb(234, 236, 244)",
                            zeroLineColor: "rgb(234, 236, 244)",
                            drawBorder: false,
                            borderDash: [2],
                            zeroLineBorderDash: [2]
                        }
                    }
                },
                plugins: {
                    legend: { display: false }, // Sembunyikan legenda
                    tooltip: {
                        backgroundColor: "rgb(255,255,255)",
                        bodyColor: "#858796",
                        titleMarginBottom: 10,
                        titleColor: '#6e707e',
                        titleFont: { weight: 'bold' },
                        borderColor: '#dddfeb',
                        borderWidth: 1,
                        padding: 15,
                        displayColors: false,
                        intersect: false,
                        mode: 'index',
                        callbacks: {
                            label: function(tooltipItem) {
                                var label = tooltipItem.dataset.label || '';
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
