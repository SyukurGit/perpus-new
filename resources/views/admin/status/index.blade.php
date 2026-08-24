@extends('layouts.admin')

@section('content')
<div x-data="{ openModal: false, showSyncModal: false }" class="px-4 sm:px-6 lg:px-8">
  <div class="mx-auto max-w-7xl">
    
    {{-- Header --}}
    <div class="py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">
        Status Pembayaran Edlink
      </h1>
      <div class="text-sm text-slate-500">
        Total Data: <span class="font-bold text-slate-800">{{ $daftar_status->total() }}</span>
      </div>
    </div>

    {{-- NOTIFIKASI HASIL SINKRON --}}
    <div class="mb-4">
        @if (session('success'))
            <div class="flex items-center gap-3 p-4 mb-4 text-emerald-800 border-l-4 border-emerald-500 bg-emerald-50 rounded-r-lg shadow-sm animate-in fade-in slide-in-from-top-4 duration-300">
                <svg class="h-5 w-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-sm font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('warning'))
            <div class="flex items-center gap-3 p-4 mb-4 text-amber-800 border-l-4 border-amber-500 bg-amber-50 rounded-r-lg shadow-sm">
                <svg class="h-5 w-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <p class="text-sm font-medium">{{ session('warning') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 p-4 mb-4 text-red-800 border-l-4 border-red-500 bg-red-50 rounded-r-lg shadow-sm">
                <svg class="h-5 w-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-sm font-medium">{{ session('error') }}</p>
            </div>
        @endif

        @if (session('info'))
            <div class="flex items-center gap-3 p-4 mb-4 text-blue-800 border-l-4 border-blue-500 bg-blue-50 rounded-r-lg shadow-sm">
                <svg class="h-5 w-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-sm font-medium">{{ session('info') }}</p>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
      
      {{-- TOOLBAR FILTER --}}
      <div class="px-5 py-5 border-b border-slate-200 bg-slate-50/60">
        <form action="{{ route('admin.status.index') }}" method="GET" class="flex flex-col gap-4">
            
            <div class="flex flex-col lg:flex-row justify-between gap-4">
                
                {{-- 1. SEARCH --}}
                <div class="relative w-full lg:w-72">
                    <label for="search_nim" class="sr-only">Cari NIM / Nama</label>
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                    </div>
                    <input id="search_nim" type="search" name="search_nim" value="{{ $searchNim }}" placeholder="Cari NIM / Nama..." 
                           class="pl-10 block w-full rounded-lg border border-slate-300 bg-white py-2 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 shadow-sm transition"
                           onchange="this.form.submit()">
                </div>

                {{-- 2. STATUS FILTER & BULK BUTTON --}}
                <div class="flex flex-wrap items-center gap-3">

                    {{-- TOMBOL SINKRON MASSAL - MODERN VERSION --}}
                    <button type="button" @click="showSyncModal = true" 
                            class="inline-flex items-center gap-2 rounded-lg bg-white/90 backdrop-blur-sm px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-white hover:text-blue-600 border border-slate-300 shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
                            id="syncAllBtn">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span id="syncBtnText">Sinkron Semua</span>
                    </button>
                    
                    {{-- TOMBOL BULK DOWNLOAD (ZIP) --}}
                    <button type="button" @click="openModal = true"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Semua Invoice (.zip)
                    </button>

                    <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-lg border border-slate-300 shadow-sm">
                        <span class="text-xs font-bold text-slate-500 uppercase mr-1 tracking-wide">Filter:</span>
                        
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="filter_status" value="all" onchange="this.form.submit()" 
                                   class="text-emerald-600 focus:ring-emerald-500" {{ $filterStatus == 'all' ? 'checked' : '' }}>
                            <span class="ml-1.5 text-sm font-medium {{ $filterStatus == 'all' ? 'text-slate-900' : 'text-slate-600' }}">Semua</span>
                        </label>

                        <div class="h-4 w-px bg-slate-300 mx-2"></div>

                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="filter_status" value="pending" onchange="this.form.submit()"
                                   class="text-amber-600 focus:ring-amber-500" {{ $filterStatus == 'pending' ? 'checked' : '' }}>
                            <span class="ml-1.5 text-sm font-medium {{ $filterStatus == 'pending' ? 'text-amber-700' : 'text-slate-600' }}">Pending</span>
                        </label>

                        <div class="h-4 w-px bg-slate-300 mx-2"></div>

                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="filter_status" value="completed" onchange="this.form.submit()"
                                   class="text-emerald-600 focus:ring-emerald-500" {{ $filterStatus == 'completed' ? 'checked' : '' }}>
                            <span class="ml-1.5 text-sm font-medium {{ $filterStatus == 'completed' ? 'text-emerald-700' : 'text-slate-600' }}">Completed</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Baris Bawah: Pagination, Sorting & Time Filter --}}
