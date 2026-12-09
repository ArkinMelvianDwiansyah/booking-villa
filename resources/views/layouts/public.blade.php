<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ $site['favicon_url'] ?? asset('favicon.png') }}">
    <title>@yield('title', ($site['name'] ?? 'Villa Dieng Pilihan') . ' — Sewa Villa di Dieng')</title>
    <meta name="description" content="@yield('meta_description', $site['tagline'] ?? 'Sewa villa satu unit utuh di Dieng dengan kalender harga harian transparan dan pemesanan via WhatsApp.')">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph untuk preview WA & Instagram --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', $site['name'] ?? 'Villa Dieng Pilihan')">
    <meta property="og:description" content="@yield('og_description', $site['tagline'] ?? 'Sewa villa nyaman di Dataran Tinggi Dieng.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')

    @if (!empty($site['meta_pixel_id']))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($site['meta_pixel_id']));
            fbq('track', 'PageView');
        </script>
    @endif

    @if (!empty($site['ga4_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($site['ga4_id']) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($site['ga4_id']));
        </script>
    @endif
</head>
@php
    $isHome = request()->routeIs('home');
    $isCatalog = request()->routeIs('villas.index');
    $hasDarkHeroDesktop = $isHome || $isCatalog;
    $hasDarkHeroMobile = $isCatalog;
@endphp
<body
    class="min-h-screen flex flex-col bg-white text-[#141917] antialiased selection:bg-[#EAF2EE] selection:text-[#1E4638]"
    x-data="{ menuOpen: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 32"
    @scroll.window="scrolled = window.scrollY > 32"
>
    {{-- Header: Menyatukan warna secara transparan di atas dark hero (Beranda desktop & Katalog), lalu beralih putih bersih saat scroll --}}
    <header
        class="{{ request()->routeIs('villas.show') ? 'hidden md:block' : 'block' }} {{ $hasDarkHeroDesktop ? 'fixed top-0 inset-x-0' : 'sticky top-0' }} z-40 transition-colors duration-200"
        :class="scrolled || menuOpen
            ? 'bg-white/95 backdrop-blur-md border-b border-[#E7E5DE] text-[#141917] shadow-xs'
            : '{{ $hasDarkHeroMobile ? 'bg-gradient-to-b from-[#0A1612]/75 to-transparent text-white border-b border-transparent' : ($hasDarkHeroDesktop ? 'bg-white/95 border-b border-[#E7E5DE] text-[#141917] md:bg-transparent md:bg-gradient-to-b md:from-[#0A1612]/70 md:to-transparent md:border-transparent md:text-white' : 'bg-white/95 backdrop-blur-md border-b border-[#E7E5DE] text-[#141917]') }}'"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 md:h-[74px] flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-h-[44px] shrink-0">
                <span :class="(scrolled || menuOpen || {{ $hasDarkHeroDesktop ? 'false' : 'true' }}) ? 'inline-flex' : '{{ $hasDarkHeroMobile ? 'hidden' : 'inline-flex md:hidden' }}'">
                    <x-brand-logo variant="solid" size="md" />
                </span>
                @if ($hasDarkHeroDesktop)
                    <span :class="(!scrolled && !menuOpen) ? '{{ $hasDarkHeroMobile ? 'inline-flex' : 'hidden md:inline-flex' }}' : 'hidden'">
                        <x-brand-logo variant="light" size="md" />
                    </span>
                @endif
                <span class="flex flex-col leading-tight">
                    <span class="font-bold text-[15px] sm:text-base tracking-tight">
                        {{ $site['name'] ?? 'Villa Dieng Pilihan' }}
                    </span>
                    <span
                        class="text-[11px] font-medium transition-colors"
                        :class="(scrolled || menuOpen) ? 'text-[#68706C]' : '{{ $hasDarkHeroMobile ? 'text-white/75' : ($hasDarkHeroDesktop ? 'text-[#68706C] md:text-white/75' : 'text-[#68706C]') }}'"
                    >
                        Dieng, Jawa Tengah
                    </span>
                </span>
            </a>

            <nav class="hidden md:flex items-center md:gap-4 lg:gap-7 text-[13px] lg:text-sm font-medium">
                @php
                    $navItems = [
                        ['route' => 'home', 'match' => 'home', 'label' => 'Beranda'],
                        ['route' => 'villas.index', 'match' => 'villas.*', 'label' => 'Katalog'],
                        ['route' => 'pages.about', 'match' => 'pages.about', 'label' => 'Tentang'],
                        ['route' => 'pages.policy', 'match' => 'pages.policy', 'label' => 'Kebijakan'],
                        ['route' => 'pages.contact', 'match' => 'pages.contact', 'label' => 'Kontak'],
                    ];
                @endphp
                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        class="py-1.5 transition whitespace-nowrap {{ $active ? 'font-bold' : '' }}"
                        :class="(scrolled || menuOpen)
                            ? '{{ $active ? 'text-[#141917] border-b-2 border-[#1E4638]' : 'text-[#68706C] hover:text-[#141917]' }}'
                            : '{{ $hasDarkHeroDesktop ? ($active ? 'text-white border-b-2 border-[#E6B667]' : 'text-white/80 hover:text-white') : ($active ? 'text-[#141917] border-b-2 border-[#1E4638]' : 'text-[#68706C] hover:text-[#141917]') }}'"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ $site['wa_url'] ?? '#' }}"
                    target="_blank"
                    rel="noopener"
                    onclick="window.villaTrack?.waGeneral('Header')"
                    aria-label="Hubungi WhatsApp"
                    class="md:hidden inline-flex items-center justify-center w-11 h-11 rounded-full border transition"
                    :class="(scrolled || menuOpen || !{{ $hasDarkHeroMobile ? 'true' : 'false' }}) ? 'border-[#E7E5DE] bg-white text-[#1E4638] hover:bg-[#F4F3EF]' : 'border-white/25 bg-white/10 text-white backdrop-blur-xs'"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
                </a>
                <button
                    type="button"
                    @click="menuOpen = !menuOpen"
                    aria-label="Buka menu navigasi"
                    :aria-expanded="menuOpen.toString()"
                    class="md:hidden inline-flex items-center justify-center w-11 h-11 rounded-full border transition"
                    :class="(scrolled || menuOpen || !{{ $hasDarkHeroMobile ? 'true' : 'false' }}) ? 'border-[#E7E5DE] bg-white text-[#141917] hover:bg-[#F4F3EF]' : 'border-white/25 bg-white/10 text-white backdrop-blur-xs'"
                >
                    <svg x-show="!menuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="menuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
                <a
                    href="{{ route('villas.index') }}"
                    class="hidden md:inline-flex items-center justify-center md:px-4 lg:px-5 py-2.5 min-h-[42px] rounded-full text-xs lg:text-sm font-semibold transition active:scale-[0.98] whitespace-nowrap shrink-0"
                    :class="(scrolled || menuOpen || !{{ $hasDarkHeroDesktop ? 'true' : 'false' }}) ? 'bg-[#1E4638] hover:bg-[#153328] text-white' : 'bg-white hover:bg-[#F4F3EF] text-[#141917] shadow-sm'"
                >
                    Cek Ketersediaan
                </a>
            </div>
        </div>

        {{-- Mobile Menu Sheet --}}
        <div x-show="menuOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="md:hidden border-t border-[#E7E5DE] bg-white text-[#141917] px-4 py-3 space-y-1 shadow-lg">
            <a href="{{ route('home') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#F4F3EF]">Beranda</a>
            <a href="{{ route('villas.index') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#F4F3EF]">Katalog Villa</a>
            <a href="{{ route('pages.about') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#F4F3EF]">Tentang Kami</a>
            <a href="{{ route('pages.policy') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#F4F3EF]">Syarat &amp; Privasi</a>
            <a href="{{ route('pages.contact') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium hover:bg-[#F4F3EF]">Kontak</a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Editorial Architectural Footer (Kontako Gambar 6 inspired) --}}
    @php
        $footerStrip = [
            ['src' => 'images/resort/hero-dieng.webp', 'alt' => 'Villa Dieng saat matahari terbit', 'h' => 'h-24 sm:h-36 md:h-44'],
            ['src' => 'images/resort/exp-sunrise.webp', 'alt' => 'Golden sunrise Bukit Sikunir', 'h' => 'h-20 sm:h-28 md:h-32'],
            ['src' => 'images/resort/about-sanctuary.webp', 'alt' => 'Ruang keluarga hangat dengan perapian', 'h' => 'h-28 sm:h-40 md:h-48'],
            ['src' => 'images/resort/exp-telaga.webp', 'alt' => 'Telaga Warna Dieng', 'h' => 'h-20 sm:h-28 md:h-32'],
            ['src' => 'images/resort/exp-bbq.webp', 'alt' => 'Teras BBQ dan api unggun malam', 'h' => 'h-28 sm:h-40 md:h-48'],
            ['src' => 'images/resort/cta-dieng.webp', 'alt' => 'Pemandangan senja pegunungan Dieng', 'h' => 'h-20 sm:h-28 md:h-36'],
        ];
    @endphp
    <footer class="bg-[#141917] text-[#E5E7E6] mt-20 pb-28 md:pb-12 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-12 md:pt-16">
            {{-- Top Staggered 6-Photo Gallery Strip --}}
            <div class="grid grid-cols-3 md:grid-cols-6 gap-2.5 sm:gap-4 items-end mb-10 md:mb-14">
                @foreach ($footerStrip as $photo)
                    <div class="rounded-xl sm:rounded-2xl overflow-hidden bg-white/5 {{ $photo['h'] }}">
                        @if (file_exists(public_path($photo['src'])))
                            <img src="{{ asset($photo['src']) }}" alt="{{ $photo['alt'] }}" loading="lazy" class="w-full h-full object-cover opacity-90 hover:opacity-100 hover:scale-105 transition duration-500">
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Monumental Display Callout ("MARI BERBINCANG" + Overlapping Circular Arrow CTA) --}}
            <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-6 py-4 md:py-6">
                <a
                    href="{{ $site['wa_url'] ?? '#' }}"
                    target="_blank"
                    rel="noopener"
                    onclick="window.villaTrack?.waGeneral('FooterMonumental')"
                    class="group relative inline-flex items-center flex-wrap gap-3 sm:gap-5 focus:outline-none"
                >
                    <span class="text-[40px] sm:text-6xl md:text-7xl lg:text-[98px] font-bold tracking-[-0.04em] leading-[0.95] text-white group-hover:text-[#EAF2EE] transition">
                        HUBUNGI KAMI
                    </span>
                    <span class="inline-flex items-center justify-center w-14 h-14 sm:w-20 sm:h-20 lg:w-24 lg:h-24 rounded-full bg-[#1E4638] group-hover:bg-[#E6B667] text-white group-hover:text-[#141917] transition duration-300 shadow-xl shrink-0">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8 lg:w-10 lg:h-10 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0H8m9 0v9"/></svg>
                    </span>
                </a>
            </div>

            {{-- Bottom Structured Editorial Bar --}}
            <div class="mt-8 pt-8 border-t border-white/15 grid grid-cols-1 md:grid-cols-12 gap-8 items-end">
                <div class="md:col-span-5 space-y-3.5">
                    <div class="flex items-center gap-3.5">
                        <x-brand-logo variant="light" size="lg" />
                        <div>
                            <div class="text-base font-semibold tracking-tight text-white">{{ $site['name'] ?? 'Villa Dieng Pilihan' }}</div>
                            <div class="text-xs text-[#9AA6A0] mt-0.5">Check-in 14.00 WIB &middot; Check-out 12.00 WIB</div>
                        </div>
                    </div>
                    <p class="text-sm sm:text-[15px] font-normal text-[#CED7D2] leading-relaxed max-w-sm">
                        Hunian kayu dan batu privat di sejuknya Dieng—disewakan utuh untuk keluarga dan rombongan yang mencari ketenangan.
                    </p>
                    <p class="text-xs text-[#86938C] max-w-sm">{{ $site['address'] ?? 'Kawasan Wisata Dataran Tinggi Dieng, Wonosobo, Jawa Tengah' }}</p>
                </div>

                <div class="md:col-span-7 flex flex-col md:items-end gap-5">
                    <nav aria-label="Navigasi footer" class="flex flex-wrap md:justify-end gap-x-6 gap-y-2 text-xs uppercase tracking-[0.12em] font-semibold text-[#A3ACA7]">
                        <a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a>
                        <a href="{{ route('villas.index') }}" class="hover:text-white transition">Katalog</a>
                        <a href="{{ route('pages.about') }}" class="hover:text-white transition">Tentang</a>
                        <a href="{{ route('pages.policy') }}" class="hover:text-white transition">Kebijakan</a>
                        <a href="{{ route('pages.contact') }}" class="hover:text-white transition">Kontak</a>
                    </nav>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ $site['wa_url'] ?? '#' }}" target="_blank" rel="noopener" onclick="window.villaTrack?.waGeneral('FooterIcon')" aria-label="WhatsApp Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
                        </a>
                        @if (!empty($site['instagram_url']))
                            <a href="{{ $site['instagram_url'] }}" target="_blank" rel="noopener" aria-label="Instagram Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['facebook_url']))
                            <a href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener" aria-label="Facebook Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 4v2.2H8v3h2.5V21h3Z"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['x_url']))
                            <a href="{{ $site['x_url'] }}" target="_blank" rel="noopener" aria-label="X / Twitter Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231 5.45-6.231Zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77Z"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['tiktok_url']))
                            <a href="{{ $site['tiktok_url'] }}" target="_blank" rel="noopener" aria-label="TikTok Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3 15.28a6.34 6.34 0 0 0 10.82 4.48 6.3 6.3 0 0 0 1.85-4.48V8.42a8.2 8.2 0 0 0 4.78 1.53V6.5c-.3 0-.59.07-.86.19Z"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['youtube_url']))
                            <a href="{{ $site['youtube_url'] }}" target="_blank" rel="noopener" aria-label="YouTube Resmi" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21.58 7.19a2.75 2.75 0 0 0-1.94-1.95C17.93 4.75 12 4.75 12 4.75s-5.93 0-7.64.49A2.75 2.75 0 0 0 2.42 7.2 28.6 28.6 0 0 0 2 12a28.6 28.6 0 0 0 .42 4.81 2.75 2.75 0 0 0 1.94 1.95c1.71.49 7.64.49 7.64.49s5.93 0 7.64-.49a2.75 2.75 0 0 0 1.94-1.95A28.6 28.6 0 0 0 22 12a28.6 28.6 0 0 0-.42-4.81ZM10 15.1V8.9L15.5 12 10 15.1Z"/></svg>
                            </a>
                        @endif
                        <a href="{{ route('pages.contact') }}" aria-label="Lokasi & Kontak" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[#1E4638] text-white flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                        </a>
                    </div>

                    <div class="text-xs text-[#808B85] flex flex-wrap md:justify-end gap-x-4 gap-y-1">
                        <span>&copy; {{ date('Y') }} {{ $site['name'] ?? 'Villa Dieng Pilihan' }}.</span>
                        <span>Zona waktu transaksi: WIB (Asia/Jakarta)</span>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating Mobile Navigation Dock / Detail Reserve Bar --}}
    @yield('floating_cta', view('partials.floating-booking-default'))

    {{-- Floating WhatsApp Concierge + Delayed 15s Speech Bubble (Semua Halaman Publik) --}}
    <div
        x-data="{
            showBubble: false,
            init() {
                try {
                    if (sessionStorage.getItem('vd_wa_bubble_closed') === '1') return;
                } catch (e) {}
                setTimeout(() => {
                    this.showBubble = true;
                }, 15000);
            },
            dismiss() {
                this.showBubble = false;
                try {
                    sessionStorage.setItem('vd_wa_bubble_closed', '1');
                } catch (e) {}
            }
        }"
        class="fixed right-4 sm:right-6 bottom-24 md:bottom-6 z-40 flex flex-col items-end gap-3 pointer-events-none"
    >
        {{-- Speech Bubble (muncul otomatis setelah 15 detik, bisa ditutup dengan tombol X) --}}
        <div
            x-show="showBubble"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="pointer-events-auto relative bg-white text-[#141917] rounded-2xl shadow-2xl border border-[#E7E5DE] pl-4 pr-9 py-3.5 max-w-[260px] sm:max-w-[280px]"
            role="status"
            aria-live="polite"
        >
            <button
                type="button"
                @click="dismiss()"
                aria-label="Tutup pesan bantuan WhatsApp"
                class="absolute top-2.5 right-2.5 w-6 h-6 rounded-full flex items-center justify-center text-[#8B9490] hover:text-[#141917] hover:bg-[#F4F3EF] transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>

            <a
                href="{{ $site['wa_url'] ?? '#' }}"
                target="_blank"
                rel="noopener"
                onclick="window.villaTrack?.waGeneral('FloatingWaBubble')"
                class="block text-[13px] sm:text-sm font-medium text-[#1E2A26] leading-snug hover:text-[#1E4638] transition"
            >
                <span class="block">Butuh rekomendasi villa Dieng?</span>
                <span class="block mt-0.5 font-semibold text-[#1E4638]">Langsung chat admin yuk! &#128522;</span>
            </a>

            {{-- Pointer segitiga mengarah ke ikon WhatsApp --}}
            <span class="absolute -bottom-1.5 right-5 w-3.5 h-3.5 bg-white border-r border-b border-[#E7E5DE] rotate-45" aria-hidden="true"></span>
        </div>

        {{-- Tombol Bulat WhatsApp --}}
        <a
            href="{{ $site['wa_url'] ?? '#' }}"
            target="_blank"
            rel="noopener"
            onclick="window.villaTrack?.waGeneral('FloatingWaButton')"
            aria-label="Chat WhatsApp Villa Dieng Pilihan"
            class="pointer-events-auto w-14 h-14 rounded-full bg-[#25D366] hover:bg-[#1EBE5D] text-white shadow-xl shadow-[#25D366]/35 flex items-center justify-center transition duration-200 hover:scale-105 active:scale-95 ring-4 ring-white/80"
        >
            <svg class="w-7 h-7 fill-current" viewBox="0 0 32 32" aria-hidden="true">
                <path d="M16.004 3.2C8.94 3.2 3.2 8.938 3.2 16c0 2.256.59 4.458 1.71 6.398L3.1 28.9l6.678-1.75A12.74 12.74 0 0 0 16.004 28.8c7.064 0 12.8-5.738 12.8-12.8 0-7.062-5.736-12.8-12.8-12.8Zm0 23.436a10.6 10.6 0 0 1-5.408-1.48l-.388-.23-3.962 1.038 1.058-3.862-.252-.4A10.58 10.58 0 0 1 5.368 16c0-5.864 4.772-10.636 10.636-10.636 5.862 0 10.636 4.772 10.636 10.636 0 5.864-4.774 10.636-10.636 10.636Zm5.834-7.968c-.32-.16-1.89-.932-2.182-1.04-.294-.106-.508-.16-.722.16-.214.32-.828 1.04-1.016 1.254-.186.214-.374.24-.694.08-.32-.16-1.35-.498-2.572-1.586-.95-.848-1.592-1.894-1.778-2.214-.186-.32-.02-.494.14-.654.144-.144.32-.374.48-.56.16-.186.214-.32.32-.534.106-.214.054-.4-.026-.56-.08-.16-.722-1.74-.988-2.382-.26-.624-.524-.54-.722-.55l-.614-.01c-.214 0-.56.08-.854.4-.294.32-1.12 1.094-1.12 2.668 0 1.574 1.148 3.094 1.308 3.308.16.214 2.258 3.448 5.47 4.834.764.33 1.36.526 1.826.674.768.244 1.466.21 2.018.128.616-.092 1.89-.774 2.156-1.52.268-.746.268-1.386.188-1.52-.08-.134-.294-.214-.614-.374Z"/>
            </svg>
        </a>
    </div>

    {{-- Toast Notification --}}
    <div
        x-show="$store.toast.visible"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed bottom-24 left-1/2 -translate-x-1/2 z-50 px-5 py-2.5 rounded-full shadow-xl text-sm font-medium text-white whitespace-nowrap"
        :class="$store.toast.type === 'error' ? 'bg-red-700' : 'bg-[#141917]'"
        x-text="$store.toast.message"
    ></div>

    @stack('scripts')
</body>
</html>
