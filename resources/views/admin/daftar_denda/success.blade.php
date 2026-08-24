@extends('layouts.admin')

@section('content')
<div class="w-full min-h-[70vh] flex items-center justify-center px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl w-full">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70">
            <div class="p-6 sm:p-8">

                {{-- Ikon & Judul --}}
                <div class="text-center mb-6">
                    <div class="mb-4 flex justify-center">
                        <div class="inline-flex items-center justify-center rounded-full bg-emerald-50 p-3">
                            <i class="fas fa-check-circle text-emerald-500 text-5xl"></i>
                        </div>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 mb-2">
                        Transaksi Offline Berhasil
                    </h1>
                    <p class="text-sm sm:text-base text-slate-500">
                        Pembayaran telah dikonfirmasi dan dicatat dalam sistem.
                    </p>
                </div>

                {{-- Card Ringkasan Transaksi --}}
                <div class="rounded-2xl bg-slate-50 border border-slate-200/70 mb-6">
                    <div class="p-5 sm:p-6">

                        {{-- Info Dasar Transaksi --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                    Nama Peminjam
                                </span>
                                <span class="mt-1 block text-base font-semibold text-slate-900">
                                    {{ $laporan->member_name }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                    NIM (Member ID)
                                </span>
                                <span class="mt-1 inline-flex rounded-md bg-white px-2.5 py-1 text-sm font-mono text-slate-900 border border-slate-200">
                                    {{ $laporan->member_id }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                    Waktu Transaksi
                                </span>
                                <span class="mt-1 block text-sm font-medium text-slate-900">
                                    {{ $laporan->created_at->format('d M Y, H:i') }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                    ID Struk / Laporan
                                </span>
                                <span class="mt-1 inline-flex rounded-md bg-white px-2.5 py-1 text-sm font-mono text-slate-900 border border-slate-200">
                                    #{{ $laporan->id }}
                                </span>
                            </div>
                        </div>

                        <div class="border-t border-slate-200 my-4"></div>

                        {{-- Rincian Item --}}
                        <h5 class="text-sm sm:text-base font-semibold text-slate-800 mb-3">
                            Rincian Item ({{ count($laporan->items) }} Buku)
                        </h5>

                        <div class="space-y-3 mb-3">
                            @foreach($laporan->items as $item)
                                <div class="flex items-start justify-between gap-3 rounded-xl bg-white border border-slate-200 px-4 py-3">
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900">
                                            {{ $item->title }}
                                        </div>
                                        <div class="text-xs font-mono text-slate-500">
                                            {{ $item->item_code }}
                                        </div>
                                        @if ($item->keterangan)
                                            <div class="text-xs text-slate-400 italic mt-0.5">
                                                "{{ $item->keterangan }}"
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-sm font-semibold text-slate-900">
                                        Rp {{ number_format($item->denda_final, 0, ',', '.') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="border-t border-slate-200 mt-4 pt-4">
                            {{-- Ringkasan Keuangan --}}
                            <div class="flex items-center justify-between text-sm mb-2">
                                <span class="text-slate-500">
                                    Total Denda Asli
                                </span>
                                <span class="font-semibold text-slate-900">
                                    Rp {{ number_format($laporan->total_denda_asli, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-sm mb-2">
                                <span class="text-slate-500">
                                    Total Diskon
                                </span>
                                <span class="font-semibold text-sky-600">
                                    - Rp {{ number_format($laporan->total_diskon, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="mt-3 pt-3 border-t border-slate-200 flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-900">
                                    TOTAL DIBAYAR
                                </span>
                                <span class="text-2xl font-extrabold text-emerald-600">
                                    Rp {{ number_format($laporan->total_denda_final, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('admin.laporan.index') }}"
                       class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-blue-500 transition">
                        <i class="fas fa-file-invoice-dollar mr-2 text-xs"></i>
                        <span>Lihat Laporan</span>
                    </a>

                    <a href="{{ route('admin.daftar_denda.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-slate-200 transition">
                        <span>Kembali ke Daftar Denda</span>
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
