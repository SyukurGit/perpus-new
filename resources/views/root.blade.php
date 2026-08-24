<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cek Denda & Cetak Surat Bebas Pustaka - UIN Ar-Raniry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Layanan cek denda dan cetak surat bebas pustaka Perpustakaan UIN Ar-Raniry.">
    <link rel="icon" type="image/png" href="{{ asset('images/logouin2.png') }}">

    @vite('resources/css/app.css')
</head>
<body class="bg-slate-950 text-slate-100 antialiased">
    @php
        $hasMahasiswa = isset($mahasiswa);
        $hasSurat = isset($surat) && $surat;
        $hasSuratDraft = isset($suratRecord) && $suratRecord && !$hasSurat;
        $hasPendingOnlinePayment = ($pendingOnlinePaymentCount ?? 0) > 0;
        $hasLoanUpdateFailedPayment = ($loanUpdateFailedPaymentCount ?? 0) > 0;
        $primaryMahasiswaKeys = ['nama', 'nim', 'program_studi', 'alamat'];
        $extraMahasiswaDetails = $hasMahasiswa
            ? collect($mahasiswa)
                ->reject(fn ($value, $key) => in_array($key, $primaryMahasiswaKeys, true))
                ->filter(fn ($value) => is_scalar($value) && filled($value))
            : collect();
    @endphp

    <div class="relative min-h-screen overflow-hidden">
        <div class="absolute inset-0">
            <img src="{{ asset('images/1.jpg') }}" alt="Perpustakaan UIN Ar-Raniry" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(16,185,129,0.28),transparent_32%),linear-gradient(135deg,rgba(2,6,23,0.96),rgba(15,23,42,0.9)_45%,rgba(6,78,59,0.82))]"></div>
        </div>

        <main class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col px-4 py-5 sm:px-6 lg:px-8">
            <header class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="rounded-2xl bg-white p-2 shadow-lg shadow-slate-950/20">
                        <img src="{{ asset('images/logoopac.png') }}" alt="Logo OPAC" class="h-8 w-auto sm:h-10">
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-white sm:text-base">
                            <span class="sm:hidden">Pustaka UIN</span>
                            <span class="hidden sm:inline">Perpustakaan UIN Ar-Raniry</span>
                        </p>
                        <p class="text-[10px] text-slate-300 sm:text-xs">
                            <span class="sm:hidden">Cek denda & cetak surat</span>
                            <span class="hidden sm:inline">Layanan cek denda dan cetak surat bebas pustaka</span>
                        </p>
                    </div>
                </div>

               <a href="/login"
   aria-label="Login admin"
   class="hidden lg:inline-flex items-center justify-center rounded-full
          border border-white/20 bg-white/10 px-4 py-2
          text-xs font-semibold text-white/80
          backdrop-blur-md transition
          hover:border-white/40 hover:bg-white/15 hover:text-white
          focus:outline-none focus:ring-2 focus:ring-white/30">
    Admin
