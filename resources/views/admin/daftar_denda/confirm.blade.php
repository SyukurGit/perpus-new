@extends('layouts.admin')

@section('header', 'Detail Final Pembayaran Denda')

@section('content')
{{-- 
  LANGKAH 1: 
  Kita bungkus semua dengan Alpine.js
  untuk mengelola status pop-up (modal).
--}}
<div x-data="{ 
    showModal: false, 
    paymentMethod: '', 
    paymentMethodText: '' 
}">

    {{-- 
      LANGKAH 2: 
      Beri <form> sebuah 'x-ref' agar bisa kita panggil (submit) dari pop-up.
    --}}
    <form action="{{ route('admin.checkout.process') }}" method="POST" x-ref="checkoutForm">
        @csrf

        {{-- Data Peminjam (Hidden) --}}
        <input type="hidden" name="peminjam_member_id" value="{{ $data['peminjam_member_id'] }}">
        <input type="hidden" name="peminjam_member_name" value="{{ $data['peminjam_member_name'] }}">

        {{-- 
          LANGKAH 3: 
          Tambahkan 1 input hidden baru.
          Value-nya akan diisi oleh Alpine.js (offline/online)
        --}}
        <input type="hidden" name="payment_method" x-model="paymentMethod">


        {{-- Sisa Kode HTML-mu (TIDAK BERUBAH) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Kolom Kiri: Detail Peminjam & Total FINAL --}}
            <div class="md:col-span-1 space-y-6">
                {{-- Detail Peminjam --}}
                <div class="bg-white rounded-lg border border-slate-200 p-5 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Peminjam</h3>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-500">Nama Peminjam</label>
                            <p class="mt-1 text-base font-medium text-slate-900">
                                {{ $data['peminjam_member_name'] }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-500">Member ID (NIM)</label>
                            <p class="mt-1 inline-flex rounded-md bg-slate-50 px-2.5 py-1 text-base font-mono text-slate-900 border border-slate-200">
                                {{ $data['peminjam_member_id'] }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan Total FINAL + Tombol Aksi --}}
                <div class="bg-white rounded-lg border border-slate-200 p-5 shadow-sm md:sticky md:top-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Total Pembayaran Final</h3>
                    <div class="border-t border-slate-200 pt-4">
                        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-1">
                            Total Denda yang Harus Dibayar
                        </p>
                        <p class="text-4xl font-bold text-rose-600">
                            Rp {{ number_format($totalDendaFinal, 0, ',', '.') }}
                        </p>
                    </div>

                    {{-- Tombol Pilih Metode Pembayaran --}}
                    <div class="mt-6 space-y-3">
                        {{-- 
                          LANGKAH 4: 
                          Ubah tombol dari type="submit" menjadi type="button".
                          Tambahkan @click untuk memicu pop-up (modal).
                        --}}
                        <button type="button"
                                @click="showModal = true; paymentMethod = 'offline'; paymentMethodText = 'Offline (Bayar Tunai)'"
                                class="w-full inline-flex items-center justify-center bg-blue-600 hover:bg-blue-900 text-white font-semibold py-3 px-4 rounded-lg shadow-sm transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-emerald-500">
                            <i class="fas fa-cash-register mr-2 text-sm"></i>
                            <span>Proses Pembayaran Offline</span>
                        </button>
                        
                        <button type="button"
                                @click="showModal = true; paymentMethod = 'online'; paymentMethodText = 'Proses Online (EdLink)'"
                                class="w-full inline-flex items-center justify-center bg-emerald-600 hover:bg-green-900 text-white font-semibold py-3 px-4 rounded-lg shadow-sm transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-blue-500">
                            <i class="fas fa-credit-card mr-2 text-sm"></i>
                            <span>Proses Online (EdLink)</span>
                        </button>
                    </div>

                    <a href="{{ route('admin.checkout.detail') }}"
                       class="w-full block text-center mt-4 text-sm text-slate-600 hover:text-slate-800">
                        &larr; Kembali untuk Edit
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan: Daftar Item (Read-Only) --}}
            <div class="md:col-span-2 space-y-4">
                <div class="bg-white rounded-lg border border-slate-200 shadow-sm">
                    <div class="p-5 border-b border-slate-200">
                        <h3 class="text-lg font-semibold text-slate-800">
                            Item yang Akan Dibayar
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Pastikan daftar item dan nominal denda sudah sesuai sebelum memproses pembayaran.
                        </p>
                    </div>

                    <div class="p-5 space-y-4">
                        @foreach($data['items'] as $loan_id => $item)
                            <input type="hidden" name="items[{{ $loan_id }}][denda_final]" value="{{ $item['denda_final'] }}">
                            <input type="hidden" name="items[{{ $loan_id }}][judul]" value="{{ $item['judul'] }}">
                            <input type="hidden" name="items[{{ $loan_id }}][item_code]" value="{{ $item['item_code'] }}">
                            <input type="hidden" name="items[{{ $loan_id }}][keterlambatan]" value="{{ $item['keterlambatan'] }}">
                            <input type="hidden" name="items[{{ $loan_id }}][keterangan]" value="{{ $item['keterangan'] ?? '' }}">

                            <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-2 space-y-1.5">
                                        <p class="font-semibold text-slate-900">
                                            {{ $item['judul'] }}
                                        </p>
                                        <p class="text-xs font-mono text-slate-500">
                                            {{ $item['item_code'] }}
                                        </p>
                                        <p class="text-sm text-slate-600">
                                            Keterlambatan:
                                            <span class="font-semibold">
                                                {{ floor($item['keterlambatan']) }} Hari
                                            </span>
                                        </p>
                                        @if (!empty($item['keterangan']))
                                            <p class="text-xs text-slate-400 italic mt-1">
                                                "{{ $item['keterangan'] }}"
                                            </p>
                                        @endif
                                    </div>
                                    <div class="md:col-span-1">
                                        <label class="block text-sm font-medium text-slate-500">
                                            Denda Final
                                        </label>
                                        <div class="mt-1 w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-rose-600">
                                            Rp {{ number_format($item['denda_final'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form> {{-- Form berakhir di sini --}}


    {{-- 
      LANGKAH 5:
      Ini adalah Modal (Pop-up) konfirmasi.
      Dibuat 100% dengan Tailwind dan Alpine.js
    --}}
    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center" 
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        {{-- Latar belakang gelap (Backdrop) --}}
        <div x-show="showModal" 
             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        
        {{-- Panel Modal --}}
        <div x-show="showModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative bg-white rounded-lg shadow-xl transform transition-all sm:my-8 sm:max-w-lg sm:w-full">
            
            {{-- Isi Modal --}}
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    {{-- Ikon --}}
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                            Konfirmasi Pembayaran
                        </h3>
                        <div class="mt-4">
                            <p class="text-sm text-gray-600">
                                Anda akan memproses transaksi ini. Pastikan data di bawah sudah benar.
                            </p>
                            
                            {{-- Data Konfirmasi yang kamu minta --}}
                            <ul class="mt-4 space-y-2 text-sm">
                                <li class="flex justify-between"><span class="text-gray-500">Nama Peminjam:</span> <strong class="text-gray-900">{{ $data['peminjam_member_name'] }}</strong></li>
                                <li class="flex justify-between"><span class="text-gray-500">NIM:</span> <strong class="text-gray-900 font-mono">{{ $data['peminjam_member_id'] }}</strong></li>
                                <li class="flex justify-between"><span class="text-gray-500">Admin:</span> <strong class="text-gray-900">{{ Auth::user()->name }}</strong></li>
                                <li class="flex justify-between"><span class="text-gray-500">Metode Bayar:</span> <strong class="font-semibold" x-text="paymentMethodText" :class="paymentMethod === 'offline' ? 'text-blue-600' : 'text-emerald-600'"></strong></li>
                                <li class="flex justify-between border-t pt-2 mt-2"><span class="text-base font-medium text-gray-500">Total Bayar Final:</span> <strong class="text-base font-bold text-rose-600">Rp {{ number_format($totalDendaFinal, 0, ',', '.') }}</strong></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Tombol Aksi Modal --}}
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                {{-- 
                  LANGKAH 6: 
                  Tombol Konfirmasi FINAL.
                  Tombol ini akan men-submit form 'checkoutForm'
                --}}
                <button type="button" 
                        @click="$refs.checkoutForm.submit()"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-150"
                        {{-- Ganti warna tombol berdasarkan metode bayar --}}
                        :class="paymentMethod === 'offline' ? 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500' : 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500'">
                    Ya, Konfirmasi Pembayaran
                </button>
                <button type="button" 
                        @click="showModal = false"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                    Batal
                </button>
            </div>
        </div>
    </div>

</div> 
@endsection