<div class="mt-3 pt-4 border-t border-slate-200">

    <div class="flex flex-wrap items-center justify-between gap-4
                rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">

        {{-- LEFT: Controls --}}
        <div class="flex flex-wrap items-center gap-4">

            {{-- Per Page --}}
            <div class="flex items-center gap-2">
                <label for="per_page" class="text-sm font-medium text-slate-600">
                    Baris
                </label>
                <select name="per_page" id="per_page" onchange="this.form.submit()"
                        class="w-20 rounded-md border border-slate-300 bg-white
                               py-1.5 text-sm shadow-sm
                               focus:ring-emerald-400 focus:border-emerald-400">
                    <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                    <option value="35" {{ $perPage == 35 ? 'selected' : '' }}>35</option>
                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>

            {{-- Sort --}}
            <div class="flex items-center gap-2">
                <label for="sort_order" class="text-sm font-medium text-slate-600">
                    Urutkan
                </label>
                <select name="sort_order" id="sort_order" onchange="this.form.submit()"
                        class="w-40 rounded-md border border-slate-300 bg-white
                               py-1.5 text-sm shadow-sm
                               focus:ring-emerald-400 focus:border-emerald-400">
                    <option value="desc" {{ $sortOrder == 'desc' ? 'selected' : '' }}>Baru → Lama</option>
                    <option value="asc" {{ $sortOrder == 'asc' ? 'selected' : '' }}>Lama → Baru</option>
                </select>
            </div>

            {{-- Time Filter --}}
            <div class="flex items-center gap-2 pl-4 border-l border-slate-200">
                <label for="time_filter" class="text-sm font-medium text-slate-600">
                    Tampil
                </label>
                <select name="time_filter" id="time_filter" onchange="this.form.submit()"
                        class="w-44 rounded-md border border-slate-300 bg-white
                               py-1.5 text-sm shadow-sm font-medium
                               focus:ring-emerald-400 focus:border-emerald-400">
                    <option value="all" {{ ($timeFilter ?? 'all') == 'all' ? 'selected' : '' }}>
                        Semua Waktu
                    </option>
                    <option value="today" {{ ($timeFilter ?? '') == 'today' ? 'selected' : '' }}>
                        Hari Ini
                    </option>
                    <option value="30_days" {{ ($timeFilter ?? '') == '30_days' ? 'selected' : '' }}>
                        30 Hari Terakhir
                    </option>
                </select>
            </div>

        </div>

        {{-- RIGHT: Reset --}}
        @if($searchNim || $filterStatus != 'all' || $perPage != 20 || $sortOrder != 'desc' || ($timeFilter ?? 'all') != 'all')
            <a href="{{ route('admin.status.index') }}"
               class="text-sm font-semibold text-red-600 hover:underline whitespace-nowrap">
                Reset Filter
            </a>
        @endif

    </div>
