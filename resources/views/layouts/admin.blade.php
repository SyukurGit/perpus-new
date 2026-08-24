<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logouin2.png') }}">
    
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Admin | OPAC </title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        
        /* Custom scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.3);
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.5);
        }
    </style>
</head>
<body class="h-full font-sans antialiased bg-gray-50">
    @php
        $isSuperAdmin = Auth::user()?->isSuperAdmin() ?? false;
        $superAdminMenuClass = 'text-gray-700 hover:bg-gray-100 hover:text-gray-900';
        $disabledMenuClass = 'text-gray-400 cursor-not-allowed opacity-60';
    @endphp

    <div x-data="{ sidebarOpen: true }" class="flex h-screen overflow-hidden">
        <aside
            class="w-64 bg-white border-r border-gray-200 flex-shrink-0 flex flex-col fixed md:relative h-full z-30 transform transition-all duration-300 ease-in-out"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0 md:-ml-64'"
            x-cloak
>
            <div class="h-16 flex items-center px-6 border-b border-gray-200">
                <a href="{{ route('home') }}" class="flex items-center space-x-2.5">
                    <img src="{{ asset('images/logoopac.png') }}" alt="Logo OPAC" class="h-11 w-auto">
                </a>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto custom-scrollbar">
                
                {{-- LOGIKA DASHBOARD --}}
                <a href="{{ route('admin.dashboard.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-150 
                          {{ request()->is('admin/dashboard') ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    <span>Dashboard</span>
                </a>

                {{-- 
                  LOGIKA DAFTAR DENDA 
                  (Aktif jika URL adalah 'admin/daftar-denda*' ATAU 'admin/checkout*')
                --}}
                <a href="{{ route('admin.daftar_denda.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ (request()->is('admin/daftar-denda*') || request()->is('admin/checkout*')) ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 6v12m0-12a2 2 0 012-2h6v16h-6a2 2 0 00-2-2m0-12H6a2 2 0 00-2 2v12h8"/>
                    </svg>
                    <span>Daftar Denda</span>
                </a>

                {{-- LOGIKA STATUS --}}
                <a href="{{ route('admin.status.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/status*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Edlink Status </span>
                </a>

 <a href="{{ route('admin.surat.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/surat*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
             <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
        d="M6 9V4a1 1 0 011-1h10a1 1 0 011 1v5" />
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
        d="M6 18h12v-5H6v5z" />
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
        d="M6 14H5a2 2 0 01-2-2v-1a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2h-1" />
</svg>




                    <span>Surat Bebas Pustaka</span>
                </a>






                {{-- LOGIKA LAPORAN --}}
                <a href="{{ route('admin.laporan.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/laporan*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 17v-2h6v2H9zm-3 4h12a2 2 0 002-2V7l-5-5H6a2 2 0 00-2 2v15a2 2 0 002 2z"/>
                    </svg>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('admin.loan-return-logs.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200
                          {{ request()->is('admin/riwayat-update-loan*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Riwayat Update Loan</span>
                </a>


               



                {{-- LOGIKA DAFTAR ADMIN --}}
                <a href="{{ route('admin.pengguna.index') }}"
                   @if(!$isSuperAdmin) onclick="return false;" aria-disabled="true" title="Hanya superadmin yang dapat membuka menu ini" @endif
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/daftar-admin*') ? 'bg-gray-900 text-white' : ($isSuperAdmin ? $superAdminMenuClass : $disabledMenuClass) }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 
                                 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 
                                 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    <span>Daftar Admin</span>
                    @if(!$isSuperAdmin)
                        <span class="ml-auto rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">LOCK</span>
                    @endif
                </a>


                  <a href="{{ route('admin.settings.index') }}"
                   @if(!$isSuperAdmin) onclick="return false;" aria-disabled="true" title="Hanya superadmin yang dapat membuka menu ini" @endif
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/settings*') ? 'bg-gray-900 text-white' : ($isSuperAdmin ? $superAdminMenuClass : $disabledMenuClass) }}">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.573-1.065z"/>
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
</svg>






                    <span>Settings</span>
                    @if(!$isSuperAdmin)
                        <span class="ml-auto rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">LOCK</span>
                    @endif
                </a>


                 <a href="{{ route('admin.panduan.index') }}"
                   class="group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 
                          {{ request()->is('admin/panduan*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
             <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
        d="M4 5a2 2 0 0 1 2-2h9l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5z" />
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
        d="M12 11v5m0-8h.01" />
</svg>



                    <span>Panduan</span>
                </a>


              






            </nav>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="bg-white border-b border-gray-200 z-20">
                <div class="px-4 lg:px-6">
                    <div class="flex items-center justify-between h-16">
                        <button 
                            @click="sidebarOpen = !sidebarOpen" 
                            class="p-2 rounded-lg text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors duration-200">
                            <span class="sr-only">Toggle sidebar</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>

                        <div class="flex items-center space-x-3">
                            <div class="hidden sm:flex items-center space-x-2.5">
                                <div class="w-8 h-8 rounded-full bg-gray-800 flex items-center justify-center">
                                    <span class="text-white font-medium text-xs">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                                </div>
                                <div class="text-left">
                                    <p class="text-sm font-medium text-gray-900">{{ Auth::user()->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $isSuperAdmin ? 'Superadmin' : 'Admin' }}</p>
                                </div>
                            </div>






                            <a href="{{ route('logout') }}" 
                               title="Logout" 
                               class="group flex items-center space-x-2 px-3 py-2 rounded-lg text-gray-700 hover:text-red-600 hover:bg-red-50 border border-gray-200 hover:border-red-200 transition-colors duration-200">
                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span class="hidden sm:inline text-sm font-medium">Logout</span>
                            </a>



                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50">
                <div class="container mx-auto px-6 py-8">
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-semibold text-gray-900">@yield('header')</h1>
                    </div>

                    @yield('content')
                    
                </div>
            </main>
        </div>
    </div>
    {{-- 
      --- INI ADALAH SCRIPT YANG BENAR ---
      Pastikan baris ini ada di sini.
    --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    {{-- Script khusus dari halaman (jika ada) --}}
    @stack('scripts')

</body>


</html>