</a>
            </header>

            <section class="grid flex-1 items-center gap-8 py-8 lg:grid-cols-[0.9fr_1.1fr] lg:py-14">
                <div class="max-w-2xl">
                    <div class="mb-4 inline-flex items-center rounded-full border border-emerald-300/25 bg-emerald-300/10 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-100 sm:mb-5 sm:px-4 sm:py-2 sm:text-xs">
                        Bebas Pustaka
                    </div>

                    <h1 class="text-3xl font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl">
                        <span class="sm:hidden">Cek Denda & Cetak Surat Bebas Pustaka.</span>
                        <span class="hidden sm:inline">Layanan Cek Denda & Cetak Surat Bebas Pustaka.</span>
                    </h1>

                    <div class="mt-5 rounded-3xl border border-white/12 bg-white/10 p-4 shadow-2xl shadow-slate-950/20 backdrop-blur-md sm:mt-6 sm:p-6">
                        <p class="text-sm leading-relaxed text-slate-100 sm:text-base sm:leading-7">
                            <span class="sm:hidden">Selesaikan pinjaman dan denda sebelum mencetak surat. Masukkan NIM untuk verifikasi dan cek status.</span>
                            <span class="hidden sm:inline">Mahasiswa wajib menyelesaikan pinjaman buku dan denda keterlambatan sebelum mencetak surat bebas pustaka. Masukkan NIM kamu untuk mengecek status tanggungan dan mencetak surat langsung dari sistem.</span>
                        </p>
                    </div>
                </div>

                <section id="cek-denda" class="overflow-hidden rounded-3xl border border-white/15 bg-white text-slate-900 shadow-2xl shadow-slate-950/40 sm:rounded-[2rem]">
                    <div class="border-b border-slate-200 bg-slate-50 p-5 sm:px-6">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-700 sm:text-xs">Cek Publik</p>
                                <h2 class="mt-1 text-xl font-semibold text-slate-950 sm:text-2xl">Cari status dengan NIM</h2>
                            </div>
                            <img src="{{ asset('images/logouin2.png') }}" alt="Logo UIN" class="h-9 w-9 object-contain sm:h-11 sm:w-11">
                        </div>

                         @if(session('public_error'))
                            <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                {{ session('public_error') }}
                            </div>
                         @endif

                          @if($public_sync_message ?? false)
                              @php
                                  $syncLevel = $public_sync_level ?? 'info';
                                  $syncClass = match ($syncLevel) {
                                      'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                      'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
                                      'error' => 'border-red-200 bg-red-50 text-red-800',
                                      default => 'border-blue-200 bg-blue-50 text-blue-800',
                                  };
                              @endphp
                              <div class="mt-4 rounded-2xl border px-4 py-3 text-sm {{ $syncClass }}">
                                  {{ $public_sync_message }}
                              </div>
                          @endif

                         @if($public_surat_message ?? false)
                             <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                 {{ $public_surat_message }}
                             </div>
                         @endif

                        @if ($errors->any())
                            <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                {{ $errors->first() }}
                            </div>
                        @endif

                         <form action="{{ route('public.search') }}" method="POST" class="mt-4 sm:mt-5">
    @csrf

    <label for="nim" class="sr-only">NIM Mahasiswa</label>

    <div class="flex items-center gap-2 sm:gap-4">

        {{-- Input --}}
        <div class="flex h-11 min-w-0 flex-1 items-center rounded-xl border border-slate-300 bg-white shadow-sm transition
                    focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-100
                    sm:h-14 sm:rounded-2xl sm:focus-within:ring-4">

            <div class="flex shrink-0 items-center justify-center pl-3 pr-2 sm:pl-4 sm:pr-3">
                <svg
                    class="h-4 w-4 text-slate-400 sm:h-5 sm:w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>

            <input
                type="text"
                id="nim"
                name="nim"
                value="{{ old('nim', $searchedNim ?? data_get($mahasiswa ?? [], 'nim')) }}"
                autocomplete="off"
                inputmode="numeric"
                placeholder="Masukkan NIM"
                class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 pr-2
                       text-sm font-medium text-slate-900 placeholder:text-slate-400
                       outline-none focus:border-0 focus:ring-0
                       sm:pr-4 sm:text-base"
                required
            >
        </div>

        {{-- Tombol --}}
        <button
            type="submit"
            aria-label="Cari NIM"
            class="flex h-11 shrink-0 items-center justify-center rounded-xl
                   bg-slate-950 px-4 text-sm font-semibold text-white shadow-sm
                   transition hover:bg-slate-800
                   focus:outline-none focus:ring-2 focus:ring-slate-300
                   sm:h-14 sm:px-8 sm:text-base sm:shadow-md"
        >
            <span class="sm:hidden">
                <svg
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 12h14m-6-6 6 6-6 6"
                    />
                </svg>
            </span>

            <span class="hidden sm:inline">Cari</span>
        </button>
    </div>

    <p class="mt-2 hidden text-xs text-slate-500 sm:block">
        Pastikan nomor NIM diisi dengan benar
    </p>
