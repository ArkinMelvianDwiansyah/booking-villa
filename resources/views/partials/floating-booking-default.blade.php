{{-- Mobile Bottom Capsule Navigation Dock (Casa Ola style) --}}
<nav aria-label="Navigasi bawah" class="md:hidden fixed bottom-4 inset-x-4 z-40 max-w-[344px] mx-auto bg-[#141917]/95 backdrop-blur-md text-white rounded-full p-1.5 villa-float-shadow border border-white/10 flex items-center justify-between gap-1">
    <a
        href="{{ route('home') }}"
        aria-label="Jelajah"
        class="min-h-[44px] rounded-full transition flex items-center justify-center gap-2 {{ request()->routeIs('home') ? 'bg-white text-[#141917] font-semibold px-4 text-xs' : 'w-11 text-white/75 hover:text-white' }}"
    >
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm3.2-12.2-1.9 5.1-5.1 1.9 1.9-5.1 5.1-1.9Z"/></svg>
        @if (request()->routeIs('home'))
            <span>Jelajah</span>
        @endif
    </a>

    <a
        href="{{ route('villas.index') }}"
        aria-label="Katalog Villa"
        class="min-h-[44px] rounded-full transition flex items-center justify-center gap-2 {{ request()->routeIs('villas.*') ? 'bg-white text-[#141917] font-semibold px-4 text-xs' : 'w-11 text-white/75 hover:text-white' }}"
    >
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
        @if (request()->routeIs('villas.*'))
            <span>Katalog</span>
        @endif
    </a>

    <a
        href="{{ route('pages.about') }}"
        aria-label="Tentang Kami"
        class="min-h-[44px] rounded-full transition flex items-center justify-center gap-2 {{ request()->routeIs('pages.about') || request()->routeIs('pages.policy') ? 'bg-white text-[#141917] font-semibold px-4 text-xs' : 'w-11 text-white/75 hover:text-white' }}"
    >
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z"/></svg>
        @if (request()->routeIs('pages.about') || request()->routeIs('pages.policy'))
            <span>Info</span>
        @endif
    </a>

    <a
        href="{{ route('pages.contact') }}"
        aria-label="Kontak Pengelola"
        class="min-h-[44px] rounded-full transition flex items-center justify-center gap-2 {{ request()->routeIs('pages.contact') ? 'bg-white text-[#141917] font-semibold px-4 text-xs' : 'w-11 text-white/75 hover:text-white' }}"
    >
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
        @if (request()->routeIs('pages.contact'))
            <span>Kontak</span>
        @endif
    </a>
</nav>