</div>
        </form>
        {{-- END FORM FILTER --}}

      {{-- TABEL DATA --}}
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
          <thead class="bg-slate-50 sticky top-0 z-10">
            <tr>
              <th scope="col" class="py-3.5 px-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">NIM / Member ID</th>
              <th scope="col" class="py-3.5 px-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Mahasiswa</th>
              <th scope="col" class="py-3.5 px-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
              <th scope="col" class="py-3.5 px-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
              <th scope="col" class="py-3.5 px-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Kode Periode</th>
              <th scope="col" class="py-3.5 px-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Total Bayar</th>
              <th scope="col" class="py-3.5 px-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Sinkron</th>
              <th scope="col" class="py-3.5 px-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu Dibuat</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-200 bg-white">
            @forelse ($daftar_status as $status)
              @php
                $statusKey = strtolower($status->status ?? '');
                $badgeClass = match ($statusKey) {
                  'completed', 'lunas' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
                  'pending'            => 'bg-amber-100 text-amber-800 ring-amber-600/20',
                  'loan_update_failed' => 'bg-red-100 text-red-800 ring-red-600/20',
                  default              => 'bg-slate-100 text-slate-700 ring-slate-600/20',
                };
                $statusLabel = $statusKey === 'loan_update_failed' ? 'UPDATE LOAN GAGAL' : strtoupper($status->status);
              @endphp

              <tr class="transition-colors hover:bg-slate-50">
                <td class="whitespace-nowrap py-4 px-4 text-sm font-semibold text-slate-900">{{ $status->member_id }}</td>
                <td class="whitespace-nowrap py-4 px-4 text-sm text-slate-700">{{ $status->member_name }}</td>
                <td class="whitespace-nowrap py-4 px-4 text-center">
                  <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $badgeClass }}">
                    {{ $statusLabel }}
                  </span>
                </td>
                <td class="whitespace-nowrap py-4 px-4 text-center">
    @if($status->status === 'completed')
        {{-- Jika Completed, Tampilkan Teks Saja --}}
        <span class="text-sm text-slate-400 italic">Selesai</span>
    @else
        {{-- Jika Belum Completed (Pending), Tampilkan Tombol Invoice --}}
        <a href="{{ route('admin.status.export', $status->id) }}"
           class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-100 transition shadow-sm">
           <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
           Invoice
        </a>
    @endif
