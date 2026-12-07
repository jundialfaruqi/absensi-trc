<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<!--

  Name              : ABSENSI TRC
  Version           : 1.0
  Date              : April 14, 2026
  Url               : -
  Type              : Web APP
  Project Analyst   : Deni Hidayat
  Developer         : M. Jundi Al faruqi

  ============================================================================
  NOTE :
  Website ini dibuat oleh tim DISKOMINFOTIKSAN Pekanbaru.
  ============================================================================

-->

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ isset($title) ? $title . ' - ' . config('app.name') : config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
    @include('layouts.admin.app-scripts')

    <script>
        // Hack untuk mencegah Livewire 3 error karena mendeteksi global constructor/instance Echo
        if (typeof window.Echo === 'undefined' || !window._echoShimApplied) {
            let actualEcho = null;
            Object.defineProperty(window, 'Echo', {
                get() {
                    return actualEcho;
                },
                set(val) {
                    // Jika yang diset adalah fungsi (constructor dari CDN), simpan di variable lain
                    if (typeof val === 'function') {
                        window._EchoHandler = val;
                    }

                    actualEcho = val;

                    // Pastikan socketId selalu ada jika actualEcho adalah object/function
                    if (actualEcho && typeof actualEcho.socketId !== 'function') {
                        actualEcho.socketId = function() {
                            return null;
                        };
                    }
                },
                configurable: true
            });
            window._echoShimApplied = true;
        }

        // Pastikan jika Echo sudah ada (misal dari script lain), ia punya socketId
        if (window.Echo && typeof window.Echo.socketId !== 'function') {
            window.Echo.socketId = function() {
                return null;
            };
        }
    </script>

    @stack('styles')
</head>

