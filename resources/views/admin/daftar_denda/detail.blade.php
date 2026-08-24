@extends('layouts.admin')

@section('header', 'Detail Denda Peminjaman')

@section('content')
<div class="bg-white rounded-lg border border-slate-200 p-6 shadow-sm">
    <div class="flex flex-col gap-4 mb-6 pb-4 border-b border-slate-200 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Denda belum lunas dari Loan API</p>
            <h2 class="mt-1 text-2xl font-bold text-slate-800">Detail Denda Peminjaman</h2>
        </div>
        <a href="{{ route('admin.daftar_denda.index') }}" 
           class="inline-flex items-center justify-center bg-blue-700 hover:bg-slate-800 text-white font-semibold py-2 px-4 rounded-lg transition duration-150 ease-in-out">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-red-500">Status Denda</p>
            <p class="mt-1 text-lg font-bold text-red-700">{{ $peminjaman['fine_status_label'] ?? 'Belum lunas' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Buku</p>
            <p class="mt-1 text-lg font-bold text-slate-800">{{ $peminjaman['book_status_label'] ?? '-' }}</p>
        </div>
        <div class="rounded-xl border border-orange-100 bg-orange-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-orange-600">Keterlambatan</p>
            <p class="mt-1 text-lg font-bold text-orange-700">{{ (int) floor($peminjaman['keterlambatan'] ?? 0) }} Hari</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
        {{-- Kolom Kiri --}}
        <div class="space-y-4">
            {{-- DATA BARU: Nama Peminjam --}}
            <div>
                <label class="block text-sm font-medium text-slate-500">Nama Peminjam</label>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ $peminjaman['member_name'] }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500">Member ID (NIM)</label>
                <p class="mt-1 text-lg text-slate-900 font-mono bg-slate-50 px-2 py-1 rounded">{{ $peminjaman['member_id'] }}</p>
            </div>
            <div class="border-t border-slate-200 pt-4 mt-4">
                 <label class="block text-sm font-medium text-slate-500">ID Pinjam</label>
                <p class="mt-1 text-lg text-slate-900 font-mono bg-slate-50 px-2 py-1 rounded">{{ $peminjaman['loan_id'] }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500">Kode Buku</label>
                <p class="mt-1 text-lg text-slate-900 font-mono bg-slate-50 px-2 py-1 rounded">{{ $peminjaman['item_code'] }}</p>
            </div>
             {{-- DATA BARU: Judul Buku --}}
            <div>
                <label class="block text-sm font-medium text-slate-500">Judul Buku</label>
                <p class="mt-1 text-lg text-slate-900">{{ $peminjaman['title'] }}</p>
            </div>
        </div>

        {{-- Kolom Kanan --}}
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-500">Tanggal Pinjam</label>
                <p class="mt-1 text-lg text-slate-900">{{ $peminjaman['loan_date_display'] ?? '-' }}</p>
                <p class="mt-1 text-xs text-slate-400">Raw: {{ $peminjaman['loan_date'] ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500">Jatuh Tempo</label>
                <p class="mt-1 text-lg text-slate-900">{{ $peminjaman['due_date_display'] ?? '-' }}</p>
                <p class="mt-1 text-xs text-slate-400">Raw: {{ $peminjaman['due_date'] ?? '-' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500">Tanggal Kembali</label>
                <p class="mt-1 text-lg text-slate-900">
                    {{ $peminjaman['return_date_display'] ?? '-' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Raw: {{ $peminjaman['return_date'] ?? '-' }}</p>
            </div>
            <div class="border-t border-slate-200 pt-4 mt-4">
                <label class="block text-sm font-medium text-slate-500">Keterlambatan</label>
                <p class="mt-1 text-xl font-bold text-orange-600">{{ (int) floor($peminjaman['keterlambatan'] ?? 0) }} Hari</p>
                <p class="mt-1 text-xs text-slate-500">{{ $peminjaman['keterlambatan_basis_label'] ?? 'Dihitung berdasarkan data tanggal dari Loan API.' }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500">Total Denda</label>
                <p class="mt-1 text-3xl font-bold text-red-600">Rp. {{ number_format((int) ($peminjaman['denda'] ?? 0), 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
