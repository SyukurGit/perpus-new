@extends('layouts.admin')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full text-center">

        {{-- Spinner --}}
        <div class="mb-6 flex justify-center">
            <div class="h-16 w-16 rounded-full border-4 border-slate-200 border-t-blue-500 animate-spin"></div>
        </div>

        {{-- Judul & Deskripsi --}}
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 mb-3">
            Pembayaran Online Diproses
        </h1>

        <p class="text-sm sm:text-base text-slate-600 mb-5">
            Invoice telah dibuat, Silahkan cek di halaman Status.
            <br class="hidden sm:block">
            halaman ini akan diarahkan otomatis ke halaman status .
        </p>

        {{-- Detail Transaksi (jika ada data) --}}
        @if (isset($data))
            <div class="mb-5 text-left rounded-2xl bg-slate-50 border border-slate-200 shadow-sm">
                <div class="px-4 py-4 sm:px-5 sm:py-5">
                    <div class="space-y-3">
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                Nama Peminjam
                            </span>
                            <span class="mt-1 block text-base font-semibold text-slate-900">
                                {{ $data['peminjam_member_name'] }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                NIM (Member ID)
                            </span>
                            <span class="mt-1 inline-flex items-center rounded-md border border-slate-200 bg-white px-2.5 py-1 text-sm font-mono text-slate-900">
                                {{ $data['peminjam_member_id'] }}
                            </span>
                        </div>
                        <div class="pt-2 border-t border-slate-200">
                            <span class="block text-xs font-medium text-slate-500 uppercase tracking-wide">
                                Total Bayar Edlink
                            </span>
                            <span class="mt-1 block text-2xl font-extrabold text-rose-600">
                                Rp {{ number_format($totalDendaFinal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Box Countdown --}}
        <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm sm:text-base text-slate-700 shadow-sm">
            <span>Direct ke Halaman Status dalam</span>
            <strong id="countdown" class="text-blue-600 text-lg sm:text-xl font-semibold">
                5
            </strong>
            <span>detik...</span>
        </div>

        {{-- Fallback link --}}
        <a href="{{ route('admin.status.index') }}"
           class="mt-4 inline-flex items-center justify-center text-sm text-blue-500 hover:text-slate-800">
            <span class="mr-1">&larr;</span>
            <span>Klik di sini jika gagal diarahkan</span>
        </a>
    </div>
</div>

{{-- Script countdown + redirect --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let seconds = 5;
        const countdownElement = document.getElementById('countdown');

        // Set awal
        if (countdownElement) {
            countdownElement.textContent = seconds;
        }

        const interval = setInterval(() => {
            seconds--;

            if (countdownElement && seconds >= 0) {
                countdownElement.textContent = seconds;
            }

            if (seconds <= 0) {
                clearInterval(interval);
                // 🚀 Redirect otomatis setelah countdown selesai
                window.location.href = "{{ route('admin.status.index') }}";
            }
        }, 1000);
    });
</script>
@endsection