<body class="bg-base-200 font-inter text-base-content">

    <div class="drawer lg:drawer-open">
        <input id="my-drawer" type="checkbox" class="drawer-toggle" />

        <!-- Drawer Content (Main Page) -->
        <div class="drawer-content flex flex-col h-screen overflow-hidden">
            <!-- Top Header -->
            <header wire:persist="admin-header"
                class="h-16 bg-base-100 flex items-center justify-between px-6 border-b border-base-200 shrink-0">
                <style>
                    @keyframes bell-ring {

                        0%,
                        100% {
                            transform: rotate(0deg);
                        }

                        5%,
                        15%,
                        25% {
                            transform: rotate(15deg);
                        }

                        10%,
                        20%,
                        30% {
                            transform: rotate(-15deg);
                        }

                        35% {
                            transform: rotate(0deg);
                        }
                    }

                    .animate-bell-ring {
                        animation: bell-ring 2s ease-in-out infinite;
                        transform-origin: top center;
                    }
                </style>
                <div class="flex items-center gap-4">
                    <!-- Hamburger Menu (Mobile Toggle) -->
                    <label for="my-drawer" class="btn btn-square btn-ghost lg:hidden drawer-button">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            class="inline-block w-6 h-6 stroke-current">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16">
                            </path>
                        </svg>
                    </label>
                    <!-- Search -->
                    <livewire:admin.global-search />
                </div>

                <div class="flex items-center gap-3">

                    <!-- Theme Toggle -->
                    <button id="theme-toggle" class="btn btn-circle btn-primary hover:bg-base hover:text-white">
                        <!-- Sun Icon -->
                        <svg id="sun-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                        <!-- Moon Icon -->
                        <svg id="moon-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" class="w-5 h-5 hidden">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                    </button>

                    <!-- Section Notifications -->
                    @php
                        $user = auth()->user();
                        $isSuperAdmin = $user->hasRole('super-admin');
                        $opdId = $user->opd()?->id;

                        // 1. Notifikasi Verifikasi Wajah Biometrik (PENDING)
                        $faceVerifications = \App\Models\Personnel::query()
                            ->with('opd')
                            ->where('face_verification_status', 'PENDING')
                            ->when(!$isSuperAdmin, function ($q) use ($opdId) {
                                $q->where('opd_id', $opdId);
                            })
                            ->orderBy('updated_at', 'desc')
                            ->take(10)
                            ->get()
                            ->map(function ($p) {
                                return [
                                    'url' => route('personnel.edit', $p->id),
                                    'color' => 'error',
                                    'icon' => 'face',
                                    'category' => 'VERIFIKASI WAJAH',
                                    'type' => 'PENDING',
                                    'title' => $p->name,
                                    'message' => 'Meminta verifikasi rekaman wajah 3D (' . ($p->opd?->name ?? 'TRC') . ')',
                                    'created_at' => $p->updated_at,
                                ];
                            });

                        // 2. Notifikasi Pengajuan Cuti (PENDING)
                        $leaveNotifications = \App\Models\LeaveRequest::query()
                            ->with(['personnel', 'cuti'])
                            ->where('status', 'PENDING')
                            ->when(!$isSuperAdmin, function ($q) use ($opdId) {
                                $q->whereHas('personnel', function ($pq) use ($opdId) {
                                    $pq->where('opd_id', $opdId);
                                });
                            })
                            ->orderBy('created_at', 'desc')
                            ->take(10)
                            ->get()
                            ->map(function ($req) {
                                return [
                                    'url' => route('permohonan-cuti'),
                                    'color' => 'warning',
                                    'icon' => 'calendar',
                                    'category' => 'PENGAJUAN CUTI',
                                    'type' => 'PENDING',
                                    'title' => $req->personnel->name,
                                    'message' =>
                                        'Mengajukan ' .
                                        $req->cuti->name .
                                        ' (' .
                                        \Carbon\Carbon::parse($req->tanggal_mulai)->format('d/m/Y') .
                                        ')',
                                    'created_at' => $req->created_at,
                                ];
                            });

                        $dashboardNotifications = $faceVerifications->concat($leaveNotifications)
                            ->sortByDesc('created_at')
                            ->take(15);
                    @endphp
                    <div class="dropdown dropdown-end" x-data="adminNotificationManager({
                        initialItems: @js($dashboardNotifications->values()),
                        isSuperAdmin: @js($isSuperAdmin),
                        userOpdId: @js($opdId)
                    })">
                        <button tabindex="0" class="btn btn-secondary btn-circle">
                            <div class="indicator">
                                <template x-if="count > 0">
                                    <div class="indicator-item inline-grid *:[grid-area:1/1] scale-75">
                                        <div class="status status-error animate-ping"></div>
                                        <div class="status status-error"></div>
                                    </div>
                                </template>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor"
                                    class="w-5 h-5" :class="count > 0 ? 'animate-bell-ring' : ''">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                </svg>
                            </div>
                        </button>
                        <div tabindex="0"
                            class="dropdown-content z-1 card card-compact w-80 shadow bg-base-100 border border-base-200 mt-2">
                            <div class="card-body p-3">
                                <div class="flex items-center justify-between mb-1.5">
                                    <h3 class="font-bold text-sm">Notifikasi</h3>
                                    <span class="badge badge-sm badge-neutral" x-text="count"></span>
                                </div>
                                <div class="max-h-80 overflow-y-auto space-y-1 -mx-1 px-1">
                                    <template x-for="notif in items" :key="notif.url + notif.title">
                                        <a :href="notif.url"
                                            class="flex items-start gap-2 p-2 rounded-lg hover:bg-base-200 transition-colors border border-transparent hover:border-base-300 group">
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0"
                                                :class="notif.color === 'error' ? 'bg-error/10 group-hover:bg-error/20' : 'bg-warning/10 group-hover:bg-warning/20'">
                                                <template x-if="notif.icon === 'face'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                                        class="w-4 h-4 text-error">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M15.182 15.182a4.5 4.5 0 0 1-6.364 0M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75 9.168 9 9.375 9s.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Z" />
                                                    </svg>
                                                </template>
                                                <template x-if="notif.icon === 'calendar'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                                        class="w-4 h-4 text-warning">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                                    </svg>
                                                </template>
                                                <template x-if="notif.icon !== 'face' && notif.icon !== 'calendar'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                                        class="w-4 h-4 text-info">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                                    </svg>
                                                </template>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-1 mb-0.5">
                                                    <span class="text-[9px] font-bold uppercase tracking-wider text-base-content/40" x-text="notif.category"></span>
                                                    <span class="text-[9px] font-bold px-1 rounded-full"
                                                        :class="notif.color === 'error' ? 'bg-error/10 text-error' : 'bg-warning/10 text-warning'"
                                                        x-text="notif.type"></span>
                                                </div>
                                                <p class="text-xs font-bold truncate text-base-content" x-text="notif.title"></p>
                                                <p class="text-[11px] text-base-content/60 line-clamp-2 mt-0.5 leading-tight" x-text="notif.message"></p>
                                            </div>
                                        </a>
                                    </template>

                                    <template x-if="items.length === 0">
                                        <div class="py-10 text-center">
                                            <div class="w-12 h-12 rounded-full bg-base-200 flex items-center justify-center mx-auto mb-3">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                                    class="w-6 h-6 opacity-20">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                                </svg>
                                            </div>
                                            <p class="text-sm font-medium text-base-content/40">Tidak ada data yang memerlukan perhatian</p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- Divider -->
                    <div class="hidden md:block h-8 border-l border-dotted border-base-content/20"></div>

                    <!-- Date and Time -->
                    <div class="hidden md:flex flex-col items-start leading-tight">
                        <span class="text-xs font-bold text-base-content/80">
                            {{ \Carbon\Carbon::now()->timezone('Asia/Jakarta')->locale('id')->isoFormat('dddd') }}
                        </span>
                        <span class="text-[10px] text-base-content/50">
                            {{ \Carbon\Carbon::now()->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMMM YYYY') }}
                        </span>
                    </div>
                </div>
            </header>


            <!-- Scrollable Main Content -->
            <main class="flex-1 overflow-y-auto p-6 bg-base-200">
                {{ $slot }}
            </main>

            <footer class="footer footer-center p-4 bg-base-100 text-base-content border-t border-base-200 mt-auto">
                <aside>
                    <p>Copyright © {{ date('Y') }} - <span class="font-bold">DISKOMINFOTIKSAN</span></p>
                </aside>
            </footer>
        </div>

        <!-- Sidebar (Drawer Side) -->
        <div class="drawer-side z-130">
            <label for="my-drawer" aria-label="close sidebar" class="drawer-overlay"></label>
            <aside wire:persist="admin-sidebar"
                class="menu p-0 w-64 h-full bg-base-100 border-r border-base-300 flex flex-col overflow-hidden">
                <!-- Logo -->
                <div class="h-16 flex items-center px-2 border-b border-base-200 shrink-0">
                    <div class="flex items-center gap-0 text-secondary font-bold text-2xl group">
                        <img src="{{ asset('assets/logo/trc-logo.webp') }}" alt="Logo"
                            class="h-13 w-13 sm:h-13 sm:w-13 object-contain">
                        <div class="flex flex-col">
                            <span
                                class="font-black tracking-tight uppercase text-base-content group-hover:text-base-content transition-colors leading-none">Absensi
                                TRC</span>
                            <span
                                class="text-[8px] tracking-widest uppercase text-base-content/50 group-hover:text-base-content/70 transition-colors leading-none">Dinas
                                Komunikasi, Informatika & Statistik</span>
                        </div>
                    </div>
                </div>

                <!-- Scrollable Navigation -->
                <div class="flex-1 overflow-y-auto no-scrollbar py-4">
                    <ul class="menu w-full px-4 gap-1">

                        @canany(['lihat-dashboard', 'lihat-dashboard-opd'])
                            <li class="menu-title text-xs font-semibold opacity-50 uppercase mb-1">Overview</li>

                            <li>
                                <a wire:navigate href="{{ route('dashboard') }}"
                                    class="{{ request()->routeIs('dashboard*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                                        </svg>
                                        <span>Dashboard</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Halaman utama
                                    </span>
                                </a>
                            </li>
                        @endcanany

                        @can('manajemen-jadwal')
                            <li>
                                <a wire:navigate href="{{ route('jadwal') }}"
                                    class="{{ request()->routeIs('jadwal*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-18 0h18" />
                                        </svg>
                                        <span>Jadwal</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Penjadwalan Personnel
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-absensi')
                            <li>
                                <a wire:navigate href="{{ route('absensi') }}"
                                    class="{{ request()->routeIs('absensi') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="icon icon-tabler icons-tabler-outline icon-tabler-calendar-check size-5">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                            <path d="M11.5 21h-5.5a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v6" />
                                            <path d="M16 3v4" />
                                            <path d="M8 3v4" />
                                            <path d="M4 11h16" />
                                            <path d="M15 19l2 2l4 -4" />
                                        </svg>
                                        <span>Rekap Absensi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Monitoring Kehadiran
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('lihat-dokumentasi-konsumsi')
                            <li>
                                <a wire:navigate href="{{ route('dokumentasi-konsumsi') }}"
                                    class="{{ request()->routeIs('dokumentasi-konsumsi*', 'amprah*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Dokumentasi Konsumsi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Rekap Makan Minum
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('upload-dokumentasi')
                            <li>
                                <a wire:navigate href="{{ route('upload-dokumentasi') }}"
                                    class="{{ request()->routeIs('upload-dokumentasi*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" />
                                        </svg>
                                        <span>Upload Dokumentasi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Form Input Dokumentasi
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-shift')
                            <li>
                                <a wire:navigate href="{{ route('shift') }}"
                                    class="{{ request()->routeIs('shift*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        <span>Shift</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Data Jam Kerja
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-permohonan-cuti')
                            <li>
                                @php
                                    $pendingCutiCount = \App\Models\LeaveRequest::where('status', 'PENDING')
                                        ->when(!auth()->user()->hasRole('super-admin'), function ($q) {
                                            $q->whereHas('personnel', function ($pq) {
                                                $pq->where('opd_id', auth()->user()->opd()?->id);
                                            });
                                        })
                                        ->count();
                                @endphp
                                <a wire:navigate href="{{ route('permohonan-cuti') }}"
                                    class="{{ request()->routeIs('permohonan-cuti*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5 relative">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                                        </svg>
                                        <span>Permohonan Cuti</span>
                                        @if ($pendingCutiCount > 0)
                                            <span
                                                class="absolute top-2 right-4 badge badge-xs badge-error animate-pulse">{{ $pendingCutiCount }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Persetujuan Izin & Cuti
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-personel')
                            <li>
                                <a wire:navigate href="{{ route('personnel') }}"
                                    class="{{ request()->routeIs('personnel*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                        </svg>
                                        <span>Personnel</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">Data Personnel</span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-maps')
                            <li>
                                <a wire:navigate href="{{ route('maps') }}"
                                    class="{{ request()->routeIs('maps*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="icon icon-tabler icons-tabler-outline icon-tabler-map-pin-2 size-5">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                            <path d="M12 18.5l-3 -1.5l-6 3v-13l6 -3l6 3l6 -3v7" />
                                            <path d="M9 4v13" />
                                            <path d="M15 7v5" />
                                            <path
                                                d="M21.121 20.121a3 3 0 1 0 -4.242 0c.418 .419 1.125 1.045 2.121 1.879c1.051 -.89 1.759 -1.516 2.121 -1.879" />
                                            <path d="M19 18v.01" />
                                        </svg>
                                        <span>Maps</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">Pantau posisi
                                        personel</span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-berita')
                            <li>
                                <a wire:navigate href="{{ route('berita') }}"
                                    class="{{ request()->routeIs('berita*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                                        </svg>
                                        <span>Berita</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Manajemen Berita
                                    </span>
                                </a>
                            </li>
                        @endcan
                        @canany(['manajemen-opd', 'manajemen-konsumsi', 'manajemen-penugasan', 'manajemen-kantor'])
                            <li class="menu-title text-xs font-semibold opacity-50 uppercase mt-4 mb-1">Data</li>
                        @endcanany

                        @can('manajemen-opd')
                            <li>
                                <a wire:navigate href="{{ route('opd') }}"
                                    class="{{ request()->routeIs('opd*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="icon icon-tabler icons-tabler-outline icon-tabler-building-estate size-5">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                            <path d="M3 21h18" />
                                            <path d="M19 21v-4" />
                                            <path d="M19 17a2 2 0 0 0 2 -2v-2a2 2 0 1 0 -4 0v2a2 2 0 0 0 2 2" />
                                            <path d="M14 21v-14a3 3 0 0 0 -3 -3h-4a3 3 0 0 0 -3 3v14" />
                                            <path d="M9 17v4" />
                                            <path d="M8 13h2" />
                                            <path d="M8 9h2" />
                                        </svg>
                                        <span>OPD</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Data Master OPD
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-konsumsi')
                            <li>
                                <a wire:navigate href="{{ route('konsumsi') }}"
                                    class="{{ request()->routeIs('konsumsi*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            class="icon icon-tabler icons-tabler-outline icon-tabler-tools-kitchen-3">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                            <path d="M7 4v17m-3 -17v3a3 3 0 1 0 6 0v-3" />
                                            <path d="M14 8a3 4 0 1 0 6 0a3 4 0 1 0 -6 0" />
                                            <path d="M17 12v9" />
                                        </svg>
                                        <span>Konsumsi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Manajemen Konsumsi
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-penugasan')
                            <li>
                                <a wire:navigate href="{{ route('penugasan') }}"
                                    class="{{ request()->routeIs('penugasan*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                                        </svg>
                                        <span>Penugasan</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Data Penugasan Karyawan
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-kantor')
                            <li>
                                <a wire:navigate href="{{ route('kantor') }}"
                                    class="{{ request()->routeIs('kantor*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                        </svg>
                                        <span>Kantor</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Lokasi & Radius Absensi
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-master-cuti')
                            <li>
                                <a wire:navigate href="{{ route('cuti') }}"
                                    class="{{ request()->routeIs('cuti*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                                        </svg>
                                        <span>Master Cuti</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Manajemen Jenis Cuti
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @canany(['manajemen-perangkat', 'manajemen-user', 'manajemen-role-permission'])
                            <li class="menu-title text-xs font-semibold opacity-50 uppercase mt-4 mb-1">Settings</li>
                        @endcan

                        @canany(['manajemen-user', 'manajemen-role-permission'])
                            <li>
                                <details open>
                                    <summary class="group font-medium mb-1 hover:bg-base-100">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                        </svg>
                                        Administrator
                                    </summary>
                                    <ul>
                                        @can('manajemen-user')
                                            <li>
                                                <a wire:navigate href="{{ route('user') }}"
                                                    class="{{ request()->routeIs('user*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                                    Manajemen Admin
                                                    <span class="text-[8px] text-base-content opacity-50">
                                                        Lihat, Ubah dan Aktivasi Admin
                                                    </span>
                                                </a>
                                            </li>
                                        @endcan
                                        @can('manajemen-role-permission')
                                            <li>
                                                <a wire:navigate href="{{ route('role-permission') }}"
                                                    class="{{ request()->routeIs('role-permission*') || request()->routeIs('role-permission*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                                    Roles & Permissions
                                                    <span class="text-[8px] text-base-content opacity-50">
                                                        Manajemen Role & Permission
                                                    </span>
                                                </a>
                                            </li>
                                        @endcan
                                    </ul>
                                </details>
                            </li>
                        @endcanany

                        @can('lihat-log-absensi')
                            <li>
                                <a wire:navigate href="{{ route('absensi.log') }}"
                                    class="{{ request()->routeIs('absensi.log') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                        </svg>
                                        <span>Log Edit Absensi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Riwayat Edit Admin
                                    </span>
                                </a>
                            </li>
                            <li>
                                <a wire:navigate href="{{ route('absensi.log.pin') }}"
                                    class="{{ request()->routeIs('absensi.log.pin') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                        </svg>
                                        <span>Log PIN Absensi</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Monitoring Percobaan PIN
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-absensi-anomaly')
                            @php
                                $anomalyCount = \App\Models\Absensi::where('is_location_anomaly', true)
                                    ->when(!auth()->user()->hasRole('super-admin'), function ($q) {
                                        $q->whereHas('personnel', function ($pq) {
                                            $pq->where('opd_id', auth()->user()->opd()?->id);
                                        });
                                    })
                                    ->count();
                            @endphp
                            <li>
                                <a wire:navigate href="{{ route('absensi.anomaly') }}"
                                    class="{{ request()->routeIs('absensi.anomaly') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5 relative">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                        </svg>
                                        <span>Anomali Lokasi</span>
                                        @if ($anomalyCount > 0)
                                            <span class="badge badge-xs badge-error">{{ $anomalyCount }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Deteksi Fake GPS
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-kotak-sampah-absensi')
                            @php
                                $trashCount = \App\Models\Absensi::onlyTrashed()->count();
                            @endphp
                            <li>
                                <a wire:navigate href="{{ route('absensi.trash') }}"
                                    class="{{ request()->routeIs('absensi.trash') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5 relative">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                        <span>Kotak Sampah</span>
                                        @if ($trashCount > 0)
                                            <span class="badge badge-xs badge-warning">{{ $trashCount }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Absensi yang Dihapus
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('absensi-input')
                            <li>
                                <a @if (\Illuminate\Support\Facades\Route::has('absensi.input')) wire:navigate href="{{ route('absensi.input') }}" @else href="#" @endif
                                    class="{{ request()->routeIs('absensi.input*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        <span>Input Absen</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Input Data Absensi
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-perangkat')
                            <li>
                                <a wire:navigate href="{{ route('perangkat') }}"
                                    class="{{ request()->routeIs('perangkat*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                        </svg>
                                        <span>Perangkat</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Lisensi & Perangkat Mobile
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('manajemen-pengaturan')
                            <li>
                                <a wire:navigate href="{{ route('pengaturan') }}"
                                    class="{{ request()->routeIs('pengaturan*') ? 'active bg-base-300 text-base-content font-medium' : '' }} flex flex-col items-start gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" class="size-5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.797.93.391.156.859.058 1.238-.21l.733-.52a1.147 1.147 0 0 1 1.45.13l.773.772a1.147 1.147 0 0 1 .13 1.45l-.52.733c-.269.379-.367.848-.21 1.239.167.412.507.726.931.796l.894.15c.542.09.94.56.94 1.11v1.092c0 .55-.398 1.02-.94 1.11l-.894.15c-.424.07-.764.383-.929.797-.158.391-.06.859.211 1.238l.52.733a1.147 1.147 0 0 1-.13 1.45l-.772.773a1.147 1.147 0 0 1-1.45.13l-.733-.52c-.379-.269-.848-.367-1.239-.211-.412.167-.726.507-.796.931l-.15.894c-.09.542-.56.94-1.11.94h-1.093a1.147 1.147 0 0 1-1.11-.94l-.15-.894c-.07-.424-.383-.764-.797-.93-.391-.156-.859-.058-1.238.21l-.733.52a1.147 1.147 0 0 1-1.45-.13l-.773-.772a1.147 1.147 0 0 1-.13-1.45l.52-.733c.269-.379.367-.848.21-1.239-.167-.412-.507-.726-.931-.796l-.894-.15a1.147 1.147 0 0 1-.94-1.11v-1.093c0-.55.398-1.02.94-1.11l.894-.15c.424-.07.764-.383.93-.797.156-.391.058-.859-.21-1.238l-.52-.733a1.147 1.147 0 0 1 .13-1.45l.772-.773a1.147 1.147 0 0 1 1.45-.13l.733.52c.379.269.848.367 1.239.211.412-.167.726-.507.796-.931l.15-.894Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span>Pengaturan Sistem</span>
                                    </div>
                                    <span class="text-[8px] text-base-content opacity-50 ml-7">
                                        Konfigurasi Sistem
                                    </span>
                                </a>
                            </li>
                        @endcan

                        @can('halaman-absensi')
                            <li class="mt-4">
                                <a href="{{ route('absensi-web') }}" class="text-primary font-medium">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M21 7.5l-2.25-1.313M21 7.5v2.25m0-2.25l-2.25 1.313M3 7.5l2.25-1.313M3 7.5l2.25 1.313M3 7.5v2.25m9 3l2.25-1.313M12 12.75l-2.25-1.313M12 12.75V15m0 6.75l2.25-1.313M12 21.75V19.5m0 2.25l-2.25-1.313m0-16.875L12 2.25l2.25 1.313M21 14.25v2.25l-2.25 1.313m-13.5 0L3 16.5v-2.25" />
                                    </svg>
                                    Isi Absen
                                </a>
                            </li>
                        @endcan

                    </ul>
                </div>

                <!-- User Profile (Bottom Sidebar) -->
                <livewire:admin.sidebar-user />
            </aside>

        </div>

    </div>
    @livewireScripts

    <div id="global-toast" class="toast toast-top toast-end" wire:ignore></div>

    <livewire:logout />
</body>

</html>
