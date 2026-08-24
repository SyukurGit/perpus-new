@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto mt-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-6">
        <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h3 class="text-lg font-bold text-slate-800">Data Mahasiswa (Sevima)</h3>
            <a href="{{ route('admin.surat.create') }}" class="text-sm text-slate-500 hover:text-slate-800">← Kembali Cari</a>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <p class="text-xs text-slate-500 uppercase font-bold">Nama Lengkap</p>
                <p class="text-lg font-medium text-slate-900">{{ $mahasiswa['nama'] }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 uppercase font-bold">NIM / No Anggota</p>
                <p class="text-lg font-medium text-slate-900">{{ $mahasiswa['nim'] }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 uppercase font-bold">Program Studi</p>
                <p class="text-base text-slate-700">{{ $mahasiswa['program_studi'] }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 uppercase font-bold">Alamat</p>
                <p class="text-base text-slate-700">{{ $mahasiswa['alamat'] }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 text-center">
        
        @if(!isset($loan_status))
            <p class="text-slate-600 mb-4">Silakan cek status peminjaman buku di sistem sirkulasi sebelum mencetak surat.</p>
            <form action="{{ route('admin.surat.check') }}" method="POST">
                @csrf
                <input type="hidden" name="mahasiswa_json" value="{{ json_encode($mahasiswa) }}">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-md transition transform hover:scale-105">
                    🔍 Cek Bebas Pustaka
                </button>
            </form>
        
        @else
            @if($loan_status['is_free'])
                <div class="mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-emerald-700">Mahasiswa Bebas Pustaka</h2>
                    <p class="text-emerald-600 mt-2">{{ $loan_status['message'] }}</p>
                </div>

                <form action="{{ route('admin.surat.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="mahasiswa_json" value="{{ json_encode($mahasiswa) }}">
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-lg font-bold py-3 px-10 rounded-lg shadow-lg animate-pulse">
                        🖨️ Siapkan Cetak Surat
                    </button>
                </form>
            @else
                <div class="mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-red-700">
                        @if(($loan_status['type'] ?? null) === 'has_fine')
                            Masih Ada Denda
                        @elseif(($loan_status['type'] ?? null) === 'borrowed')
                            Masih Meminjam Buku
                        @elseif(($loan_status['type'] ?? null) === 'api_error')
                            Gagal Cek Sirkulasi
                        @else
                            TIDAK Bebas Pustaka
                        @endif
                    </h2>
                    <p class="text-red-600 mt-2 font-medium">{{ $loan_status['message'] }}</p>
                    <p class="text-slate-500 text-sm mt-2">Harap selesaikan pengembalian/pembayaran buku terlebih dahulu.</p>
                </div>

                @if(!empty($loan_status['loans'] ?? []))
                    <div class="mb-6 overflow-x-auto rounded-lg border border-slate-200 text-left">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Judul</th>
                                    <th class="px-4 py-3 font-semibold">Kode Buku</th>
                                    <th class="px-4 py-3 font-semibold">Jatuh Tempo</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach($loan_status['loans'] as $loan)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $loan['title'] ?? 'Judul tidak tersedia' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $loan['item_code'] ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $loan['due_date'] ?? '-' }}</td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ ($loan_status['type'] ?? null) === 'has_fine' ? 'Ada denda' : 'Sedang dipinjam' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                
                <a href="{{ route('admin.surat.create') }}" class="inline-block bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2 px-6 rounded-lg">
                    Kembali
                </a>
            @endif
        @endif
    </div>
</div>
@endsection
