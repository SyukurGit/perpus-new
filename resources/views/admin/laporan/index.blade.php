@extends('layouts.admin')

@section('content')
<div class="w-full px-4 sm:px-6 lg:px-8">
    {{-- Judul Halaman --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-800 tracking-tight">
                Laporan Pembayaran
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Riwayat transaksi pembayaran denda perpustakaan.
            </p>
        </div>

        <a href="{{ route('admin.laporan.pendapatan') }}"
           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 sm:w-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6h6v6m-9 4h12a2 2 0 002-2V7l-5-5H6a2 2 0 00-2 2v15a2 2 0 002 2z"/>
            </svg>
            <span>Laporan Bulanan</span>
        </a>
    </div>

    {{--
      --- PANEL AKSI: Cari & Sinkronisasi (VERSI RAPIH & UX DITINGKATKAN) ---
      Fokus perbaikan:
      - Tata letak form jadi compact dan rapi
      - Tombol "Cari" dipindah tepat di samping input NIM
      - Kontrol lain (sort, metode, per_page) dirapikan sebagai grup dropdown
      - Tombol Reset & Refresh tetap ada dan konsisten
    --}}
    <div class="mb-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200/70 p-4 sm:p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center">

                {{-- Kiri: Form Pencarian & Filter --}}
                <div class="w-full lg:flex-1">
                    <form action="{{ route('admin.laporan.index') }}" method="GET"
                          class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center">

                        {{-- Input + Cari + Reset --}}
                        <div class="flex w-full sm:w-auto flex-1 gap-2 items-center">
                            <label for="search_nim" class="sr-only">Cari NIM</label>

                            <div class="relative flex-1 min-w-[220px]">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                                    </svg>
                                </span>
                                <input type="text" name="search_nim" id="search_nim"
                                       class="form-input w-full rounded-lg border border-slate-300 bg-slate-50 text-slate-900 pl-9 pr-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500"
                                       placeholder="Cari NIM..." value="{{ $searchNim ?? '' }}">
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-4 py-2 shadow-sm transition">
                                <i class="fas fa-search fa-xs"></i>
                                <span class="hidden sm:inline">Cari</span>
                            </button>

                            @if ($searchNim || $currentMethod !== 'all' || $currentSort !== 'desc' || $currentPerPage != 20)
                                <a href="{{ route('admin.laporan.index') }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-medium text-sm px-3 py-2 shadow-sm transition">
                                    <i class="fas fa-times fa-xs"></i>
                                    <span class="hidden sm:inline">Reset</span>
                                </a>
                            @endif
                        </div>

                        {{-- Dropdown filters --}}
                        <div class="flex w-full sm:w-auto gap-3 items-center">
                            <select name="sort" onchange="this.form.submit()"
                                    class="w-28 form-select rounded-lg border border-slate-300 bg-slate-50 py-2 text-sm">
                                <option value="desc" {{ $currentSort == 'desc' ? 'selected' : '' }}>Terbaru</option>
                                <option value="asc" {{ $currentSort == 'asc' ? 'selected' : '' }}>Terlama</option>
                            </select>

                            <select name="payment_method" onchange="this.form.submit()"
                                    class="w-40 form-select rounded-lg border border-slate-300 bg-slate-50 py-2 text-sm">
                                <option value="all" {{ $currentMethod == 'all' ? 'selected' : '' }}>Semua Metode</option>
                                <option value="online" {{ $currentMethod == 'online' ? 'selected' : '' }}>Online</option>
                                <option value="offline" {{ $currentMethod == 'offline' ? 'selected' : '' }}>Offline</option>
                            </select>

                            <select name="per_page" onchange="this.form.submit()"
                                    class="w-24 form-select rounded-lg border border-slate-300 bg-slate-50 py-2 text-sm">
                                <option value="20" {{ $currentPerPage == 20 ? 'selected' : '' }}>20</option>
                                <option value="50" {{ $currentPerPage == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ $currentPerPage == 100 ? 'selected' : '' }}>100</option>
                            </select>
                        </div>
                    </form>
                </div>

                {{-- Kanan: Refresh (dipisah jelas) --}}
                <div class="w-full lg:w-auto flex lg:justify-end">
                    <button type="button" onclick="window.location.reload()"
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm px-4 py-2.5 shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <path d="M20.49 9A9 9 0 1 0 21 14.49"></path>
                        </svg>
                        <span>Refresh</span>
                    </button>
                </div>

            </div>
        </div>
    </div>
    </div>

    {{-- Pesan Sukses / Info --}}
    @if (session('success'))
        <div class="mt-3 p-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm border border-emerald-200">
            {{ session('success') }}
        </div>
    @endif

    @if (session('info'))
        <div class="mt-3 p-3 rounded-lg bg-blue-50 text-blue-700 text-sm border border-blue-200">
            {{ session('info') }}
        </div>
    @endif

    {{-- Card Utama (Kode Asli-mu) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60">
        {{-- Header Card (Kode Asli-mu) --}}
        <div class="px-5 py-4 border-b border-slate-200/70 flex items-center justify-between">
            <h6 class="text-base font-semibold text-slate-800">
                Riwayat Transaksi Pembayaran
            </h6>
        </div>

        {{-- Body Card (Kode Asli-mu) --}}
        <div class="px-4 sm:px-5 py-4 sm:py-5">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm text-slate-700">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/80">
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Tanggal
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                NIM
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Nama Peminjam
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Total (Final)
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Metode
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Status
                            </th>
                            <th class="px-3 sm:px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 text-center">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        {{-- Loop Dinamis --}}
                        @forelse ($daftar_laporan as $laporan)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                {{-- 1. Tanggal Transaksi --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    <div class="font-semibold text-slate-800 text-sm">
                                        {{ $laporan->created_at->format('d M Y') }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        {{ $laporan->created_at->format('H:i') }} WIB
                                    </div>
                                </td>

                                {{-- 2. NIM --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    <span class="font-mono text-sm text-slate-800">
                                        {{ $laporan->member_id }}
                                    </span>
                                </td>

                                {{-- 3. Nama Peminjam --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    <span class="text-sm font-medium text-slate-800">
                                        {{ $laporan->member_name }}
                                    </span>
                                </td>

                                {{-- 4. Total Denda Final --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-600">
                                        Rp {{ number_format($laporan->total_denda_final, 0, ',', '.') }}
                                    </span>
                                </td>

                                {{-- 5. Metode Pembayaran --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    @if ($laporan->metode_pembayaran == 'offline')
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                            Offline
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                            Online
                                        </span>
                                    @endif
                                </td>

                                {{-- 6. Status Pembayaran --}}
                                <td class="px-3 sm:px-4 py-3 align-top">
                                    @if ($laporan->status_pembayaran == 'completed')
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                            Completed
                                        </span>
                                    @elseif ($laporan->status_pembayaran == 'pending')
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                            Pending
                                        </span>
                                    @elseif ($laporan->status_pembayaran == 'loan_update_failed')
                                        <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                            Update Loan Gagal
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                            {{ ucfirst($laporan->status_pembayaran) }}
                                        </span>
                                    @endif
                                </td>

                                {{-- 7. Tombol Aksi --}}
                                <td class="px-3 sm:px-4 py-3 align-top text-center">
                                    <a href="{{ route('admin.laporan.show', ['id' => $laporan->id]) }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 text-xs font-medium transition">
                                        <i class="fas fa-eye text-white"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 sm:px-4 py-8 text-center">
                                    <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-4 py-2 text-xs font-medium text-amber-700">
                                        <i class="fas fa-exclamation-triangle text-[13px]"></i>
                                        @if ($searchNim)
                                            <span>Tidak ada laporan ditemukan untuk NIM "{{ $searchNim }}".</span>
                                        @else
                                            <span>Belum ada data laporan.</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginasi --}}
            <div class="mt-5">
                {{ $daftar_laporan->withQueryString()->links('vendor.pagination.tailwind') }}
            </div>
        </div>
    </div>
</div>
@endsection
