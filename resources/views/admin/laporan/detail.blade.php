@extends('layouts.admin')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8">
    {{-- Judul Halaman --}}
    <div class="mb-6">
       <a href="{{ route('admin.laporan.index') }}" 
       class="inline-flex items-center gap-2 text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline mb-3">

        {{-- SVG Back Icon --}}
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>

        <span>Kembali ke Laporan</span>
    </a>

        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-800 tracking-tight">
            Detail Laporan Pembayaran
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Ringkasan dan rincian pembayaran denda untuk peminjaman buku.
        </p>
    </div>

    {{-- Layout 2 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Kolom Kiri: Ringkasan Transaksi --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70 lg:sticky lg:top-6">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h6 class="text-sm font-semibold text-slate-800">
                        Ringkasan Transaksi
                    </h6>

                    {{-- Tombol Export (untuk nanti) --}}
                    <a href="{{ route('admin.laporan.export', ['id' => $laporan->id]) }}"
                       class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 px-3 py-1.5 text-xs font-medium text-white shadow-sm hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-emerald-500 transition">
                        <i class="fas fa-file-excel text-[11px]"></i>
                        <span>Export Ke Excel</span>
                    </a>
                </div>

                <div class="px-5 py-4 space-y-4">
                    {{-- Tanggal Transaksi --}}
                    <div>
                        <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                            Tanggal Transaksi
                        </span>
                        <span class="mt-1 block text-lg font-semibold text-slate-900">
                            {{ $laporan->created_at->format('d M Y, H:i') }}
                        </span>
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-3">
                        {{-- Nama Peminjam --}}
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                Nama Peminjam
                            </span>
                            <span class="mt-1 block text-base font-semibold text-slate-900">
                                {{ $laporan->member_name }}
                            </span>
                        </div>

                        {{-- NIM --}}
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                NIM (Member ID)
                            </span>
                            <span class="mt-1 inline-flex rounded-md bg-slate-50 px-2.5 py-1 text-sm font-mono text-slate-800 border border-slate-200">
                                {{ $laporan->member_id }}
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-3">
                        {{-- Metode Pembayaran --}}
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                Metode Pembayaran
                            </span>
                            <div class="mt-1">
                                @if ($laporan->metode_pembayaran == 'offline')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                        Offline
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                        Online
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Status Pembayaran --}}
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                Status Pembayaran
                            </span>
                            <div class="mt-1">
                                @if ($laporan->status_pembayaran == 'completed')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                        Completed
                                    </span>
                                @elseif ($laporan->status_pembayaran == 'loan_update_failed')
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                        Update Loan Gagal
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                                        Pending
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-2">
                        {{-- Total Denda Asli --}}
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">
                                Total Denda Asli
                            </span>
                            <span class="font-semibold text-slate-800">
                                Rp {{ number_format($laporan->total_denda_asli, 0, ',', '.') }}
                            </span>
                        </div>

                        {{-- Total Diskon --}}
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">
                                Total Diskon
                            </span>
                            <span class="font-semibold text-sky-600">
                                - Rp {{ number_format($laporan->total_diskon, 0, ',', '.') }}
                            </span>
                        </div>

                        {{-- Total Final --}}
                        <div class="mt-3 pt-3 border-t border-slate-200 flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-900">
                                TOTAL FINAL
                            </span>
                            <span class="text-2xl font-extrabold text-rose-600">
                                Rp {{ number_format($laporan->total_denda_final, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Rincian Item --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h6 class="text-sm font-semibold text-slate-800">
                        Rincian Item ({{ count($laporan->items) }} Buku)
                    </h6>
                </div>

                <div class="px-5 py-4">
                    @foreach($laporan->items as $item)
                        <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            {{-- Judul & Kode Buku --}}
                            <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1.5">
                                <h5 class="text-base sm:text-lg font-semibold text-slate-900">
                                    {{ $item->title }}
                                </h5>
                                <p class="text-xs font-mono text-slate-500">
                                    {{ $item->item_code }}
                                </p>
                            </div>

                            {{-- Tanggal Pinjam / Jatuh Tempo / Kembali / Keterlambatan --}}
                            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                                <div>
                                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                        Tanggal Pinjam
                                    </span>
                                    <span class="mt-0.5 block text-slate-800">
                                        {{ \Carbon\Carbon::parse($item->loan_date)->format('d M Y') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                        Tanggal Jatuh Tempo
                                    </span>
                                    <span class="mt-0.5 block text-slate-800">
                                        {{ \Carbon\Carbon::parse($item->due_date)->format('d M Y') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                        Tanggal Kembali
                                    </span>
                                    <span class="mt-0.5 block text-slate-800">
                                        {{ \Carbon\Carbon::parse($item->return_date)->format('d M Y') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                        Total Keterlambatan
                                    </span>
                                    <span class="mt-0.5 inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                        {{ $item->keterlambatan }} Hari
                                    </span>
                                </div>
                            </div>

                            {{-- Keterangan --}}
                            @if ($item->keterangan)
                                <div class="mt-3 text-xs text-slate-500 italic bg-slate-100/50 rounded px-3 py-1.5">
                                    {{ $item->keterangan }}
                                </div>
                            @endif

                            {{-- Rincian Harga --}}
                            <div class="mt-3 border-t border-slate-200 pt-3 space-y-1.5 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">
                                        Harga Denda Asli
                                    </span>
                                    <span class="font-semibold text-slate-800">
                                        Rp {{ number_format($item->denda_asli, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">
                                        Diskon Diberikan
                                    </span>
                                    <span class="font-semibold text-sky-600">
                                        - Rp {{ number_format($item->diskon_per_item, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="mt-2 pt-2 border-t border-slate-200 flex items-center justify-between">
                                    <span class="text-sm font-semibold text-slate-900">
                                        Harga Final Item
                                    </span>
                                    <span class="text-sm font-extrabold text-rose-600">
                                        Rp {{ number_format($item->denda_final, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
