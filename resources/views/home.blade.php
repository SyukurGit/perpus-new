<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Login | OPAC </title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logouin2.png') }}">

    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">

    {{-- Background gradient --}}
    <div class="fixed inset-0 bg-gradient-to-br from-slate-900 via-slate-950 to-slate-900"></div>
    <div class="fixed inset-0 opacity-60 mix-blend-soft-light pointer-events-none">
        <div class="absolute -top-40 -left-32 w-80 h-80 bg-purple-500/40 blur-3xl rounded-full"></div>
        <div class="absolute -bottom-40 -right-20 w-96 h-96 bg-blue-500/40 blur-3xl rounded-full"></div>
    </div>

    {{-- Main content --}}
    <div class="relative z-10 flex items-center justify-center min-h-screen px-4 py-8">
        <div class="w-full max-w-5xl">
            <div class="grid md:grid-cols-2 bg-slate-900/80 border border-slate-800/80 rounded-3xl shadow-2xl overflow-hidden backdrop-blur-xl">

                {{-- Left: Hero image --}}
                <div class="relative hidden md:block">
                    <img
                        src="{{ asset('images/1.jpg') }}"
                        alt="Perpustakaan UIN Ar-Raniry"
                        class="h-full w-full object-cover"
                    >

                    {{-- Overlay gradient --}}
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/40 to-transparent"></div>

                    {{-- Small branding on image --}}
                    <div class="absolute bottom-6 left-6 right-6">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="h-12 w-12 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center">
                                {{-- Logo placeholder, bebas nanti ganti --}}
                                <img
                                    src="{{ asset('images/logouin.png') }}"
                                    alt="Logo OPAC"
                                    class="h-13 w-13 object-contain"
                                >
                            </div>
                            <div>
                                <p class="text-xs font-medium tracking-[0.2em] text-slate-200/70 uppercase">
                                    Sistem Kelola Pembayaran Denda
                                </p>
                                <p class="text-sm text-slate-200/80">
                                    OPAC UIN Ar-Raniry
                                </p>
                            </div>
                        </div>

                        <p class="text-sm leading-relaxed text-slate-100/80">
                            Satu portal terintegrasi untuk mengelola denda peminjaman,
                            memantau status pembayaran, dan pantau kedisiplinan peminjaman.
                        </p>
                    </div>
                </div>

                {{-- Right: Auth card --}}
                <div class="flex items-center">
                    <div class="w-full px-6 py-8 sm:px-8 sm:py-10 space-y-8">

                        {{-- Header --}}
                        <header class="space-y-4 text-center">

                            {{-- Logo persegi panjang di tengah atas (placeholder) --}}
                            <div class="flex justify-center">
    <div class="bg-white rounded-xl p-3 shadow-md">
        <img
            src="{{ asset('images/logoopac.png') }}"
            alt="Logo OPAC"
            class="h-12 w-auto object-contain"
        >
    </div>
</div>


                          

                            <div>
                                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-slate-50">
                                    Sistem Kelola Pembayaran Denda
                                </h1>
                                <p class="mt-2 text-sm text-slate-300">
                                    Login menggunakan akun SSO untuk masuk.
                                </p>
                            </div>
                        </header>

                        {{-- Error message --}}
                        @php $loginError = session('error') ?? request('error'); @endphp
                        @if($loginError)
                            <div class="rounded-2xl border border-red-500/40 bg-red-950/60 px-4 py-3 text-sm text-red-100 flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p>{{ $loginError }}</p>
                            </div>
                        @endif

                        {{-- Auth section --}}
                        <section class="space-y-4">
                            @auth
                                {{-- Logged in state --}}
                                <div class="rounded-2xl border border-emerald-500/40 bg-emerald-950/50 px-4 py-4 sm:px-5 sm:py-5">
                                    <div class="flex items-center gap-3 mb-3">
                                        <div class="h-10 w-10 rounded-xl bg-emerald-500 flex items-center justify-center text-white">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-xs font-medium text-emerald-200/80 uppercase tracking-wide">
                                                Anda sudah login
                                            </p>
                                            <p class="text-sm font-semibold text-slate-50">
                                                {{ auth()->user()->name }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row gap-3 mt-2">
                                        <a href="{{ route('admin.dashboard.index') }}"
                                           class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/30 hover:from-sky-600 hover:to-indigo-600 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2 focus:ring-offset-slate-950 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                            </svg>
                                            <span>Buka Dashboard</span>
                                        </a>

                                        <a href="{{ route('logout') }}"
                                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-400/60 bg-transparent px-4 py-2.5 text-sm font-medium text-emerald-100 hover:bg-emerald-500/10 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-slate-950 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                            </svg>
                                            <span>Logout</span>
                                        </a>
                                    </div>
                                </div>
                            @else
                                {{-- Guest state --}}
                                <div class="space-y-4">
                                    <button type="button"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-500 via-sky-500 to-cyan-500 px-5 py-3.5 text-sm sm:text-base font-semibold text-white shadow-xl shadow-sky-500/30 hover:from-indigo-600 hover:via-sky-600 hover:to-cyan-600 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2 focus:ring-offset-slate-950 transition group"
                                            onclick="window.location='{{ route('auth.redirect') }}'">
                                        <svg class="h-5 w-5 group-hover:translate-x-0.5 transition-transform" fill="none"
                                             stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                        </svg>
                                        <span>Login dengan SSO</span>
                                        <svg class="h-4 w-4 group-hover:translate-x-1 transition-transform" fill="none"
                                             stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>

                                    <p class="text-xs text-slate-400">
                                        login untuk dapat mengakses dashboard pembayaran denda,
                                        melihat riwayat transaksi, dan memantau status integrasi dengan EdLink.
                                    </p>
                                </div>
                            @endauth
                        </section>

                        {{-- Footer --}}
                       
                            <div class="inline-flex items-center gap-2 rounded-full bg-slate-900/70 border border-slate-700/80 px-3 py-1 text-[11px] font-medium text-slate-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>Terhubung dengan sistem perpustakaan</span>
                            </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</body>
</html>