</td>
                <td class="whitespace-nowrap py-4 px-4 text-center text-sm font-medium text-slate-700">{{ $status->id_periode ?? '-' }}</td>
                <td class="whitespace-nowrap py-4 px-4 text-center text-sm font-bold text-slate-900">Rp {{ number_format($status->total_denda, 0, ',', '.') }}</td>
                <td class="whitespace-nowrap py-4 px-4 text-center">
                    @if($status->status !== 'completed')
                        <form action="{{ route('admin.status.sync', $status->id) }}" method="POST"
                              class="sync-form">
                            @csrf
                            <button type="submit" data-default-text="{{ $status->status === 'loan_update_failed' ? 'Retry Hapus Denda' : 'Sinkron' }}" class="sync-btn inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-sm font-medium transition shadow-sm disabled:opacity-60 {{ $status->status === 'loan_update_failed' ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                                <svg class="sync-icon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span class="sync-text">{{ $status->status === 'loan_update_failed' ? 'Retry Hapus Denda' : 'Sinkron' }}</span>
                            </button>
                        </form>
                    @else
                        <span class="text-xs text-slate-400 font-medium italic">Sudah Sinkron</span>
                    @endif
                </td>
                <td class="whitespace-nowrap py-4 px-4 text-sm text-slate-500 text-right">
                  {{ optional($status->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                  <div class="text-xs text-slate-400 mt-0.5">{{ optional($status->created_at)->diffForHumans() }}</div>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="py-12 text-center text-sm text-slate-500 bg-slate-50/30">Data tidak ditemukan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- PAGINASI --}}
      <div class="px-5 py-4 border-t border-slate-200 bg-white">
        {{ $daftar_status->appends(request()->query())->links() }} 
      </div>

    </div>

    {{-- MODAL BULK DOWNLOAD --}}
    <div x-show="openModal" 
         class="fixed inset-0 z-[60] overflow-y-auto" 
         x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="openModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 transition-opacity bg-slate-500 bg-opacity-75"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen"></span>&#8203;

            <div x-show="openModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 class="inline-block px-4 pt-5 pb-4 overflow-hidden text-left align-bottom transition-all transform bg-white rounded-2xl shadow-xl sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                
                <div>
                    <div class="flex items-center justify-center w-12 h-12 mx-auto bg-emerald-100 rounded-full">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-5">
                        <h3 class="text-lg font-bold leading-6 text-slate-900">Bulk Download Pending Invoices</h3>
                        <p class="mt-2 text-sm text-slate-500">Pilih rentang waktu data pending yang ingin di-export ke dalam format .zip</p>
                    </div>
                </div>

                <form action="{{ route('admin.status.bulk-export') }}" method="POST" class="mt-6">
                    @csrf
                    <div class="space-y-3">
                        <label class="relative flex items-center p-4 border rounded-xl cursor-pointer hover:bg-slate-50 transition border-slate-200 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/30">
                            <input type="radio" name="range" value="all" checked class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <div class="ml-3">
                                <span class="block text-sm font-bold text-slate-900">Semua Data Pending</span>
                                <span class="block text-xs text-slate-500">Ambil seluruh NIM yang berstatus pending</span>
                            </div>
                        </label>

                        <label class="relative flex items-center p-4 border rounded-xl cursor-pointer hover:bg-slate-50 transition border-slate-200 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/30">
                            <input type="radio" name="range" value="today" class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <div class="ml-3">
                                <span class="block text-sm font-bold text-slate-900">Pending Hari Ini</span>
                                <span class="block text-xs text-slate-500">Hanya data pending yang dibuat hari ini</span>
                            </div>
                        </label>

                        <label class="relative flex items-center p-4 border rounded-xl cursor-pointer hover:bg-slate-50 transition border-slate-200 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/30">
                            <input type="radio" name="range" value="30_days" class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <div class="ml-3">
                                <span class="block text-sm font-bold text-slate-900">Pending 30 Hari Terakhir</span>
                                <span class="block text-xs text-slate-500">Data pending dalam rentang satu bulan terakhir</span>
                            </div>
                        </label>
                    </div>

                    <div class="mt-8 flex gap-3">
                        <button type="button" @click="openModal = false" class="flex-1 px-4 py-2.5 text-sm font-bold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition">Batal</button>
                        <button type="submit" @click="openModal = false" class="flex-1 px-4 py-2.5 text-sm font-bold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-sm transition">Download .zip</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI SINKRON MODERN --}}
    <div x-show="showSyncModal" 
         x-cloak
         @keydown.escape.window="showSyncModal = false"
         class="fixed inset-0 z-50 overflow-y-auto" 
         aria-labelledby="modal-title" 
         role="dialog" 
         aria-modal="true">
        
        {{-- Backdrop --}}
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showSyncModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="showSyncModal = false"
                 class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm transition-opacity" 
                 aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            {{-- Modal Panel --}}
            <div x-show="showSyncModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom bg-white rounded-2xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-bold text-slate-900" id="modal-title">
                            Konfirmasi Sinkronisasi
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-slate-600">
                                Sistem akan memproses data pending dan retry update Loan yang gagal langsung dari browser ini, satu transaksi per satu transaksi.
                            </p>
                            <p class="text-sm text-slate-600 mt-2">
                                Data yang sudah <span class="font-semibold text-emerald-600">lunas</span> atau gagal update Loan akan langsung diproses ke API perpustakaan. Biarkan tab ini tetap terbuka sampai selesai.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-3">
                    <button type="button" 
                            @click="showSyncModal = false; startSync();"
                            class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm transition">
                        Ya, Mulai Sinkronisasi
                    </button>
                    <button type="button" 
                            @click="showSyncModal = false"
                            class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto sm:text-sm transition">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- DIRECT BROWSER SYNC PROGRESS --}}
    <div id="syncProgressContainer" style="display:none;" class="fixed bottom-6 right-6 z-50">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" style="width: 380px;">
            <div id="syncProgressHeader" class="px-5 py-4 bg-gradient-to-r from-blue-500 to-blue-600">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg id="syncSpinner" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span id="syncStatusTitle">Sinkronisasi Berjalan</span>
                    </h4>
                    <div class="flex items-center gap-2">
                        <span id="syncPercentage" class="text-xl font-bold text-white">0%</span>
                        <button id="syncCloseBtn" onclick="stopBulkSync()" class="ml-2 text-white hover:text-red-200 transition" title="Hentikan proses di browser">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="px-5 py-4">
                <div class="mb-3">
                    <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                        <div id="syncProgressBar" class="bg-gradient-to-r from-blue-500 to-blue-600 h-2.5 rounded-full transition-all duration-500 ease-out" style="width: 0%"></div>
                    </div>
                </div>
                <p id="syncProgressText" class="text-xs text-slate-600 text-center font-medium mb-2">
                    Memulai sinkronisasi...
                </p>
                
                <p id="syncLastUpdate" class="text-xs text-slate-400 text-center mb-2" style="display:none;">
                    Diperbarui <span id="syncLastUpdateTime">baru saja</span>
                </p>
                
                <div id="syncStatsInfo" style="display:none;" class="mt-3 pt-3 border-t border-slate-200">
                    <div class="grid grid-cols-4 gap-2 text-center">
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Total</div>
                            <div id="syncTotalCount" class="text-sm font-bold text-slate-800">0</div>
                        </div>
                        <div>
                            <div class="text-xs text-emerald-600 mb-1">Lunas</div>
                            <div id="syncSuccessCount" class="text-sm font-bold text-emerald-600">0</div>
                        </div>
                        <div>
                            <div class="text-xs text-amber-600 mb-1">Belum</div>
                            <div id="syncWarningCount" class="text-sm font-bold text-amber-600">0</div>
                        </div>
                        <div>
                            <div class="text-xs text-red-600 mb-1">Error</div>
                            <div id="syncErrorCount" class="text-sm font-bold text-red-600">0</div>
                        </div>
                    </div>
                </div>

                <div id="syncFinalSummary" style="display:none;" class="mt-3 pt-3 border-t border-slate-200">
                    <div class="text-center">
                        <p id="syncFinalMessage" class="text-sm font-semibold text-slate-800 mb-2"></p>
                        <button onclick="closeDirectSyncProgress()" class="w-full mt-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition">
                            Tutup & Refresh
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let isSyncing = false;
    let directSyncStopRequested = false;
    let lastUpdateTime = Date.now();
    const directSyncCsrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    window.addEventListener('DOMContentLoaded', function() {
        hideProgressBar();
        enableSyncButton();
    });

    async function startSync() {
        if (isSyncing) {
            alert('Sinkronisasi sedang berjalan. Harap tunggu hingga selesai atau hentikan proses terlebih dahulu.');
            return;
        }

        isSyncing = true;
        directSyncStopRequested = false;
        disableSyncButton();
        resetDirectProgress();
        showProgressBar();

        try {
            const listResponse = await fetch('{{ route("admin.status.sync-all") }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': directSyncCsrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({}),
            });

            const listData = await listResponse.json();
            const items = Array.isArray(listData.items) ? listData.items : [];

            if (items.length === 0) {
                finishDirectSync({
                    total: 0,
                    done: 0,
                    completed: 0,
                    warning: 0,
                    failed: 0,
                    stopped: false,
                    message: listData.message || 'Tidak ada data pending untuk disinkronkan.',
                });
                return;
            }

            const counters = {
                total: items.length,
                done: 0,
                completed: 0,
                warning: 0,
                failed: 0,
                lastMessage: '',
            };

            updateDirectProgress(counters);

            for (const item of items) {
                if (directSyncStopRequested) {
                    break;
                }

                document.getElementById('syncProgressText').textContent = `Mengecek ${item.member_id} (${counters.done + 1} dari ${counters.total})...`;

                try {
                    const response = await fetch(directSyncUrl(item.id), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': directSyncCsrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({}),
                    });

                    const result = await response.json();
                    counters.done++;
                    counters.lastMessage = `${item.member_id}: ${result.message || 'Selesai diproses.'}`;

                    if (result.state === 'paid_completed' || result.state === 'loan_retry_completed' || result.state === 'already_completed') {
                        counters.completed++;
                    } else if (result.level === 'warning' || result.state === 'unpaid' || result.state === 'not_found') {
                        counters.warning++;
                    } else {
                        counters.failed++;
                    }
                } catch (error) {
                    counters.done++;
                    counters.failed++;
                    counters.lastMessage = `${item.member_id}: Gagal menghubungi server aplikasi.`;
                    console.error('Direct sync item failed:', error);
                }

                lastUpdateTime = Date.now();
                updateDirectProgress(counters);
                updateLastUpdateIndicator();
            }

            finishDirectSync({
                ...counters,
                stopped: directSyncStopRequested,
            });
        } catch (error) {
            console.error('Direct bulk sync failed:', error);
            finishDirectSync({
                total: 0,
                done: 0,
                completed: 0,
                warning: 0,
                failed: 1,
                stopped: false,
                message: 'Gagal memulai sinkronisasi. Periksa koneksi atau refresh halaman.',
            });
        }
    }

    function directSyncUrl(id) {
        return '{{ route("admin.status.sync", ["id" => "__ID__"]) }}'.replace('__ID__', encodeURIComponent(id));
    }

    function resetDirectProgress() {
        document.getElementById('syncSpinner').classList.add('animate-spin');
        document.getElementById('syncCloseBtn').style.display = 'block';
        document.getElementById('syncProgressHeader').className = 'px-5 py-4 bg-gradient-to-r from-blue-500 to-blue-600';
        document.getElementById('syncStatusTitle').textContent = 'Sinkronisasi Langsung';
        document.getElementById('syncPercentage').textContent = '0%';
        document.getElementById('syncProgressBar').style.width = '0%';
        document.getElementById('syncProgressText').textContent = 'Menyiapkan daftar transaksi pending...';
        document.getElementById('syncLastUpdate').style.display = 'none';
        document.getElementById('syncStatsInfo').style.display = 'block';
        document.getElementById('syncTotalCount').textContent = '0';
        document.getElementById('syncSuccessCount').textContent = '0';
        document.getElementById('syncWarningCount').textContent = '0';
        document.getElementById('syncErrorCount').textContent = '0';
        document.getElementById('syncFinalSummary').style.display = 'none';
        document.getElementById('syncFinalMessage').textContent = '';
    }

    function updateDirectProgress(data) {
        const total = data.total || 0;
        const done = data.done || 0;
        const percentage = total > 0 ? Math.round((done / total) * 100) : 0;

        document.getElementById('syncPercentage').textContent = percentage + '%';
        document.getElementById('syncProgressBar').style.width = percentage + '%';
        document.getElementById('syncTotalCount').textContent = total;
        document.getElementById('syncSuccessCount').textContent = data.completed || 0;
        document.getElementById('syncWarningCount').textContent = data.warning || 0;
        document.getElementById('syncErrorCount').textContent = data.failed || 0;

        if (data.lastMessage) {
            document.getElementById('syncProgressText').textContent = data.lastMessage;
        }

        const btnText = document.getElementById('syncBtnText');
        if (btnText && percentage > 0) {
            btnText.textContent = `Sinkron ${percentage}%`;
        }
    }

    function updateLastUpdateIndicator() {
        const secondsAgo = Math.floor((Date.now() - lastUpdateTime) / 1000);
        const indicator = document.getElementById('syncLastUpdate');
        const timeEl = document.getElementById('syncLastUpdateTime');

        if (secondsAgo === 0) {
            timeEl.textContent = 'baru saja';
        } else if (secondsAgo < 60) {
            timeEl.textContent = secondsAgo + ' detik lalu';
        } else {
            timeEl.textContent = Math.floor(secondsAgo / 60) + ' menit lalu';
        }

        indicator.style.display = 'block';
    }

    function finishDirectSync(data) {
        isSyncing = false;
        document.getElementById('syncSpinner').classList.remove('animate-spin');
        document.getElementById('syncCloseBtn').style.display = 'none';
        document.getElementById('syncProgressBar').style.width = data.total > 0 ? '100%' : '0%';
        document.getElementById('syncPercentage').textContent = data.total > 0 ? '100%' : '0%';

        const header = document.getElementById('syncProgressHeader');
        const title = document.getElementById('syncStatusTitle');
        if (data.failed > 0) {
            header.className = 'px-5 py-4 bg-gradient-to-r from-red-500 to-red-600';
            title.textContent = data.stopped ? 'Dihentikan dengan Error' : 'Selesai dengan Error';
        } else if (data.warning > 0 || data.stopped) {
            header.className = 'px-5 py-4 bg-gradient-to-r from-amber-500 to-amber-600';
            title.textContent = data.stopped ? 'Dihentikan' : 'Selesai dengan Catatan';
        } else {
            header.className = 'px-5 py-4 bg-gradient-to-r from-emerald-500 to-emerald-600';
            title.textContent = 'Selesai';
        }

        const message = data.message || `${data.done || 0} dari ${data.total || 0} transaksi diproses. Lunas: ${data.completed || 0}, belum lunas/tidak ditemukan: ${data.warning || 0}, error: ${data.failed || 0}.`;
        document.getElementById('syncFinalMessage').textContent = message;
        document.getElementById('syncFinalSummary').style.display = 'block';
        enableSyncButton();
    }

    function handleSyncClose() {
        if (isSyncing) {
            stopBulkSync();
            return;
        }

        hideProgressBar();
        enableSyncButton();
    }

    function disableSyncButton() {
        const btn = document.getElementById('syncAllBtn');
        const btnText = document.getElementById('syncBtnText');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-not-allowed');
        }
        if (btnText) {
            btnText.textContent = 'Sinkron Berjalan...';
        }
    }

    function enableSyncButton() {
        const btn = document.getElementById('syncAllBtn');
        const btnText = document.getElementById('syncBtnText');
        if (btn) {
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
        if (btnText) {
            btnText.textContent = 'Sinkron Semua';
        }
        isSyncing = false;
    }

    function showProgressBar() {
        document.getElementById('syncProgressContainer').style.display = 'block';
        document.getElementById('syncCloseBtn').style.display = 'block';
    }

    function hideProgressBar() {
        document.getElementById('syncProgressContainer').style.display = 'none';
    }

    function closeDirectSyncProgress() {
        hideProgressBar();
        window.location.reload();
    }

    function stopBulkSync() {
        if (!isSyncing) {
            hideProgressBar();
            return;
        }

        directSyncStopRequested = true;
        document.getElementById('syncProgressText').textContent = 'Menghentikan setelah request yang sedang berjalan selesai...';
    }

    // Handle sync single button state
    document.addEventListener('DOMContentLoaded', function() {
        const syncForms = document.querySelectorAll('.sync-form');
        
        syncForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const btn = this.querySelector('.sync-btn');
                const icon = this.querySelector('.sync-icon');
                const text = this.querySelector('.sync-text');
                
                // Disable button & show loading
                btn.disabled = true;
                icon.classList.add('animate-spin');
                text.textContent = 'Memproses...';
                
                // Auto-enable after 30s (timeout fallback)
                setTimeout(() => {
                        if (btn.disabled) {
                            btn.disabled = false;
                            icon.classList.remove('animate-spin');
                            text.textContent = btn.dataset.defaultText || 'Sinkron';
                        }
                }, 30000);
            });
        });
    });
    </script>
  </div>
</div>
@endsection
