<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ $siteFaviconUrl ?? asset('favicon.png') }}">
    <title>@yield('title', 'Dashboard Admin') &mdash; {{ $siteBrandName ?? 'Villa Dieng' }}</title>
    <script>
        try {
            if (localStorage.getItem('vd_admin_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('admin-sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $isOwner = auth()->user()->isOwner();
    $shellConfig = [
        'isOwner' => $isOwner,
        'routes' => [
            'dashboard' => route('admin.dashboard'),
            'bookingCreate' => route('admin.bookings.create'),
            'calendar' => route('admin.calendar.index'),
            'villas' => route('admin.villas.index'),
            'guests' => route('admin.guests.index'),
            'settings' => $isOwner ? route('admin.settings.edit') : route('admin.tutorial'),
            'tutorial' => route('admin.tutorial'),
        ],
    ];
    $userInitials = collect(explode(' ', trim((string) auth()->user()->name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
        ->implode('') ?: 'AD';
@endphp
<body class="min-h-screen bg-[#F9F6F0] text-[#16231D] antialiased" x-data="adminShell({{ \Illuminate\Support\Js::from($shellConfig) }})" @keydown.escape.window="closeTour()">
    {{-- Silky Top Navigation Progress Bar --}}
    <div
        x-show="navLoading"
        x-cloak
        :style="`width: ${navProgress}%; opacity: ${navLoading ? 1 : 0};`"
        class="admin-nav-progress"
    ></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Topbar --}}
        <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-[#E3DCCE] px-4 h-14 flex items-center justify-between gap-2">
            <button type="button" @click="sidebarOpen = true" class="w-10 h-10 rounded-full border border-[#E3DCCE] bg-[#FAF8F4] flex items-center justify-center text-[#16231D] active:scale-95 transition" aria-label="Buka Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="font-serif font-semibold text-base text-[#16231D] truncate">{{ $siteBrandName ?? 'Villa Dieng' }}</span>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="startTour(0)" class="px-2.5 py-1 rounded-full bg-[#FAF2E3] border border-[#DFC79A] text-[11px] font-semibold text-[#8A5D28]">Tur</button>
                <a href="{{ route('home') }}" target="_blank" class="text-xs font-semibold text-[#A8763E]">Web &nearr;</a>
            </div>
        </header>

        {{-- Overlay Mobile Sidebar --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity.duration.200ms
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#0E1A15]/55 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Deep Forest Collapsible Icon-Rail Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="admin-sidebar fixed lg:sticky top-0 left-0 z-50 h-screen bg-[#152720] text-[#E6E0D3] flex flex-col shrink-0 border-r border-white/10 shadow-xl lg:shadow-none overflow-x-hidden"
        >
            {{-- Header Brand --}}
            <div class="admin-sidebar-header h-16 px-4 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="admin-sidebar-brand-link flex items-center gap-2.5 min-w-0 group" title="{{ $siteBrandName ?? 'Villa Dieng' }}">
                    <x-brand-logo variant="light" size="sm" />
                    <div class="admin-sidebar-brand-text min-w-0">
                        <div class="font-bold text-sm text-white truncate leading-tight group-hover:text-[#F6E4C5] transition">{{ $siteBrandName ?? 'Villa Dieng' }}</div>
                        <div class="text-[10px] text-[#A8B9AF] truncate mt-0.5">{{ auth()->user()->role->label() }} Panel</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-[#D7D2C7] hover:text-white text-xl leading-none px-1 cursor-pointer">&times;</button>
                <button
                    type="button"
                    @click="toggleDesktopSidebar()"
                    title="Perkecil Sidebar ke Mode Ikon"
                    aria-label="Perkecil Sidebar"
                    class="admin-sidebar-collapse-btn hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white/5 hover:bg-white/15 text-[#C8D4CD] hover:text-white transition cursor-pointer shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M19 19l-7-7 7-7"/></svg>
                </button>
            </div>

            {{-- Navigasi Utama dengan Ikon --}}
            <nav class="flex-1 overflow-y-auto overflow-x-hidden p-2.5 space-y-1 text-[13px] flex flex-col no-scrollbar">
                <div class="space-y-1">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        data-tour="nav-dashboard"
                        title="Ringkasan"
                        :class="isTourTarget('dashboard') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group relative flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-10h8V3h-8v8z"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Ringkasan</span>
                        @if (($adminActionBadge ?? 0) > 0)
                            <span class="admin-sidebar-label px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white tabular-nums">{{ $adminActionBadge }}</span>
                        @endif
                    </a>

                    <a
                        href="{{ route('admin.bookings.index') }}"
                        data-tour="nav-bookings"
                        title="Booking"
                        :class="isTourTarget('bookings') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.bookings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Booking</span>
                    </a>

                    <a
                        href="{{ route('admin.calendar.index') }}"
                        data-tour="nav-calendar"
                        title="Kalender Villa"
                        :class="isTourTarget('calendar') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.calendar.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Kalender Villa</span>
                    </a>

                    <a
                        href="{{ route('admin.villas.index') }}"
                        data-tour="nav-villas"
                        title="Villa, Harga & Ulasan"
                        :class="isTourTarget('villas') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.villas.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Villa, Harga &amp; Ulasan</span>
                    </a>

                    <a
                        href="{{ route('admin.amenities.index') }}"
                        title="Master Fasilitas"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.amenities.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Master Fasilitas</span>
                    </a>

                    <a
                        href="{{ route('admin.guests.index') }}"
                        data-tour="nav-guests"
                        title="Tamu & KTP"
                        :class="isTourTarget('guests') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.guests.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Tamu &amp; KTP</span>
                    </a>

                    @if ($isOwner)
                        <div class="admin-sidebar-section-title pt-4 mt-3 border-t border-white/10 text-[10px] uppercase tracking-[0.16em] text-[#D6B48A] font-semibold px-3 transition-all duration-200">
                            Khusus Owner
                        </div>

                        <a
                            href="{{ route('admin.settings.edit') }}"
                            data-tour="nav-settings"
                            title="Pengaturan Situs"
                            :class="isTourTarget('settings') ? 'ring-2 ring-[#E9C48C]' : ''"
                            class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.settings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span class="admin-sidebar-label flex-1 truncate">Pengaturan Situs</span>
                        </a>

                        <a
                            href="{{ route('admin.users.index') }}"
                            title="Pengguna Admin"
                            class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.users.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span class="admin-sidebar-label flex-1 truncate">Pengguna Admin</span>
                        </a>

                        <a
                            href="{{ route('admin.activity-logs.index') }}"
                            title="Log Aktivitas"
                            class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.activity-logs.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="admin-sidebar-label flex-1 truncate">Log Aktivitas</span>
                        </a>
                    @endif
                </div>

                {{-- Menu Panduan & Tur di Paling Bawah Navigasi --}}
                <div class="mt-auto pt-3 border-t border-white/10">
                    <a
                        href="{{ route('admin.tutorial') }}"
                        data-tour="nav-tutorial"
                        title="Panduan & Tur"
                        :class="isTourTarget('tutorial') ? 'ring-2 ring-[#E9C48C]' : ''"
                        class="admin-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.tutorial') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#CDD7D1] hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span class="admin-sidebar-label flex-1 truncate">Panduan &amp; Tur</span>
                        <span class="admin-sidebar-label px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-white/15 text-[#F6E4C5]">Tur</span>
                    </a>
                </div>
            </nav>

            {{-- Footer Aksi Sidebar --}}
            <div class="p-2.5 border-t border-white/10 space-y-1.5 shrink-0">
                <button
                    type="button"
                    @click="startTour(0)"
                    title="Mulai Tur Interaktif"
                    class="admin-nav-link w-full flex items-center gap-2.5 px-3 py-2 rounded-xl bg-[#A8763E]/20 hover:bg-[#A8763E] text-[#F5DEC0] hover:text-white border border-[#C6975B]/30 hover:border-[#C6975B] text-xs font-semibold transition-all duration-200 cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="admin-sidebar-label truncate">Mulai Tur Cepat</span>
                </button>

                <a
                    href="{{ route('home') }}"
                    target="_blank"
                    title="Buka Halaman Publik"
                    class="admin-nav-link flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white/8 hover:bg-white/16 text-xs font-medium text-[#F9F6F0] transition-all duration-200"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span class="admin-sidebar-label truncate">Halaman Publik</span>
                </a>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar"
                        class="admin-nav-link w-full flex items-center gap-2.5 px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-600 text-rose-100 hover:text-white border border-rose-400/25 hover:border-rose-500 text-xs font-semibold transition-all duration-200 cursor-pointer shadow-xs hover:shadow-md"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span class="admin-sidebar-label truncate">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Sticky Executive Desktop Header --}}
            <header class="hidden lg:flex sticky top-0 z-30 h-16 px-6 lg:px-8 items-center justify-between gap-4 bg-[#F9F6F0]/90 backdrop-blur-md border-b border-[#E5DEC9]">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        data-tour="sidebar-toggle"
                        @click="toggleDesktopSidebar()"
                        :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Perkecil Sidebar'"
                        aria-label="Toggle Sidebar"
                        class="w-9 h-9 rounded-xl bg-white hover:bg-[#FAF4E8] border border-[#DFD6C4] flex items-center justify-center text-[#16231D] transition-all duration-200 cursor-pointer shadow-2xs shrink-0"
                    >
                        <svg
                            class="w-4 h-4 text-[#172A22] transition-transform duration-300"
                            :class="sidebarCollapsed ? 'rotate-180' : ''"
                            fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/>
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs text-[#6B705C]">
                            <span class="font-semibold text-[#16231D] truncate">@yield('title', 'Dashboard Admin')</span>
                            <span>&middot;</span>
                            <span class="truncate">{{ $siteBrandName ?? 'Villa Dieng' }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        @click="startTour(0)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#FAF2E3] hover:bg-[#F2DFBE] border border-[#DFC79A] text-xs font-semibold text-[#7A5311] transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Tur Interaktif</span>
                    </button>

                    <a
                        href="{{ route('admin.bookings.create') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition shadow-xs"
                    >
                        <span>+ Booking Manual</span>
                    </a>

                    <div class="flex items-center gap-2.5 pl-3 ml-0.5 border-l border-[#DFD6C4] h-9">
                        <div class="w-8 h-8 rounded-full bg-[#172A22] text-[#F6E4C5] text-[11px] font-bold flex items-center justify-center shrink-0">
                            {{ $userInitials }}
                        </div>
                        <div class="hidden xl:flex flex-col justify-center leading-tight min-w-0">
                            <div class="text-xs font-semibold text-[#16231D] max-w-[140px] truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-[#6B705C]">{{ auth()->user()->role->label() }}</div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 min-w-0 p-4 md:p-6 lg:p-8 admin-content-enter">
                @if (session('success'))
                    <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-900 font-medium shadow-xs">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-2xl bg-red-50 border border-red-200 text-sm text-red-800 space-y-1 shadow-xs">
                        @foreach ($errors->all() as $error)
                            <div>&bull; {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Cross-Page Real Spotlight Guided Tour Overlay --}}
    <div x-show="tourOpen" x-cloak class="fixed inset-0 z-[75] pointer-events-none">
        {{-- Backdrop lembut bila spotlight belum menempel ke elemen spesifik --}}
        <div
            x-show="!spotRect.visible"
            class="fixed inset-0 bg-[#0A1611]/65 pointer-events-auto"
            @click="closeTour()"
        ></div>

        {{-- Kotak Spotlight Asli Menyorot Elemen Menu / Konten Secara Jernih --}}
        <div
            x-show="spotRect.visible"
            :style="`top:${spotRect.top}px; left:${spotRect.left}px; width:${spotRect.width}px; height:${spotRect.height}px;`"
            class="admin-tour-spotlight"
        ></div>

        {{-- Kartu Penjelasan Mengambang di Dekat Area yang Disorot --}}
        <div
            :style="popoverStyle"
            class="admin-tour-popover pointer-events-auto rounded-3xl bg-white border border-[#DFD6C4] shadow-2xl overflow-y-auto max-h-[calc(100vh-24px)]"
            @click.stop
        >
            <div class="bg-[#152720] text-[#F9F6F0] px-5 py-3.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-[#E9C48C]">
                        Tur Interaktif &bull; Langkah <span x-text="tourStep + 1"></span> dari <span x-text="tourSteps.length"></span>
                    </p>
                    <h3 class="font-serif text-base font-bold truncate mt-0.5" x-text="currentTourStep?.title"></h3>
                </div>
                <button type="button" @click="closeTour()" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white text-base cursor-pointer shrink-0" aria-label="Tutup Tur">&times;</button>
            </div>

            <div class="p-5 space-y-3.5">
                {{-- Step indicator pills --}}
                <div class="flex items-center gap-1.5">
                    <template x-for="(step, idx) in tourSteps" :key="step.key">
                        <button
                            type="button"
                            @click="goToTourStep(idx)"
                            :class="idx === tourStep ? 'flex-1 bg-[#172A22]' : (idx < tourStep ? 'w-5 bg-[#A8763E]' : 'w-3.5 bg-[#E3DCCE]')"
                            class="h-1.5 rounded-full transition-all duration-200 cursor-pointer"
                            :title="step.title"
                        ></button>
                    </template>
                </div>

                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#FAF2E3] border border-[#EAD49B] text-[11px] font-semibold text-[#7A5311]" x-text="currentTourStep?.badge"></div>

                <p class="text-xs sm:text-[13px] text-[#16231D] leading-relaxed" x-text="currentTourStep?.summary"></p>

                <ul class="space-y-1.5 rounded-2xl bg-[#F9F6F0] border border-[#ECE4D4] p-3 text-[11px] text-[#4A5043]">
                    <template x-for="(tip, i) in (currentTourStep?.tips || [])" :key="i">
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-[#172A22] text-white text-[9px] font-bold flex items-center justify-center shrink-0 mt-0.5" x-text="i + 1"></span>
                            <span x-text="tip"></span>
                        </li>
                    </template>
                </ul>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <button type="button" @click="closeTour()" class="text-[11px] font-semibold text-[#6B705C] hover:text-[#16231D] cursor-pointer">
                        Lewati
                    </button>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="prevTour()"
                            :disabled="tourStep === 0"
                            class="px-3.5 py-1.5 rounded-full border border-[#D8CEBC] text-xs font-semibold text-[#4A5043] hover:bg-[#FAF6EE] disabled:opacity-35 cursor-pointer"
                        >
                            &larr; Kembali
                        </button>
                        <button
                            type="button"
                            @click="nextTour()"
                            class="px-4 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-xs font-semibold text-white cursor-pointer transition shadow-xs"
                            x-text="nextButtonLabel"
                        ></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="$store.toast.visible" x-cloak x-transition class="fixed bottom-4 right-4 z-50 px-5 py-2.5 rounded-full bg-[#172A22] text-white text-sm shadow-lg" x-text="$store.toast.message"></div>
    @stack('scripts')
</body>
</html>
