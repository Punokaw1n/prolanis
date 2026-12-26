<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">

    <title>SERABI - Sistem Informasi Pasien Rujuk Balik</title>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print, [role="alert"], #sidebar, header, nav, aside {
                display: none !important;
            }
        }
        #btn-desktop-sidebar-toggle {
            display: none;
        }
        @media (min-width: 1024px) {
            #btn-desktop-sidebar-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            body.sidebar-collapsed #sidebar {
                display: none !important;
            }
            body.sidebar-collapsed #main-area {
                margin-left: 0 !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-50 font-sans antialiased" x-data="{ sidebarOpen: false }">
    <script>
        try {
            if (localStorage.getItem('pkm_sidebar_collapsed') === '1') {
                document.body.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>

    <div class="h-screen overflow-hidden">
        
        <!-- Mobile Overlay Backdrop -->
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden" style="display: none;"></div>

        <!-- ========== SIDEBAR ========== -->
        <aside id="sidebar" :class="sidebarOpen ? 'flex' : 'hidden'" class="lg:flex flex-col fixed inset-y-0 start-0 z-50 w-56 bg-white border-e border-gray-200 h-full">
            <!-- Logo -->
            <div class="flex items-center gap-x-2.5 px-4 h-16 border-b border-gray-200">
                <img src="{{ asset('icon.ico') }}" onerror="this.onerror=null; this.src='{{ asset('icon.png') }}'" alt="Logo SERABI" class="w-8 h-8 rounded-lg object-contain shrink-0 shadow-2xs">
                <div class="min-w-0 leading-tight">
                    <span class="block text-base font-bold text-gray-800 tracking-tight">SERABI</span>
                    <span class="block text-[9.5px] font-medium text-gray-500 leading-tight">Sistem Informasi Pasien Rujuk Balik</span>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-4 py-6 hs-accordion-group" data-hs-accordion-always-open>
                <ul class="space-y-1">
                    <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Menu Utama</p>

                    <li>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-x-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            Dashboard
                        </a>
                    </li>



                    <p class="px-3 mt-6 mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Data</p>

                    <li>
                        <a href="{{ route('admin.pasien.index') }}" class="flex items-center gap-x-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('admin.pasien.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Pasien
                        </a>
                    </li>
                    
                    @if(auth()->user()?->peran === 'admin' && !auth()->user()?->isDokter())
                    <li>
                        <a href="{{ route('admin.petugas.index') }}" class="flex items-center gap-x-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('admin.petugas.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                            Petugas
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()?->peran === 'admin' && !auth()->user()?->isDokter())
                    @php
                        $isProlanisActive = request()->routeIs('admin.evaluasi.*') || request()->routeIs('admin.import.poliklinik') || request()->routeIs('admin.import.apotek') || request()->routeIs('admin.jadwal.*');
                    @endphp
                    
                    <li x-data="{ open: {{ $isProlanisActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full text-start flex items-center gap-x-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors" :class="open ? 'text-blue-700 bg-blue-50' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                            Prolanis

                            <!-- Arrow Up (Open) -->
                            <svg x-show="open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;"><path d="m18 15-6-6-6 6"/></svg>
                            <!-- Arrow Down (Closed) -->
                            <svg x-show="!open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="w-full overflow-hidden" style="display: {{ $isProlanisActive ? 'block' : 'none' }};">
                            <ul class="pt-2 ps-8 space-y-1">
                                <li>
                                    <a href="{{ route('admin.jadwal.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.jadwal.index') || request()->routeIs('admin.jadwal.create') || request()->routeIs('admin.jadwal.edit') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                        Jadwal Layanan
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.jadwal.peserta') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.jadwal.peserta') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        Peserta Terjadwal
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.evaluasi.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.evaluasi.*') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                                        Evaluasi Kehadiran
                                    </a>
                                </li>

                                <li>
                                    <a href="{{ route('admin.import.poliklinik') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.import.poliklinik') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                        Import Poliklinik
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.import.apotek') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.import.apotek') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-4.24 4.24a3 3 0 0 0 0 4.24l.39.39"/></svg>
                                        Import Apotek
                                    </a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    @endif
                </ul>
                
                @php
                    $user = auth()->user();
                    $canAccessPrb = $user?->canAccessPrb();
                    $canAccessFarmasi = $user?->canAccessFarmasi();
                    $canAccessPengingat = $user?->canAccessPengingat();
                    $isPrbActive = request()->routeIs('admin.prb.*') || request()->routeIs('admin.import.prb*') || request()->routeIs('admin.import.obat-*');
                    $isConsentActive = request()->routeIs('admin.persetujuan.*') || request()->routeIs('admin.template.*');
                @endphp
                
                @if($canAccessPrb)
                <ul class="space-y-1 mt-2">
                    <li x-data="{ open: {{ $isPrbActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full text-start flex items-center gap-x-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors" :class="open ? 'text-blue-700 bg-blue-50' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            Program Rujuk Balik (PRB)

                            <!-- Arrow Up (Open) -->
                            <svg x-show="open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;"><path d="m18 15-6-6-6 6"/></svg>
                            <!-- Arrow Down (Closed) -->
                            <svg x-show="!open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="w-full overflow-hidden" style="display: {{ $isPrbActive ? 'block' : 'none' }};">
                            <ul class="pt-2 ps-8 space-y-1">
                                <li>
                                    <a href="{{ route('admin.prb.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.prb.index', 'admin.prb.show', 'admin.prb.create', 'admin.prb.riwayat.*') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        Data Pasien PRB
                                    </a>
                                </li>
                                @if(auth()->user()?->isAdmin() || auth()->user()?->isDokter() || auth()->user()?->isFarmasi())
                                <li>
                                    <a href="{{ route('admin.prb.laporan.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.prb.laporan.*', 'admin.prb.register*') ? 'text-blue-600 font-medium bg-blue-50/70' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                                        Laporan
                                    </a>
                                </li>
                                @endif
                                @if($canAccessFarmasi)
                                <li>
                                    <a href="{{ route('admin.prb.farmasi.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.prb.farmasi.*') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>
                                        Farmasi PRB
                                    </a>
                                </li>
                                @endif
                                @if($canAccessPengingat)
                                <li>
                                    <a href="{{ route('admin.prb.pengingat') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.prb.pengingat') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                        Dashboard Pengingat WA
                                    </a>
                                </li>
                                @endif
                                @if($user?->peran === 'admin' && ! $user?->isDokter())
                                <li>
                                    <a href="{{ route('admin.import.prb') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.import.prb') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                        Import Data PRB
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.import.obat-prb') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.import.obat-prb') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>
                                        Import Obat PRB
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.import.obat-umum') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.import.obat-umum') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-4.24 4.24a3 3 0 0 0 0 4.24l.39.39"/></svg>
                                        Import Obat Umum (SIMBOK)
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </li>
                </ul>
                @endif
                
                @if(auth()->user()?->peran === 'admin' && !auth()->user()?->isDokter())
                <ul class="space-y-1 mt-2">
                    <li>
                        <a href="{{ route('admin.srk.index') }}" class="flex items-center gap-x-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('admin.srk.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            Pasien SRK
                        </a>
                    </li>
                    <li x-data="{ open: {{ $isConsentActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full text-start flex items-center gap-x-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors" :class="open ? 'text-blue-700 bg-blue-50' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                            Informed Consent

                            <!-- Arrow Up (Open) -->
                            <svg x-show="open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;"><path d="m18 15-6-6-6 6"/></svg>
                            <!-- Arrow Down (Closed) -->
                            <svg x-show="!open" class="ms-auto size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="w-full overflow-hidden" style="display: {{ $isConsentActive ? 'block' : 'none' }};">
                            <ul class="pt-2 ps-8 space-y-1">
                                <li>
                                    <a href="{{ route('admin.persetujuan.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.persetujuan.*') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                        Penerbitan & Arsip
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.template.index') }}" class="flex items-center gap-x-3 py-2 px-2.5 text-sm rounded-lg {{ request()->routeIs('admin.template.*') ? 'text-blue-600 font-medium' : 'text-gray-700 hover:text-blue-600 hover:bg-gray-50' }}">
                                        <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m14 2-4 4-4-4"/><path d="M10 6v16"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 18h.01"/><path d="M10 18h.01"/></svg>
                                        Template Surat
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li>
                        <a href="{{ route('admin.log.index') }}" class="flex items-center gap-x-3 px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('admin.log.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <svg class="flex-shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            Log Aktivitas
                        </a>
                    </li>
                </ul>
                @endif
            </nav>

            <!-- User Info at Bottom (Mobile drawer only) -->
            <div class="lg:hidden border-t border-gray-200 px-4 py-4">
                <div class="flex items-center gap-x-3">
                    <div class="flex-shrink-0 flex items-center justify-center w-9 h-9 bg-blue-600 text-white font-bold rounded-full text-sm">
                        {{ strtoupper(substr(auth()->user()->nama ?? 'A', 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate" title="{{ auth()->user()->nama ?? 'Pengguna' }}">{{ auth()->user()->nama ?? 'Pengguna' }}</p>
                        <p class="text-xs text-gray-500 truncate" title="{{ auth()->user()->role_or_jabatan ?? 'Petugas' }}">{{ auth()->user()->role_or_jabatan ?? 'Petugas' }}</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-gray-100" title="Keluar">
                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>
        <!-- ========== END SIDEBAR ========== -->

        <!-- ========== MAIN AREA ========== -->
        <div id="main-area" class="h-full flex flex-col lg:ms-56">
            
            <!-- Top Bar (mobile brand + hamburger, desktop: sidebar toggle + user info & logout) -->
            <header class="sticky top-0 z-40 flex items-center h-16 bg-white border-b border-gray-200 px-4 sm:px-6 lg:px-8">
                <!-- Mobile toggle -->
                <button id="btn-mobile-sidebar-toggle" type="button" class="lg:hidden p-2 -ms-2 rounded-lg text-gray-700 hover:bg-gray-100" @click="sidebarOpen = true" aria-label="Buka menu navigasi">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
                </button>
                <!-- Desktop Preline-style hamburger toggle -->
                <button id="btn-desktop-sidebar-toggle" type="button" onclick="window.toggleDesktopSidebar && window.toggleDesktopSidebar()" class="p-2 -ms-2 rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-100 shadow-2xs transition-colors cursor-pointer" title="Tutup / Buka Sidebar" aria-label="Tutup atau buka sidebar">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
                </button>
                <div class="lg:hidden flex items-center gap-x-2 ms-2.5 min-w-0">
                    <img src="{{ asset('icon.ico') }}" onerror="this.onerror=null; this.src='{{ asset('icon.png') }}'" alt="Logo SERABI" class="w-7 h-7 rounded-md object-contain shrink-0 shadow-2xs">
                    <div class="min-w-0 leading-tight">
                        <span class="block text-sm font-bold text-gray-800 tracking-tight">SERABI</span>
                        <span class="hidden sm:block text-[9.5px] font-medium text-gray-500 truncate">Sistem Informasi Pasien Rujuk Balik</span>
                    </div>
                </div>

                <div class="flex-1"></div>

                <!-- Right side: date + user info + logout -->
                <div class="flex items-center gap-x-4 sm:gap-x-6">
                    <!-- Date badge (visible on desktop) -->
                    <div class="hidden lg:flex items-center gap-x-2 text-xs font-medium text-gray-500 bg-gray-50 py-1.5 px-3 rounded-lg border border-gray-100">
                        <svg class="size-3.5 text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </div>

                    <div class="hidden lg:block h-6 w-px bg-gray-200"></div>

                    <!-- User Profile Info -->
                    <div class="flex items-center gap-x-3.5">
                        <div class="flex-shrink-0 flex items-center justify-center size-10 bg-blue-600 text-white font-bold rounded-full text-sm ring-2 ring-blue-50 shadow-2xs">
                            {{ strtoupper(substr(auth()->user()->nama ?? 'A', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-sm font-semibold text-gray-800 leading-tight max-w-xs md:max-w-md lg:max-w-xl truncate" title="{{ auth()->user()->nama ?? 'Pengguna' }}">
                                {{ auth()->user()->nama ?? 'Pengguna' }}
                            </p>
                            <p class="text-xs text-gray-500 leading-tight mt-1">
                                {{ auth()->user()->role_or_jabatan ?? 'Petugas' }}
                            </p>
                        </div>
                    </div>

                    <!-- Logout Button -->
                    <form action="{{ route('logout') }}" method="POST" class="inline-block ms-1">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-x-1.5 py-1.5 px-3.5 rounded-lg text-xs font-semibold bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 border border-red-100 transition-colors shadow-2xs cursor-pointer" title="Keluar dari sistem">
                            <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" x2="9" y1="12" y2="12"/>
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
                @if(session('success'))
                <div class="no-print bg-teal-50 border-t-2 border-teal-500 rounded-lg p-4 mb-6" role="alert">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <span class="inline-flex justify-center items-center size-8 rounded-full border-4 border-teal-100 bg-teal-200 text-teal-800">
                                <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                        </div>
                        <div class="ms-3">
                            <h3 class="text-gray-800 font-semibold">Sukses!</h3>
                            <p class="text-sm text-gray-700">{{ session('success') }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if(session('info'))
                <div class="no-print bg-blue-50 border-t-2 border-blue-500 rounded-lg p-4 mb-6" role="alert">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <span class="inline-flex justify-center items-center size-8 rounded-full border-4 border-blue-100 bg-blue-200 text-blue-800">
                                <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            </span>
                        </div>
                        <div class="ms-3">
                            <h3 class="text-gray-800 font-semibold">Informasi</h3>
                            <p class="text-sm text-gray-700">{{ session('info') }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if(session('warning'))
                <div class="no-print bg-amber-50 border-t-2 border-amber-500 rounded-lg p-4 mb-6" role="alert">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <span class="inline-flex justify-center items-center size-8 rounded-full border-4 border-amber-100 bg-amber-200 text-amber-800">
                                <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            </span>
                        </div>
                        <div class="ms-3">
                            <h3 class="text-gray-800 font-semibold">Peringatan</h3>
                            <p class="text-sm text-gray-700">{{ session('warning') }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if(session('error'))
                <div class="no-print bg-red-50 border-t-2 border-red-500 rounded-lg p-4 mb-6" role="alert">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <span class="inline-flex justify-center items-center size-8 rounded-full border-4 border-red-100 bg-red-200 text-red-800">
                                <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            </span>
                        </div>
                        <div class="ms-3">
                            <h3 class="text-gray-800 font-semibold">Gagal!</h3>
                            <p class="text-sm text-gray-700">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
        <!-- ========== END MAIN AREA ========== -->

    </div>

    <script>
        window.toggleDesktopSidebar = function () {
            var isCollapsed = document.body.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('pkm_sidebar_collapsed', isCollapsed ? '1' : '0');
            } catch (e) {}
        };

        document.addEventListener('DOMContentLoaded', function () {
            if (window.Alpine) {
                return;
            }

            // Fallback mobile drawer jika CDN Alpine.js tidak bisa dimuat
            var mobileBtn = document.getElementById('btn-mobile-sidebar-toggle');
            var sidebarEl = document.getElementById('sidebar');
            var backdropEl = document.querySelector('[x-show="sidebarOpen"]');
            if (mobileBtn && sidebarEl) {
                mobileBtn.addEventListener('click', function () {
                    sidebarEl.classList.remove('hidden');
                    sidebarEl.classList.add('flex');
                    if (backdropEl) {
                        backdropEl.style.display = 'block';
                    }
                });
            }
            if (backdropEl && sidebarEl) {
                backdropEl.addEventListener('click', function () {
                    sidebarEl.classList.add('hidden');
                    sidebarEl.classList.remove('flex');
                    backdropEl.style.display = 'none';
                });
            }

            // Fallback jika CDN Alpine.js tidak bisa dimuat (misal jaringan offline/LAN)
            document.querySelectorAll('#sidebar li[x-data]').forEach(function (item) {
                var button = item.querySelector(':scope > button');
                var panel = item.querySelector(':scope > div[x-show]');
                if (!button || !panel) {
                    return;
                }

                var arrowUp = button.querySelector('svg[x-show="open"]');
                var arrowDown = button.querySelector('svg[x-show="!open"]');

                button.addEventListener('click', function () {
                    var isOpen = panel.style.display === 'block';
                    panel.style.display = isOpen ? 'none' : 'block';
                    button.classList.toggle('text-blue-700', !isOpen);
                    button.classList.toggle('bg-blue-50', !isOpen);
                    button.classList.toggle('text-gray-700', isOpen);
                    button.classList.toggle('hover:bg-gray-100', isOpen);

                    if (arrowUp) {
                        arrowUp.style.display = isOpen ? 'none' : 'block';
                    }
                    if (arrowDown) {
                        arrowDown.style.display = isOpen ? 'block' : 'none';
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
