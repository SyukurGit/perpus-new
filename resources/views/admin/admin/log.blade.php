@extends('layouts.admin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    {{-- HEADER CARD --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">

            <div class="flex items-start gap-4">
                {{-- Avatar --}}
                <div class="h-12 w-12 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-lg">
                    {{ strtoupper(substr($user->name,0,1)) }}
                </div>

                <div>
                    <h1 class="text-xl font-bold text-slate-800 leading-tight">
                        Log Aktivitas Admin
                    </h1>
                    <p class="text-sm text-slate-500">
                        {{ $user->name }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-xs text-slate-500">Total Aktivitas</p>
                    <p class="text-2xl font-bold text-slate-800">{{ $logs->total() }}</p>
                </div>

                {{-- Back Button --}}
                <a href="{{ route('admin.pengguna.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-blue-600 text-sm font-medium text-slate-700 hover:bg-slate-100 transition">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <--Kembali
                </a>
            </div>
        </div>
    </div>

    {{-- LIST LOG --}}
    <div class="space-y-4">

        @forelse ($logs as $log)
            @php
                $map = [
                    'PAYMENT' => ['icon' => 'fa-money-bill-wave', 'color' => 'emerald'],
                    'SURAT'   => ['icon' => 'fa-file-signature', 'color' => 'blue'],
                    'SETTING' => ['icon' => 'fa-cogs', 'color' => 'amber'],
                ];

                $icon  = $map[$log->module]['icon']  ?? 'fa-info-circle';
                $color = $map[$log->module]['color'] ?? 'slate';
            @endphp

            <div class="bg-white border border-slate-200 rounded-xl p-5 hover:shadow-md transition">
                <div class="grid grid-cols-[40px_1fr_auto] gap-4 items-start">

                    {{-- Icon --}}
                    <div class="h-10 w-10 rounded-full bg-{{ $color }}-100 text-{{ $color }}-600 flex items-center justify-center">
                        <i class="fas {{ $icon }}"></i>
                    </div>

                    {{-- Main --}}
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                {{ $log->module ?? 'SYSTEM' }}
                            </span>

                            <span class="text-xs px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600">
                                {{ $log->action ?? 'LOG' }}
                            </span>
                        </div>

                        <p class="text-sm text-slate-700 leading-relaxed">
                            {{ $log->description }}
                        </p>

                        @if ($log->target_id)
                            <div class="mt-2">
                                @if ($log->module === 'PAYMENT')
                                    <a href="{{ route('admin.laporan.show', $log->target_id) }}"
                                       class="text-xs font-medium text-emerald-600 hover:underline">
                                        Lihat Detail Transaksi →
                                    </a>
                                @elseif ($log->module === 'SURAT' && $log->action !== 'PRINT')
                                    <span class="text-xs text-slate-400 italic">
                                        Surat ID #{{ $log->target_id }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Time --}}
                    <div class="text-xs text-slate-400 font-mono whitespace-nowrap">
                        {{ $log->created_at->format('d M Y') }}<br>
                        {{ $log->created_at->format('H:i:s') }}
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-slate-50 border border-dashed border-slate-300 rounded-xl p-12 text-center">
                <i class="fas fa-history text-3xl text-slate-400 mb-3"></i>
                <p class="text-sm text-slate-600 font-medium">
                    Belum ada aktivitas
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div>
        {{ $logs->links('vendor.pagination.tailwind') }}
    </div>

</div>
@endsection
