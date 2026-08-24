<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Verifikasi Surat Bebas Pustaka</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logouin2.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="bg-[#f3f6f1] text-slate-950 antialiased">
    @php
        $verifiedAt = now('Asia/Jakarta')->locale('id_ID')->isoFormat('D MMMM Y, HH:mm [WIB]');
    @endphp

    <div class="relative min-h-screen overflow-hidden px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <div class="absolute inset-x-0 top-0 h-80 bg-gradient-to-br from-emerald-950 via-emerald-800 to-[#b89145] sm:h-72"></div>
        <div class="absolute left-1/2 top-16 h-72 w-72 -translate-x-1/2 rounded-full bg-white/10 blur-3xl"></div>

        <main class="relative mx-auto flex min-h-[calc(100vh-2.5rem)] w-full max-w-3xl items-start sm:min-h-[calc(100vh-4rem)] sm:items-center">
            <section class="w-full overflow-hidden rounded-3xl border border-white/70 bg-white shadow-2xl shadow-emerald-950/10 sm:rounded-[2rem]">
                <div class="relative bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 px-5 py-6 text-white sm:px-8 sm:py-7">
                    <div class="absolute right-6 top-6 hidden text-[9rem] font-black leading-none text-white/5 sm:block">UIN</div>
                    <div class="relative flex items-start gap-3 sm:items-center sm:gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white p-2 shadow-xl shadow-black/10 ring-1 ring-white/50 sm:h-16 sm:w-16">
                            <img src="{{ asset('images/logouin2.png') }}" alt="Logo UIN Ar-Raniry" class="h-10 w-10 object-contain sm:h-12 sm:w-12">
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-100 sm:text-xs sm:tracking-[0.24em]">Sistem Verifikasi Resmi</p>
                            <h1 class="mt-1 text-lg font-bold tracking-tight sm:text-2xl">Surat Bebas Pustaka</h1>
                            <p class="mt-1 text-xs leading-5 text-emerald-50/85 sm:text-sm">UPT. Perpustakaan UIN Ar-Raniry Banda Aceh</p>
                        </div>
                    </div>
                </div>

                @if($valid)
                    <div class="px-5 py-6 sm:px-8 sm:py-8">
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="inline-flex max-w-full items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200 sm:px-4 sm:text-sm">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    Dokumen Asli dan Terverifikasi
                                </div>
                                <p class="mt-4 text-sm leading-6 text-slate-600">
                                    Data surat ini valid dan tercatat dalam database resmi UPT. Perpustakaan UIN Ar-Raniry.
                                </p>
                            </div>

                            <div class="w-full rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-left sm:w-auto sm:text-right">
                                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-emerald-700">Kode Verifikasi</p>
                                <p class="mt-1 break-all font-mono text-base font-black tracking-[0.16em] text-emerald-950 sm:text-lg sm:tracking-widest">{{ $surat->verificationCode() }}</p>
                            </div>
                        </div>

                        <div class="mt-6 rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-slate-50 p-4 shadow-sm sm:mt-7 sm:p-5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#a1782f] sm:text-xs sm:tracking-[0.22em]">Nomor Surat Resmi</p>
                            <p class="mt-2 break-words text-xl font-black tracking-tight text-slate-950 sm:text-2xl">{{ $surat->nomor_surat }}</p>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2 sm:gap-4">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_1px_0_rgba(15,23,42,0.03)]">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Nama Mahasiswa</p>
                                <p class="mt-1 break-words text-base font-bold text-slate-950">{{ $surat->nama }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_1px_0_rgba(15,23,42,0.03)]">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">NIM</p>
                                <p class="mt-1 break-all font-mono text-base font-bold text-slate-950">{{ $surat->nim }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_1px_0_rgba(15,23,42,0.03)]">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Program Studi</p>
                                <p class="mt-1 break-words text-base font-bold text-slate-950">{{ $surat->prodi }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_1px_0_rgba(15,23,42,0.03)]">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Tanggal Terbit</p>
                                <p class="mt-1 text-base font-bold text-slate-950">{{ $surat->created_at->locale('id_ID')->isoFormat('D MMMM Y') }}</p>
                            </div>
                        </div>

                        <div class="mt-5 rounded-3xl border border-emerald-200 bg-emerald-50 p-4 sm:mt-6 sm:p-5">
                            <div class="flex gap-3">
                                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-emerald-950">Diverifikasi pada {{ $verifiedAt }}</p>
                                    <p class="mt-1 text-sm leading-6 text-emerald-900/80">Dokumen sah selama data pada halaman ini sesuai dengan surat fisik atau PDF yang diperiksa.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="px-5 py-6 sm:px-8 sm:py-8">
                        <div class="inline-flex max-w-full items-center gap-2 rounded-full bg-red-50 px-3.5 py-2 text-xs font-bold text-red-800 ring-1 ring-red-200 sm:px-4 sm:text-sm">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3.75m0 3.75h.008M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
                            Dokumen Tidak Valid
                        </div>

                        <div class="mt-5 rounded-3xl border border-red-200 bg-red-50 p-5 sm:mt-6 sm:p-6">
                            <h2 class="text-lg font-black tracking-tight text-red-950 sm:text-xl">Verifikasi tidak berhasil</h2>
                            <p class="mt-3 text-sm leading-6 text-red-900/80">
                                Surat dengan data ini tidak ditemukan dalam database resmi, belum memiliki nomor surat, atau kode verifikasi tidak sesuai.
                            </p>
                            <p class="mt-4 text-sm font-semibold text-red-950">
                                Jangan gunakan dokumen ini sebagai bukti resmi sebelum dikonfirmasi langsung ke UPT. Perpustakaan UIN Ar-Raniry.
                            </p>
                        </div>

                        <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-600">
                            Waktu pemeriksaan: <strong class="text-slate-950">{{ $verifiedAt }}</strong>
                        </div>
                    </div>
                @endif

                <footer class="border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-8">
                    <div class="flex flex-col items-center gap-3 text-center text-xs leading-5 text-slate-500 sm:flex-row sm:justify-between sm:text-left">
                        <div>
                            <p class="font-medium text-slate-600">&copy; {{ date('Y') }} UPT. Perpustakaan UIN Ar-Raniry</p>
                            <p class="mt-0.5 text-[11px] text-slate-400">Halaman ini hanya untuk verifikasi keaslian dokumen.</p>
                        </div>

                        <p class="inline-flex items-center gap-1.5 whitespace-nowrap text-[11px] text-slate-400">
                            <span>Developed by</span>
                            <a
                                href="https://syukur.dev"
                                target="_blank"
                                rel="noopener noreferrer"
                                referrerpolicy="no-referrer"
                                aria-label="Kunjungi syukur.dev, dibuka di tab baru"
                                class="inline-flex items-center gap-1 font-semibold text-emerald-700 transition hover:text-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2"
                            >
                                syukur.dev
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10 7.5H6.75A2.25 2.25 0 0 0 4.5 9.75v7.5a2.25 2.25 0 0 0 2.25 2.25h7.5a2.25 2.25 0 0 0 2.25-2.25V14" />
                                </svg>
                            </a>
                        </p>
                    </div>
                </footer>
            </section>
        </main>
    </div>
</body>
</html>
