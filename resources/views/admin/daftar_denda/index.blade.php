@extends('layouts.admin')

@section('header', 'Daftar Denda Peminjaman')

@section('content')

    @if($api_error ?? false)
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ $error_message ?? 'Gagal memuat data denda dari API.' }}
        </div>
    @elseif($no_data ?? false)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            Data denda dari API sedang kosong.
        </div>
    @endif

    @php
        $currentSort = $sort ?? request('sort', 'member_name');
        $currentDirection = $direction ?? request('direction', 'asc');
        $sortUrl = function (string $column) use ($currentSort, $currentDirection) {
            $nextDirection = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';
            $query = array_merge(request()->except(['page', 'sort', 'direction']), [
                'sort' => $column,
                'direction' => $nextDirection,
            ]);

            return url()->current() . '?' . http_build_query($query);
        };
        $sortIcon = function (string $column) use ($currentSort, $currentDirection) {
            if ($currentSort !== $column) {
                return '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-300">↕</span>';
            }

            return $currentDirection === 'asc'
                ? '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-800">↑</span>'
                : '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-800">↓</span>';
        };
    @endphp

    {{-- Form untuk pencarian (method GET) --}}
    <form id="searchForm" action="{{ route('admin.daftar_denda.index') }}" method="GET">
        <input type="hidden" name="sort" value="{{ $currentSort }}">
        <input type="hidden" name="direction" value="{{ $currentDirection }}">
    </form>

    {{-- Form utama untuk proses checkout (method POST) --}}
    {{-- PERBAIKAN: --}}
    <form action="{{ route('admin.checkout.select') }}" method="POST">
        @csrf

        {{-- Komponen Alpine.js untuk state management --}}
        <div class="bg-white rounded-lg border border-slate-200" x-data="dendaComponent()">
            <div class="px-5 py-4 border-b border-slate-200">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                    {{-- Kiri: Input Pencarian + Per Page --}}
<div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full md:flex-1">

                        {{-- Input Pencarian (dipanjangin) --}}
                        <div class="relative w-full sm:flex-1">
    <label for="search" class="sr-only">Cari</label>
    <input id="search" name="search" form="searchForm"
           class="form-input w-full pl-8 pr-2 py-2 rounded-lg border border-slate-300 
                  bg-slate-50 text-slate-900"
           type="search"
           placeholder="Cari Nama, NIM, atau Kode Buku..."
           value="{{ request('search') }}">

    <button type="submit" form="searchForm" aria-label="Cari"
            class="absolute left-0 inset-y-0 flex items-center pl-3">
        <svg class="w-4 h-4 shrink-0 fill-current text-slate-400" viewBox="0 0 16 16">
            <path d="M7 14c-3.86 0-7-3.14-7-7s3.14-7 7-7 7 3.14 7 7-3.14 7-7 7zM7 2C4.243 2 2 4.243 2 7s2.243 5 5 5 5-2.243 5-5-2.243-5-5-5z"/>
            <path d="M15.707 14.293L13.314 11.9a8.019 8.019 0 01-1.414 1.414l2.393 2.393a.997.997 0 001.414 0 .999.999 0 000-1.414z"/>
        </svg>
    </button>
