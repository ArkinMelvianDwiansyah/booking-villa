<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ $siteFaviconUrl ?? asset('favicon.png') }}">
    <title>@yield('title', 'Dashboard Admin') &mdash; {{ $siteBrandName ?? 'Villa Dieng' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $shellConfig = [
        'routes' => [
            'dashboard' => route('admin.dashboard'),
            'bookingCreate' => route('admin.bookings.create'),
            'calendar' => route('admin.calendar.index'),
            'villas' => route('admin.villas.index'),
            'guests' => route('admin.guests.index'),
            'settings' => auth()->user()->isOwner() ? route('admin.settings.edit') : route('admin.tutorial'),
            'tutorial' => route('admin.tutorial'),
        ],
    ];
@endphp
<body class="min-h-screen bg-[#F9F6F0] text-[#16231D] antialiased" x-data="adminShell({{ \Illuminate\Support\Js::from($shellConfig) }})" @keydown.escape.window="closeTour()">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Topbar --}}
        <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-[#E3DCCE] px-4 h-14 flex items-center justify-between gap-2">
            <button type="button" @click="sidebarOpen = true" class="w-10 h-10 rounded-full border border-[#E3DCCE] flex items-center justify-center text-[#16231D]" aria-label="Buka Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="font-serif font-semibold text-base text-[#16231D] truncate">{{ $siteBrandName ?? 'Villa Dieng' }}</span>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="startTour(0)" class="px-2.5 py-1 rounded-full bg-[#FAF2E3] border border-[#DFC79A] text-[11px] font-semibold text-[#8A5D28]">Tur</button>
                <a href="{{ route('home') }}" target="_blank" class="text-xs font-semibold text-[#A8763E]">Web &nearr;</a>
            </div>
        </header>

        {{-- Overlay Mobile Sidebar --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-[#0E1A15]/50 backdrop-blur-xs lg:hidden"></div>

        {{-- Deep Forest Sidebar --}}
        <aside
            :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarHidden ? 'lg:hidden' : 'lg:flex']"
            class="fixed lg:sticky top-0 left-0 z-50 w-64 h-screen bg-[#172A22] text-[#E6E0D3] flex flex-col transition-transform duration-200 shrink-0 border-r border-white/10"
        >
            <div class="p-4 border-b border-white/10 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <x-brand-logo variant="light" size="sm" />
                        <div class="font-bold text-base text-white truncate">{{ $siteBrandName ?? 'Villa Dieng' }}</div>
                    </div>
                    <div class="text-[11px] text-[#B8C4BC] mt-1.5 truncate">{{ auth()->user()->name }} &middot; {{ auth()->user()->role->label() }}</div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-[#D7D2C7] hover:text-white text-xl leading-none px-1 cursor-pointer">&times;</button>
                <button type="button" @click="toggleDesktopSidebar()" title="Sembunyikan Sidebar" class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white/5 hover:bg-white/15 text-[#D7D2C7] hover:text-white transition cursor-pointer shrink-0" aria-label="Sembunyikan Sidebar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7M5 5v14"/></svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm flex flex-col">
                <div class="space-y-1">
                    <a href="{{ route('admin.dashboard') }}" :class="isTourTarget('dashboard') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Ringkasan</span>
                        @if (($adminActionBadge ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-red-500 text-white tabular-nums">{{ $adminActionBadge }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.bookings.index') }}" :class="isTourTarget('bookings') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.bookings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Booking</span>
                    </a>
                    <a href="{{ route('admin.calendar.index') }}" :class="isTourTarget('calendar') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.calendar.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Kalender Villa</span>
                    </a>
                    <a href="{{ route('admin.villas.index') }}" :class="isTourTarget('villas') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.villas.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Villa, Harga &amp; Ulasan</span>
                    </a>
                    <a href="{{ route('admin.amenities.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.amenities.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Master Fasilitas</span>
                    </a>
                    <a href="{{ route('admin.guests.index') }}" :class="isTourTarget('guests') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.guests.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Tamu &amp; KTP</span>
                    </a>

                    @if (auth()->user()->isOwner())
                        <div class="pt-4 mt-3 border-t border-white/10 text-[10px] uppercase tracking-[0.16em] text-[#D6B48A] font-semibold px-3.5">Khusus Owner</div>
                        <a href="{{ route('admin.settings.edit') }}" :class="isTourTarget('settings') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                            <span>Pengaturan Situs</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                            <span>Pengguna Admin</span>
                        </a>
                        <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.activity-logs.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                            <span>Log Aktivitas</span>
                        </a>
                    @endif
                </div>

                {{-- Menu Tutorial di Bagian Paling Bawah Navigasi --}}
                <div class="mt-auto pt-3 border-t border-white/10">
                    <a href="{{ route('admin.tutorial') }}" :class="isTourTarget('tutorial') ? 'ring-2 ring-[#E9C48C]' : ''" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.tutorial') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 opacity-85" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Panduan &amp; Tur</span>
                        </span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-white/15 text-[#F6E4C5]">Tur</span>
                    </a>
                </div>
            </nav>

            <div class="p-3 border-t border-white/10 space-y-2">
                <button type="button" @click="startTour(0)" class="w-full flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-[#A8763E]/25 hover:bg-[#A8763E] text-[#F5DEC0] hover:text-white border border-[#C6975B]/30 hover:border-[#C6975B] text-xs font-semibold transition-all duration-150 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Mulai Tur Cepat</span>
                </button>
                <a href="{{ route('home') }}" target="_blank" class="block text-center px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-medium text-[#F9F6F0] transition">
                    Buka Halaman Publik &nearr;
                </a>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-600 text-rose-100 hover:text-white border border-rose-400/25 hover:border-rose-500 text-xs font-semibold transition-all duration-150 cursor-pointer shadow-xs hover:shadow-md">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Content --}}
        <main class="flex-1 min-w-0 p-4 md:p-6 lg:p-8">
            {{-- Desktop Utility Bar: Toggle Sidebar + Tur Cepat --}}
            <div class="hidden lg:flex items-center justify-between gap-3 mb-5 pb-3 border-b border-[#E5DEC9]">
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="toggleDesktopSidebar()"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white hover:bg-[#FAF6EE] border border-[#D8CEBC] text-xs font-semibold text-[#16231D] transition cursor-pointer shadow-2xs"
                    >
                        <svg class="w-4 h-4 text-[#A8763E]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/></svg>
                        <span x-text="sidebarHidden ? 'Tampilkan Sidebar' : 'Sembunyikan Sidebar'"></span>
                    </button>
                    <span class="text-xs text-[#6B705C]">{{ $siteBrandName ?? 'Villa Dieng' }} &middot; Panel {{ auth()->user()->role->label() }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="startTour(0)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#FAF2E3] hover:bg-[#F3E2C4] border border-[#DFC79A] text-xs font-semibold text-[#7A5311] transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Tur Cepat</span>
                    </button>
                    <a href="{{ route('admin.tutorial') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white hover:bg-[#FAF6EE] border border-[#D8CEBC] text-xs font-semibold text-[#4A5043] transition">
                        Panduan Lengkap
                    </a>
                </div>
            </div>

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

    {{-- Interactive Admin Quick Tour Modal --}}
    <div x-show="tourOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-[#0E1A15]/60 backdrop-blur-xs">
        <div class="w-full max-w-lg rounded-3xl bg-white border border-[#E3DCCE] shadow-2xl overflow-hidden" @click.stop>
            <div class="bg-[#172A22] text-[#F9F6F0] px-6 py-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#E9C48C]">
                        Tur Cepat Panel Admin &bull; Langkah <span x-text="tourStep + 1"></span> dari <span x-text="tourSteps.length"></span>
                    </p>
                    <h3 class="font-serif text-lg font-bold mt-0.5" x-text="currentTourStep?.title"></h3>
                </div>
                <button type="button" @click="closeTour()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white text-lg cursor-pointer">&times;</button>
            </div>

            <div class="p-6 space-y-4">
                {{-- Step indicator dots --}}
                <div class="flex items-center gap-1.5">
                    <template x-for="(step, idx) in tourSteps" :key="step.key">
                        <button
                            type="button"
                            @click="tourStep = idx"
                            :class="idx === tourStep ? 'flex-1 bg-[#172A22]' : (idx < tourStep ? 'w-6 bg-[#A8763E]' : 'w-4 bg-[#E3DCCE]')"
                            class="h-1.5 rounded-full transition-all duration-200 cursor-pointer"
                            :title="step.title"
                        ></button>
                    </template>
                </div>

                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FAF2E3] border border-[#EAD49B] text-[11px] font-semibold text-[#7A5311]" x-text="currentTourStep?.badge"></div>

                <p class="text-sm text-[#16231D] leading-relaxed" x-text="currentTourStep?.summary"></p>

                <ul class="space-y-2 rounded-2xl bg-[#F9F6F0] border border-[#ECE4D4] p-4 text-xs text-[#4A5043]">
                    <template x-for="(tip, i) in (currentTourStep?.tips || [])" :key="i">
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-[#172A22] text-white text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5" x-text="i + 1"></span>
                            <span x-text="tip"></span>
                        </li>
                    </template>
                </ul>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                    <a :href="currentTourStep?.url" class="text-xs font-semibold text-[#A8763E] hover:text-[#7A5311] hover:underline">
                        Buka Halaman Terkait &rarr;
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="prevTour()" :disabled="tourStep === 0" class="px-4 py-2 rounded-full border border-[#D8CEBC] text-xs font-semibold text-[#4A5043] hover:bg-[#FAF6EE] disabled:opacity-40 cursor-pointer">
                            &larr; Sebelumnya
                        </button>
                        <button type="button" @click="nextTour()" class="px-5 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-xs font-semibold text-white cursor-pointer transition">
                            <span x-text="tourStep === tourSteps.length - 1 ? 'Selesai Tur' : 'Lanjut &rarr;'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="$store.toast.visible" x-cloak x-transition class="fixed bottom-4 right-4 z-50 px-5 py-2.5 rounded-full bg-[#172A22] text-white text-sm shadow-lg" x-text="$store.toast.message"></div>
    @stack('scripts')
</body>
</html>
