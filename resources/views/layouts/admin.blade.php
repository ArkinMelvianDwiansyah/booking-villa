<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>@yield('title', 'Dashboard Admin') — {{ $siteBrandName ?? 'Villa Dieng' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F9F6F0] text-[#16231D] antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Topbar --}}
        <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-[#E3DCCE] px-4 h-14 flex items-center justify-between">
            <button type="button" @click="sidebarOpen = true" class="w-10 h-10 rounded-full border border-[#E3DCCE] flex items-center justify-center text-[#16231D]" aria-label="Buka Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="font-serif font-semibold text-base text-[#16231D]">{{ $siteBrandName ?? 'Villa Dieng' }}</span>
            <a href="{{ route('home') }}" target="_blank" class="text-xs font-semibold text-[#A8763E]">Lihat Web &nearr;</a>
        </header>

        {{-- Overlay Mobile Sidebar --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-[#0E1A15]/50 backdrop-blur-xs lg:hidden"></div>

        {{-- Deep Forest Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:sticky top-0 left-0 z-50 w-64 h-screen bg-[#172A22] text-[#E6E0D3] flex flex-col transition-transform duration-200 shrink-0 border-r border-white/10"
        >
            <div class="p-5 border-b border-white/10 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <x-brand-logo variant="light" size="sm" />
                        <div class="font-bold text-base text-white truncate">{{ $siteBrandName ?? 'Villa Dieng' }}</div>
                    </div>
                    <div class="text-[11px] text-[#B8C4BC] mt-1.5 truncate">{{ auth()->user()->name }} &middot; {{ auth()->user()->role->label() }}</div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-[#D7D2C7] text-xl">&times;</button>
            </div>

            <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Ringkasan</span>
                    @if (($adminActionBadge ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-red-500 text-white tabular-nums">{{ $adminActionBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.bookings.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.bookings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Booking</span>
                </a>
                <a href="{{ route('admin.calendar.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.calendar.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Kalender Villa</span>
                </a>
                <a href="{{ route('admin.villas.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.villas.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Villa, Harga &amp; Ulasan</span>
                </a>
                <a href="{{ route('admin.amenities.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.amenities.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Master Fasilitas</span>
                </a>
                <a href="{{ route('admin.guests.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.guests.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                    <span>Tamu &amp; KTP</span>
                </a>

                @if (auth()->user()->isOwner())
                    <div class="pt-4 mt-3 border-t border-white/10 text-[10px] uppercase tracking-[0.16em] text-[#D6B48A] font-semibold px-3.5">Khusus Owner</div>
                    <a href="{{ route('admin.settings.edit') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Pengaturan Situs</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Pengguna Admin</span>
                    </a>
                    <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.activity-logs.*') ? 'bg-[#A8763E] text-white font-semibold shadow-sm' : 'text-[#D7D2C7] hover:bg-white/10 hover:text-white' }}">
                        <span>Log Aktivitas</span>
                    </a>
                @endif
            </nav>

            <div class="p-3 border-t border-white/10 space-y-2">
                <a href="{{ route('home') }}" target="_blank" class="block text-center px-3 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-xs font-medium text-[#F9F6F0] transition">
                    Buka Halaman Publik &nearr;
                </a>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded-xl bg-red-500/15 hover:bg-red-500/25 text-red-200 text-xs font-semibold transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Content --}}
        <main class="flex-1 min-w-0 p-4 md:p-6 lg:p-8">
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

    <div x-show="$store.toast.visible" x-cloak x-transition class="fixed bottom-4 right-4 z-50 px-5 py-2.5 rounded-full bg-[#172A22] text-white text-sm shadow-lg" x-text="$store.toast.message"></div>
    @stack('scripts')
</body>
</html>
