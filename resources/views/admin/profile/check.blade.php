@extends('layouts.admin')

@section('header', 'Cek Profil Mahasiswa')

@section('content')
<div class="mx-auto max-w-xl">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-slate-50 px-6 py-5">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Sevima SiakadCloud</p>
            <h2 class="mt-1 text-xl font-semibold text-slate-900">Cari data lengkap mahasiswa</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Masukkan NIM untuk mengambil profil mahasiswa langsung dari Sevima.</p>
        </div>

        <div class="p-6">
            @if(session('error'))
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.profile.lookup') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label for="nim" class="mb-2 block text-sm font-medium text-slate-700">NIM mahasiswa</label>
                    <input
                        type="text"
                        name="nim"
                        id="nim"
                        value="{{ old('nim') }}"
                        required
                        maxlength="30"
                        autocomplete="off"
                        inputmode="numeric"
                        placeholder="Contoh: 220705058"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    >
                </div>

                <button type="submit" class="w-full rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                    Cek Profil Mahasiswa
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