</form>

                         @if($hasMahasiswa)
                             <form action="{{ route('public.lookup.clear') }}" method="POST" class="mt-3">
                                 @csrf
                                 <button type="submit" class="text-[11px] font-semibold text-slate-500 transition hover:text-red-600 sm:text-xs">
                                     Bersihkan hasil pencarian
                                 </button>
                             </form>
                         @endif
                     </div>

                    <div class="p-4 sm:px-6 sm:py-6">
                        @unless($hasMahasiswa)
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center sm:rounded-3xl sm:p-8">
                                <p class="text-sm font-semibold text-slate-900">Masukkan NIM untuk mulai.</p>
                                <p class="mt-2 text-xs leading-6 text-slate-500 sm:text-sm">Jika data ditemukan, informasi mahasiswa dan tombol cek status pustaka akan tampil di panel ini.</p>
                            </div>
                        @else
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-5">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-700 sm:text-xs">Data Mahasiswa</p>
                                        <h3 class="mt-1 text-xl font-semibold text-slate-950 sm:mt-2 sm:text-2xl">{{ data_get($mahasiswa, 'nama', '-') }}</h3>
                                        <p class="mt-1 text-sm font-medium text-slate-500">{{ data_get($mahasiswa, 'nim', '-') }}</p>
                                    </div>
                                    @if(isset($loanStatus))
                                        <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-[11px] font-semibold sm:py-1 sm:text-xs {{ $loanStatus['type'] === 'clear' ? 'bg-emerald-100 text-emerald-700' : (in_array($loanStatus['type'], ['has_fine', 'borrowed'], true) ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                            {{ $loanStatus['type'] === 'clear' ? 'Aman' : ($loanStatus['type'] === 'has_fine' ? 'Ada Denda' : ($loanStatus['type'] === 'borrowed' ? 'Sedang Meminjam' : 'Gagal Cek')) }}
                                        </span>
                                    @endif
                                </div>

                                 <dl class="mt-4 grid gap-3 sm:mt-5 sm:grid-cols-2">
                                    <div class="rounded-xl bg-slate-50 p-3 sm:rounded-2xl sm:p-4">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs">Program Studi</dt>
                                        <dd class="mt-1 text-sm font-medium text-slate-900">{{ data_get($mahasiswa, 'program_studi', '-') }}</dd>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 p-3 sm:rounded-2xl sm:p-4">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs">Alamat</dt>
                                        <dd class="mt-1 text-xs leading-5 text-slate-700 sm:text-sm sm:leading-6">{{ data_get($mahasiswa, 'alamat', '-') }}</dd>
                                    </div>
                                 </dl>

                                 @if($extraMahasiswaDetails->isNotEmpty())
                                     <details class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:rounded-2xl sm:p-4">
                                         <summary class="cursor-pointer text-xs font-semibold text-slate-700 sm:text-sm">Lihat detail data lainnya</summary>
                                     </details>
                                @endif

                             @if(!isset($loanStatus))
                                    @if($hasSurat)
                                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:mt-5 sm:rounded-2xl sm:p-5">
                                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-700 sm:text-xs">Surat Tersedia</p>
                                            <h3 class="mt-1 text-base font-semibold text-emerald-950 sm:mt-2 sm:text-lg">Surat Bebas Pustaka siap dicetak.</h3>
                                            <p class="mt-1 text-xs text-emerald-800 sm:text-sm">Download dan cetak surat Anda langsung dari sini.</p>
                                             <!--<a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('public.surat.download', now()->addMinutes(30), ['id' => $surat->id]) }}" target="_blank" rel="noopener"
                                                class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 sm:mt-4 sm:w-auto sm:rounded-2xl sm:px-5">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                Cetak Surat (PDF)
                                            </a> -->
                                        </div>
                                     @else
                                         <form id="fineCheckForm" action="{{ route('public.fine.check') }}" method="POST" class="mt-4 sm:mt-5">
                                            @csrf
                                            <input type="hidden" name="nim" value="{{ data_get($mahasiswa, 'nim') }}">
                                            <button id="fineCheckButton" type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 sm:rounded-2xl sm:px-5">
                                                <span id="fineCheckSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                                <span id="fineCheckText">Cek Status Denda & Cetak Surat</span>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                             </div> 

                             @if($hasLoanUpdateFailedPayment)
                                 <div class="mt-4 rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-orange-50 p-4 shadow-sm sm:mt-5 sm:rounded-3xl sm:p-5">
                                     <div class="flex items-start gap-3">
                                         <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-rose-600 text-white shadow-lg shadow-rose-900/20">
                                             <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 4h.01M10.29 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                             </svg>
                                         </div>
                                         <div class="min-w-0 flex-1">
                                             <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-rose-700 sm:text-xs">Pembayaran Sudah Lunas</p>
                                             <h3 class="mt-1 text-base font-semibold text-rose-950 sm:text-lg">Denda belum berhasil dihapus.</h3>
                                             <p class="mt-1 text-xs leading-5 text-rose-800 sm:text-sm sm:leading-6">
                                                 Pembayaran Anda sudah lunas di EdLink/Sevima, tetapi sistem perpustakaan belum berhasil memperbarui data denda. Coba sinkron hapus denda tanpa mengecek Sevima ulang.
                                             </p>
                                         </div>
                                     </div>
                                     <form action="{{ route('public.payment.sync') }}" method="POST" class="mt-3 sm:mt-4" id="publicPaymentSyncForm">
                                         @csrf
                                         <input type="hidden" name="nim" value="{{ data_get($mahasiswa, 'nim') }}">
                                         <button id="publicPaymentSyncButton" type="submit" data-loading-text="Menghapus denda di sistem perpustakaan... jangan tutup halaman" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-rose-900/25 transition hover:bg-rose-700 disabled:cursor-wait disabled:opacity-80 sm:w-auto sm:rounded-2xl sm:px-5">
                                             <span id="publicPaymentSyncSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                             </svg>
                                             <span id="publicPaymentSyncText">Sinkron Hapus Denda</span>
                                         </button>
                                     </form>
                                 </div>
                             @endif

                             @isset($loanStatus)
                                @if($hasPendingOnlinePayment && !$hasLoanUpdateFailedPayment)
                                     <div class="mt-4 rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 to-sky-50 p-4 shadow-sm sm:mt-5 sm:rounded-3xl sm:p-5">
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-900/20">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-indigo-700 sm:text-xs">Pembayaran EdLink</p>
                                                <h3 class="mt-1 text-base font-semibold text-indigo-950 sm:text-lg">Menunggu sinkronisasi pembayaran.</h3>
                                                <p class="mt-1 text-xs leading-5 text-indigo-800 sm:text-sm sm:leading-6">
                                                    Sudah bayar? Sinkronkan untuk cek Sevima dan update status denda. Jangan refresh sampai hasil muncul.
                                                </p>
                                            </div>
                                        </div>
                                        <form action="{{ route('public.payment.sync') }}" method="POST" class="mt-3 sm:mt-4" id="publicPaymentSyncForm">
                                            @csrf
                                            <input type="hidden" name="nim" value="{{ data_get($mahasiswa, 'nim') }}">
                                            <button id="publicPaymentSyncButton" type="submit" data-loading-text="Mengecek ke Sevima... jangan tutup halaman" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-900/25 transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-80 sm:w-auto sm:rounded-2xl sm:px-5">
                                                <span id="publicPaymentSyncSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span id="publicPaymentSyncText">Sinkron Status Pembayaran EdLink</span>
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                 <div class="mt-4 sm:mt-5">
                                     @if($loanStatus['type'] === 'clear')
                                         <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:rounded-3xl sm:p-5">
                                             <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-700 sm:text-xs">Status Aman</p>
                                             <h3 class="mt-1 text-lg font-semibold text-emerald-950 sm:mt-2 sm:text-xl">{{ data_get($mahasiswa, 'nama', 'Mahasiswa') }} bebas tanggungan denda.</h3>
                                             @if($hasSurat)
                                                 <p class="mt-1 text-xs leading-5 text-emerald-800 sm:mt-2 sm:text-sm sm:leading-6">Surat Bebas Pustaka sudah diterbitkan. Silakan cetak langsung.</p>
                                                  <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('public.surat.download', now()->addMinutes(30), ['id' => $surat->id]) }}" target="_blank" rel="noopener"
                                                     class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 sm:mt-4 sm:w-auto sm:rounded-2xl sm:px-5">
                                                     <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                     Cetak Surat (PDF)
                                                 </a>
                                             @elseif($hasSuratDraft)
                                                 <p class="mt-1 text-xs leading-5 text-emerald-800 sm:mt-2 sm:text-sm sm:leading-6">Surat tercatat, tetapi masih menunggu nomor otomatis dari admin.</p>
                                                 <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs font-medium text-amber-800 sm:mt-4 sm:rounded-2xl sm:px-4 sm:text-sm">
                                                     Surat belum bisa dicetak. Silakan hubungi admin perpustakaan.
                                                 </div>
                                             @elseif(($suratNumberingMode ?? 'manual') !== 'auto')
                                                 <p class="mt-1 text-xs leading-5 text-emerald-800 sm:mt-2 sm:text-sm sm:leading-6">{{ $loanStatus['message'] }}</p>
                                                 <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs font-medium text-amber-800 sm:mt-4 sm:rounded-2xl sm:px-4 sm:text-sm">
                                                     Surat belum bisa dicetak otomatis. Silakan hubungi admin perpustakaan.
                                                 </div>
                                             @else
                                                 <p class="mt-1 text-xs leading-5 text-emerald-800 sm:mt-2 sm:text-sm sm:leading-6">{{ $loanStatus['message'] }}</p>
                                                 <form action="{{ route('public.surat.generate') }}" method="POST" class="mt-3 sm:mt-4" id="publicSuratGenerateForm">
                                                     @csrf
                                                      <input type="hidden" name="nim" value="{{ data_get($mahasiswa, 'nim') }}">
                                                     <button id="publicSuratGenerateButton" type="button" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 sm:w-auto sm:rounded-2xl sm:px-5">
                                                          <span id="publicSuratGenerateSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                                          <span id="publicSuratGenerateText">Cetak Surat Bebas Pustaka</span>
                                                      </button>
                                                  </form>
                                             @endif
                                         </div>
                                     @elseif($loanStatus['type'] === 'has_fine')
                                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:rounded-3xl sm:p-5">
                                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-700 sm:text-xs">Ada Tanggungan Denda</p>
                                            <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                                                <div>
                                                    <h3 class="text-lg font-semibold text-amber-950 sm:text-xl">Selesaikan denda untuk cetak surat.</h3>
                                                    <p class="mt-1 text-xs leading-5 text-amber-800 sm:mt-2 sm:text-sm sm:leading-6">{{ $loanStatus['message'] }}</p>
                                                </div>
                                                <div class="mt-2 text-left sm:mt-0 sm:text-right">
                                                    <p class="text-[11px] text-amber-700 sm:text-xs">Total estimasi</p>
                                                    <p class="text-xl font-semibold text-amber-950 sm:text-2xl">Rp {{ number_format($loanStatus['total_denda'], 0, ',', '.') }}</p>
                                                </div>
                                             </div>

                                             @if($hasPendingOnlinePayment)
                                                 <div class="mt-3 rounded-xl border border-blue-200 bg-blue-50 px-3 py-3 text-xs leading-5 text-blue-800 sm:mt-4 sm:rounded-2xl sm:px-4 sm:text-sm sm:leading-6">
                                                     Pembayaran EdLink sedang diproses. Tekan tombol sinkron status di atas setelah pembayaran sukses.
                                                 </div>
                                             @endif

                                             <div class="mt-4 overflow-x-auto rounded-xl border border-amber-200 bg-white sm:mt-5 sm:rounded-2xl">
                                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-sm">
                                                    <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                                        <tr>
                                                            <th class="px-3 py-3 font-semibold sm:px-4">Buku</th>
                                                            <th class="px-3 py-3 font-semibold sm:px-4">Terlambat</th>
                                                            <th class="px-3 py-3 font-semibold sm:px-4">Denda</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200 bg-white">
                                                        @foreach($loanStatus['loans'] as $loan)
                                                            <tr>
                                                                <td class="px-3 py-3 align-top sm:px-4 sm:py-4">
                                                                    <p class="font-semibold text-slate-950">{{ $loan['title'] ?? 'Judul tidak tersedia' }}</p>
                                                                    <p class="mt-1 text-[10px] text-slate-500 sm:text-xs">Kode: {{ $loan['item_code'] ?? '-' }}</p>
                                                                    <p class="mt-1 text-[10px] text-slate-500 sm:text-xs">Jatuh tempo: {{ $loan['due_date'] ?? '-' }}</p>
                                                                </td>
                                                                <td class="px-3 py-3 align-top text-slate-700 sm:px-4 sm:py-4">{{ (int) ($loan['keterlambatan'] ?? 0) }} hari</td>
                                                                <td class="px-3 py-3 align-top font-semibold text-slate-950 sm:px-4 sm:py-4">Rp {{ number_format((int) ($loan['denda'] ?? 0), 0, ',', '.') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                         </div>
                                     @elseif($loanStatus['type'] === 'borrowed')
                                         <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:rounded-3xl sm:p-5">
                                             <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-700 sm:text-xs">Sedang Meminjam</p>
                                             <h3 class="mt-1 text-lg font-semibold text-amber-950 sm:mt-2 sm:text-xl">Surat Bebas Pustaka belum bisa dicetak.</h3>
                                             <p class="mt-1 text-xs leading-5 text-amber-800 sm:mt-2 sm:text-sm sm:leading-6">{{ $loanStatus['message'] }}</p>

                                             <div class="mt-4 overflow-x-auto rounded-xl border border-amber-200 bg-white sm:mt-5 sm:rounded-2xl">
                                                 <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-sm">
                                                     <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                                         <tr>
                                                             <th class="px-3 py-3 font-semibold sm:px-4">Buku</th>
                                                             <th class="px-3 py-3 font-semibold sm:px-4">Status</th>
                                                         </tr>
                                                     </thead>
                                                     <tbody class="divide-y divide-slate-200 bg-white">
                                                         @foreach($loanStatus['loans'] as $loan)
                                                             <tr>
                                                                 <td class="px-3 py-3 align-top sm:px-4 sm:py-4">
                                                                     <p class="font-semibold text-slate-950">{{ $loan['title'] ?? 'Judul tidak tersedia' }}</p>
                                                                     <p class="mt-1 text-[10px] text-slate-500 sm:text-xs">Kode: {{ $loan['item_code'] ?? '-' }}</p>
                                                                     <p class="mt-1 text-[10px] text-slate-500 sm:text-xs">Jatuh tempo: {{ $loan['due_date'] ?? '-' }}</p>
                                                                 </td>
                                                                 <td class="px-3 py-3 align-top font-medium text-amber-800 sm:px-4 sm:py-4">Sedang dipinjam</td>
                                                             </tr>
                                                         @endforeach
                                                     </tbody>
                                                 </table>
                                             </div>
                                         </div>
                                     @else
                                         <div class="rounded-2xl border border-red-200 bg-red-50 p-4 sm:rounded-3xl sm:p-5">
                                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-red-700 sm:text-xs">Gagal Cek</p>
                                            <h3 class="mt-1 text-lg font-semibold text-red-950 sm:mt-2 sm:text-xl">Status denda belum bisa dipastikan.</h3>
                                            <p class="mt-1 text-xs leading-5 text-red-800 sm:mt-2 sm:text-sm sm:leading-6">{{ $loanStatus['message'] }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endisset
                        @endunless
                    </div>
                </section>
            </section>

            <footer class="mt-auto border-t border-white/10 py-5 text-[11px] leading-5 text-slate-300/70 sm:text-xs">
                <div class="flex flex-col items-center gap-3 text-center sm:flex-row sm:justify-between sm:text-left">
                    <div>
                        <p class="font-medium text-slate-200/85">&copy; {{ date('Y') }} Perpustakaan UIN Ar-Raniry</p>
                        <p class="mt-0.5 text-[10px] text-slate-400/70 sm:text-[11px]">Layanan cek denda dan Surat Bebas Pustaka.</p>
                    </div>

                    <p class="inline-flex items-center gap-1.5 whitespace-nowrap text-[10px] text-slate-400/80 sm:text-[11px]">
                        <span>Developed by</span>
                        <a
                            href="https://syukur.dev"
                            target="_blank"
                            rel="noopener noreferrer"
                            referrerpolicy="no-referrer"
                            aria-label="Kunjungi syukur.dev, dibuka di tab baru"
                            class="inline-flex items-center gap-1 rounded-sm font-semibold text-emerald-300 transition hover:text-emerald-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            syukur.dev
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10 7.5H6.75A2.25 2.25 0 0 0 4.5 9.75v7.5a2.25 2.25 0 0 0 2.25 2.25h7.5a2.25 2.25 0 0 0 2.25-2.25V14" />
                            </svg>
                        </a>
                    </p>
                </div>
            </footer>
        </main>
    </div>

    <div id="publicSuratConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 px-4 py-6 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="publicSuratConfirmTitle">
        <div class="w-full max-w-md rounded-3xl border border-white/10 bg-white p-5 text-slate-900 shadow-2xl shadow-slate-950/40 sm:p-6">
            <div class="flex items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
                </div>
                <div>
                    <h2 id="publicSuratConfirmTitle" class="text-lg font-semibold text-slate-950">Konfirmasi Pembuatan Surat</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Anda akan membuat Surat Bebas Pustaka secara mandiri. Pastikan data mahasiswa yang tampil sudah benar dan seluruh tanggungan perpustakaan sudah selesai.
                    </p>
                </div>
            </div>

            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900">
                Pembuatan surat ini akan tercatat di sistem dan digunakan untuk keperluan resmi. Jangan membuat surat untuk percobaan atau penggunaan sembarangan.
            </div>

            <label for="publicSuratConsent" class="mt-4 flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-700">
                <input id="publicSuratConsent" type="checkbox" class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Saya menyatakan data saya benar dan memahami bahwa surat ini dibuat secara sadar untuk keperluan resmi.</span>
            </label>

            <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button id="publicSuratCancelButton" type="button" class="inline-flex w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 sm:w-auto">
                    Batal
                </button>
                <button id="publicSuratConfirmButton" type="button" disabled class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none sm:w-auto">
                    Ya, Buat Surat
                </button>
            </div>
        </div>
    </div>

    <script>
        @if($hasMahasiswa || session('public_error') || $errors->any())
            window.addEventListener('load', function () {
                const resultPanel = document.getElementById('cek-denda');

                if (!resultPanel) {
                    return;
                }

                resultPanel.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            });
        @endif

        const fineCheckForm = document.getElementById('fineCheckForm');

        if (fineCheckForm) {
            fineCheckForm.addEventListener('submit', function () {
                const button = document.getElementById('fineCheckButton');
                const spinner = document.getElementById('fineCheckSpinner');
                const text = document.getElementById('fineCheckText');

                if (!button || !spinner || !text) {
                    return;
                }

                button.disabled = true;
                button.classList.add('cursor-wait', 'opacity-80');
                spinner.classList.remove('hidden');
                text.textContent = 'Mengecek denda...';
            });
        }

        const publicPaymentSyncForm = document.getElementById('publicPaymentSyncForm');

        if (publicPaymentSyncForm) {
            publicPaymentSyncForm.addEventListener('submit', function () {
                const button = document.getElementById('publicPaymentSyncButton');
                const spinner = document.getElementById('publicPaymentSyncSpinner');
                const text = document.getElementById('publicPaymentSyncText');

                if (!button || !spinner || !text) {
                    return;
                }

                button.disabled = true;
                button.classList.add('cursor-wait', 'opacity-80');
                spinner.classList.remove('hidden');
                text.textContent = button.dataset.loadingText || 'Memproses sinkronisasi... jangan tutup halaman';
            });
        }

        const publicSuratGenerateForm = document.getElementById('publicSuratGenerateForm');
        const publicSuratGenerateButton = document.getElementById('publicSuratGenerateButton');
        const publicSuratConfirmModal = document.getElementById('publicSuratConfirmModal');
        const publicSuratConsent = document.getElementById('publicSuratConsent');
        const publicSuratCancelButton = document.getElementById('publicSuratCancelButton');
        const publicSuratConfirmButton = document.getElementById('publicSuratConfirmButton');
        let publicSuratSubmitConfirmed = false;

        function openPublicSuratConfirmModal() {
            if (!publicSuratConfirmModal) {
                return;
            }

            publicSuratConfirmModal.classList.remove('hidden');
            publicSuratConfirmModal.classList.add('flex');

            if (publicSuratConsent) {
                publicSuratConsent.checked = false;
            }

            if (publicSuratConfirmButton) {
                publicSuratConfirmButton.disabled = true;
            }

            setTimeout(function () {
                publicSuratConsent?.focus();
            }, 50);
        }

        function closePublicSuratConfirmModal() {
            if (!publicSuratConfirmModal) {
                return;
            }

            publicSuratConfirmModal.classList.add('hidden');
            publicSuratConfirmModal.classList.remove('flex');
        }

        if (publicSuratGenerateForm) {
            publicSuratGenerateButton?.addEventListener('click', openPublicSuratConfirmModal);

            publicSuratConsent?.addEventListener('change', function () {
                if (publicSuratConfirmButton) {
                    publicSuratConfirmButton.disabled = !this.checked;
                }
            });

            publicSuratCancelButton?.addEventListener('click', closePublicSuratConfirmModal);

            publicSuratConfirmModal?.addEventListener('click', function (event) {
                if (event.target === publicSuratConfirmModal) {
                    closePublicSuratConfirmModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && publicSuratConfirmModal && !publicSuratConfirmModal.classList.contains('hidden')) {
                    closePublicSuratConfirmModal();
                }
            });

            publicSuratConfirmButton?.addEventListener('click', function () {
                if (!publicSuratConsent?.checked) {
                    return;
                }

                publicSuratSubmitConfirmed = true;
                closePublicSuratConfirmModal();
                publicSuratGenerateForm.requestSubmit();
            });

            publicSuratGenerateForm.addEventListener('submit', function (event) {
                if (!publicSuratSubmitConfirmed) {
                    event.preventDefault();
                    openPublicSuratConfirmModal();
                    return;
                }

                const button = document.getElementById('publicSuratGenerateButton');
                const spinner = document.getElementById('publicSuratGenerateSpinner');
                const text = document.getElementById('publicSuratGenerateText');

                if (!button || !spinner || !text) {
                    return;
                }

                button.disabled = true;
                button.classList.add('cursor-wait', 'opacity-80');
                spinner.classList.remove('hidden');
                text.textContent = 'Mencetak surat...';
            });
        }

    </script>
</body>
</html>