</div>


                        {{-- Dropdown Per Page (dibesarkan) --}}
                        <div class="flex items-center gap-2">
                            <select id="per_page" name="per_page" form="searchForm"
                                    onchange="document.getElementById('searchForm').submit()"
                                    class="w-15 text-sm rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-slate-700 focus:outline-none focus:ring-1 focus:ring-black focus:border-black">
                                @php
                                    $currentPerPage = request('per_page', 15);
                                @endphp
                                <option value="15" {{ $currentPerPage == 15 ? 'selected' : '' }}>15</option>
                                <option value="30" {{ $currentPerPage == 30 ? 'selected' : '' }}>30</option>
                                <option value="50" {{ $currentPerPage == 50 ? 'selected' : '' }}>50</option>
                            </select>
                        </div>
                    </div>

                    {{-- Kanan: Tombol Checkout & Total Denda --}}
                    <div class="flex items-center justify-between md:justify-end space-x-4 w-full md:w-auto">
                        <div class="text-right">
                            <p class="text-sm text-slate-500">Total Denda Terpilih</p>
                            <p class="text-xl font-bold text-slate-800" x-text="`Rp ${totalDenda.toLocaleString('id-ID')}`">
                            </p>
                        </div>
                        <button type="submit" :disabled="selectedItems.length === 0"
                                :class="{
                                    'bg-gray-400 cursor-not-allowed': selectedItems.length === 0,
                                    'bg-blue-600 hover:bg-blue-700': selectedItems.length > 0
                                }"
                                class="inline-block px-6 py-3 text-base font-semibold text-white rounded-lg transition-colors duration-300 whitespace-nowrap">
                            Bayar Semua
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full table-auto">
                    <thead class="text-xs font-semibold uppercase text-slate-500 bg-slate-50">
                        <tr>
                            <th class="p-4 w-px"></th>
                            <th class="p-4 text-left whitespace-nowrap align-middle">
                                <a href="{{ $sortUrl('member_id') }}" class="inline-flex min-w-max items-center whitespace-nowrap align-middle font-semibold leading-none text-slate-600 hover:text-slate-950">
                                    <span>NIM (Member ID)</span>{!! $sortIcon('member_id') !!}
                                </a>
                            </th>
                            {{-- KOLOM BARU DITAMBAHKAN DISINI --}}
                            <th class="p-4 text-left whitespace-nowrap align-middle">
                                <a href="{{ $sortUrl('member_name') }}" class="inline-flex min-w-max items-center whitespace-nowrap align-middle font-semibold leading-none text-slate-600 hover:text-slate-950">
                                    <span>Nama Peminjam</span>{!! $sortIcon('member_name') !!}
                                </a>
                            </th>
                            <th class="p-4 text-left whitespace-nowrap align-middle">
                                <a href="{{ $sortUrl('item_code') }}" class="inline-flex min-w-max items-center whitespace-nowrap align-middle font-semibold leading-none text-slate-600 hover:text-slate-950">
                                    <span>Kode Buku</span>{!! $sortIcon('item_code') !!}
                                </a>
                            </th>
                            <th class="p-4 text-left whitespace-nowrap align-middle">
                                <a href="{{ $sortUrl('keterlambatan') }}" class="inline-flex min-w-max items-center whitespace-nowrap align-middle font-semibold leading-none text-slate-600 hover:text-slate-950">
                                    <span>Keterlambatan</span>{!! $sortIcon('keterlambatan') !!}
                                </a>
                            </th>
                            <th class="p-4 text-left whitespace-nowrap align-middle">
                                <a href="{{ $sortUrl('denda') }}" class="inline-flex min-w-max items-center whitespace-nowrap align-middle font-semibold leading-none text-slate-600 hover:text-slate-950">
                                    <span>Jumlah Denda</span>{!! $sortIcon('denda') !!}
                                </a>
                            </th>
                            <th class="p-4 whitespace-nowrap">
                                <div class="font-semibold text-center">Action</div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-slate-100">
                        @forelse ($daftar_denda as $item)
                            <tr class="hover:bg-slate-50 transition-opacity duration-300"
                                :class="{
                                    'opacity-50': selectedMemberId !== null &&
                                        selectedMemberId !== '{{ $item['member_id'] }}'
                                }">
                                <td class="p-4 whitespace-nowrap w-px">
                                    <div class="flex items-center">
                                        <label class="inline-flex">
                                            <input class="form-checkbox" type="checkbox" name="selected_loans[]"
                                                   :value="{{ $item['loan_id'] }}" :id="'checkbox-' + {{ $item['loan_id'] }}"
                                                   @change="toggleSelection({{ json_encode($item) }})"
                                                   :disabled="selectedMemberId !== null &&
                                                       selectedMemberId !== '{{ $item['member_id'] }}'">
                                        </label>
                                    </div>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-left font-medium text-slate-800">{{ $item['member_id'] }}</div>
                                </td>
                                {{-- DATA BARU DITAMPILKAN DISINI --}}
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-left text-slate-700">{{ $item['member_name'] }}</div>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-left text-slate-700">{{ $item['item_code'] }}</div>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-left text-slate-700">{{ floor($item['keterlambatan']) }} Hari</div>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-left text-red-500 font-medium">
                                        Rp. {{ number_format($item['denda'], 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="p-4 whitespace-nowrap text-center">
                                    <a href="{{ route('admin.daftar_denda.detail', ['loan_id' => $item['loan_id']]) }}" 
                                       class="bg-blue-600 hover:bg-indigo-700 text-white text-xs font-semibold py-1.5 px-3 rounded-md transition duration-150 ease-in-out">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                {{-- Colspan disesuaikan menjadi 7 --}}
                                <td colspan="7" class="p-4 text-center text-slate-500">
                                    Tidak ada data keterlambatan untuk ditampilkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer: Info pagination + links --}}
            @if ($daftar_denda->hasPages())
                <div class="px-5 py-4 border-t border-slate-200">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div class="text-sm text-slate-500">
                            Menampilkan
                            <span class="font-semibold">
                                {{ $daftar_denda->firstItem() ?? 0 }} - {{ $daftar_denda->lastItem() ?? 0 }}
                            </span>
                            dari
                            <span class="font-semibold">
                                {{ $daftar_denda->total() }}
                            </span>
                            data
                        </div>
                        <div>
                            {{ $daftar_denda->appends(request()->except('page'))->links() }}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </form>

    <script>
        function dendaComponent() {
            return {
                // Inisialisasi data dari variabel PHP yang sudah diproses (hanya data di halaman saat ini)
                dendaData: @json(array_values($daftar_denda->items())),
                selectedItems: [],
                selectedMemberId: null,
                totalDenda: 0,

                toggleSelection(item) {
                    // Batasi pemilihan hanya untuk Member ID yang sama
                    if (this.selectedMemberId && this.selectedMemberId !== item.member_id) {
                        alert('Hanya bisa memilih item dengan Member ID (NIM) yang sama.');
                        // Batalkan centang pada checkbox
                        document.getElementById('checkbox-' + item.loan_id).checked = false;
                        return;
                    }

                    const index = this.selectedItems.findIndex(selected => selected.loan_id === item.loan_id);
                    if (index > -1) {
                        // Jika sudah ada, hapus dari daftar pilihan
                        this.selectedItems.splice(index, 1);
                    } else {
                        // Jika belum ada, tambahkan ke daftar pilihan
                        this.selectedItems.push(item);
                    }

                    // Set atau reset Member ID yang terpilih
                    if (this.selectedItems.length > 0) {
                        this.selectedMemberId = this.selectedItems[0].member_id;
                    } else {
                        this.selectedMemberId = null;
                    }

                    this.calculateTotal();
                },

                calculateTotal() {
                    // Hitung total denda dari item yang dipilih
                    this.totalDenda = this.selectedItems.reduce((sum, item) => {
                        return sum + item.denda;
                    }, 0);
                },
            }
        }
    </script>
@endsection
