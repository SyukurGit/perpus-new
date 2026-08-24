@extends('layouts.admin')

@section('content')
<div class="max-w-xl mx-auto mt-10">
    <div class="bg-white p-8 rounded-xl shadow-md border border-slate-200">
        <h2 class="text-2xl font-bold text-slate-800 mb-6 text-center">Cetak Surat Bebas Pustaka</h2>
        
        @if(session('error'))
            <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-4 text-sm">{{ session('error') }}</div>
        @endif
        @if(session('warning'))
            <div class="bg-amber-50 text-amber-600 p-4 rounded-lg mb-4 text-sm">{{ session('warning') }}</div>
        @endif

        <form action="{{ route('admin.surat.search') }}" method="POST">
            @csrf
            <div class="mb-5">
                <label for="nim" class="block text-sm font-medium text-slate-700 mb-2">Masukkan NIM Mahasiswa</label>
                <input type="text" name="nim" id="nim" required placeholder="Contoh: 220705068"
                       class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>
            
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-lg transition duration-200 flex justify-center items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Cari Data Mahasiswa
            </button>
        </form>
    </div>
</div>
@endsection