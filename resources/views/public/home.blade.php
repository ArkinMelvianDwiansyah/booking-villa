@extends('layouts.public')

@section('title', ($site['name'] ?? 'Villa Dieng Pilihan') . ' — Sewa Villa Privat di Dieng')

@section('content')
    @php
        $fallbackCover = $featuredVillas->first()?->coverPhoto?->path;
        $heroImageUrl = file_exists(public_path('images/resort/hero-dieng.webp'))
            ? asset('images/resort/hero-dieng.webp')
            : ($fallbackCover ? asset('storage/' . $fallbackCover) : null);
        $aboutImageUrl = file_exists(public_path('images/resort/about-sanctuary.webp'))
            ? asset('images/resort/about-sanctuary.webp')
            : $heroImageUrl;
        $ctaImageUrl = file_exists(public_path('images/resort/cta-dieng.webp'))
            ? asset('images/resort/cta-dieng.webp')
            : $heroImageUrl;

        $leadVilla = $featuredVillas->first();
        $secondaryVillas = $featuredVillas->slice(1)->values();
    @endphp

    <div
        x-data="{
            activeCategory: 'all',
            filterOpen: false,
            searchText: '',
            checkin: '',
            checkout: '',
            tamu: 2,
            init() {
                this.$watch('checkin', () => this.syncCheckout());
            },
            minCheckout() {
                if (!this.checkin) return '{{ $minDate }}';
                const [y, m, day] = this.checkin.split('-').map(Number);
                const d = new Date(Date.UTC(y, m - 1, day + 1));
                return d.toISOString().slice(0, 10);
            },
            syncCheckout() {
                if (this.checkin && (!this.checkout || this.checkout <= this.checkin)) {
                    this.checkout = this.minCheckout();
                }
            },
            matchesCard(name, cap, slug) {
                const q = this.searchText.trim().toLowerCase();
                if (q && !name.toLowerCase().includes(q)) return false;
                if (this.activeCategory === 'large') return cap >= 8;
                if (this.activeCategory === 'cabin') return cap <= 6 || slug.includes('cabin') || slug.includes('sikunir');
                return true;
            }
        }"
    >
        {{-- =================================================================
             MOBILE HERO (< md): Framed Dieng Visual Card + Integrated Search
             (Padding & proporsi diperbaiki sesuai Gambar 1 & 2)
             ================================================================= --}}
        <section class="md:hidden px-5 pt-[78px] pb-2">
            {{-- Compact Framed Atmospheric Hero Card --}}
            <div class="relative rounded-[24px] overflow-hidden bg-[#10211B] min-h-[228px] p-5 flex flex-col justify-between villa-card-shadow">
                @if ($heroImageUrl)
                    <img
                        src="{{ $heroImageUrl }}"
                        alt="Villa privat di Dataran Tinggi Dieng"
                        loading="eager"
                        fetchpriority="high"
                        class="absolute inset-0 w-full h-full object-cover object-center"
                    >
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-[#0A1612]/90 via-[#0E1E18]/45 to-[#0A1612]/35"></div>

                <div class="relative z-10 inline-flex items-center gap-1.5 self-start px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm border border-white/20 text-[11px] font-medium text-white">
                    <svg class="w-3.5 h-3.5 text-[#E6B667]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                    <span>Dataran Tinggi Dieng, Jawa Tengah</span>
                </div>

                <div class="relative z-10 pt-10 pb-5 space-y-1.5">
                    <h1 class="text-[26px] font-bold leading-[1.12] tracking-tight text-white">
                        Satu Villa Utuh.<br>Ketenangan Dieng.
                    </h1>
                    <p class="text-xs text-white/80 leading-relaxed">
                        Privat tanpa berbagi ruang &middot; Check-in 14.00 &middot; CO 12.00 WIB.
                    </p>
                </div>
            </div>

            {{-- Floating Search Bar Overlapping Bottom Edge --}}
            <div class="-mt-6 px-2.5 relative z-20 space-y-2.5">
                <div class="bg-white rounded-full p-1.5 pl-4 flex items-center gap-2 border border-[#E7E5DE] shadow-lg focus-within:border-[#1E4638] transition">
                    <svg class="w-4 h-4 text-[#68706C] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
                    <input
                        type="search"
                        x-model="searchText"
                        placeholder="Cari nama villa di Dieng..."
                        aria-label="Cari nama villa"
                        class="flex-1 bg-transparent text-sm text-[#141917] placeholder:text-[#68706C] focus:outline-none min-h-[40px]"
                    >
                    <button
                        type="button"
                        @click="filterOpen = !filterOpen"
                        aria-label="Pilih tanggal menginap"
                        :aria-expanded="filterOpen.toString()"
                        class="w-10 h-10 rounded-full bg-[#1E4638] hover:bg-[#153328] text-white flex items-center justify-center shrink-0 transition active:scale-[0.96] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10m-7 6h4"/></svg>
                    </button>
                </div>

                <form
                    action="{{ route('villas.index') }}"
                    method="GET"
                    x-show="filterOpen"
                    x-cloak
                    x-transition
                    onsubmit="window.villaTrack?.event(null, 'search', { search_term: 'home_mobile_search' })"
                    class="bg-[#F4F3EF] rounded-[22px] p-4 border border-[#E7E5DE] space-y-3"
                >
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="m-checkin" class="block text-[11px] font-semibold text-[#68706C] mb-1">Check-in (14.00 WIB)</label>
                            <input id="m-checkin" type="date" name="checkin" x-model="checkin" min="{{ $minDate }}" required class="w-full min-h-[44px] px-2.5 rounded-xl border border-[#E7E5DE] bg-white text-xs font-semibold text-[#141917]">
                        </div>
                        <div>
                            <label for="m-checkout" class="block text-[11px] font-semibold text-[#68706C] mb-1">Check-out (12.00 WIB)</label>
                            <input id="m-checkout" type="date" name="checkout" x-model="checkout" :min="minCheckout()" required class="w-full min-h-[44px] px-2.5 rounded-xl border border-[#E7E5DE] bg-white text-xs font-semibold text-[#141917]">
                        </div>
                    </div>
                    <div class="flex items-end gap-2.5">
                        <div class="w-24">
                            <label for="m-tamu" class="block text-[11px] font-semibold text-[#68706C] mb-1">Tamu</label>
                            <input id="m-tamu" type="number" name="tamu" min="1" max="50" x-model.number="tamu" class="w-full min-h-[44px] px-3 rounded-xl border border-[#E7E5DE] bg-white text-sm font-semibold text-[#141917]">
                        </div>
                        <button type="submit" class="flex-1 min-h-[44px] px-4 rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition">
                            Cek Ketersediaan
                        </button>
                    </div>
                </form>
            </div>

            {{-- Category Pills --}}
            <div class="mt-4 flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 -mx-5 px-5 scroll-pl-5">
                <button type="button" @click="activeCategory = 'all'" class="px-4 py-2 min-h-[38px] rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer" :class="activeCategory === 'all' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917]'">Semua villa</button>
                <button type="button" @click="activeCategory = 'large'" class="px-4 py-2 min-h-[38px] rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer" :class="activeCategory === 'large' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917]'">Keluarga besar</button>
                <button type="button" @click="activeCategory = 'cabin'" class="px-4 py-2 min-h-[38px] rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer" :class="activeCategory === 'cabin' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917]'">Kabin sunrise</button>
                <a href="{{ route('villas.index') }}" class="px-4 py-2 min-h-[38px] rounded-full text-xs font-semibold whitespace-nowrap bg-[#F4F3EF] text-[#141917] inline-flex items-center">Kalender</a>
            </div>
        </section>

        {{-- =================================================================
             DESKTOP & TABLET HERO (>= md): Full-Bleed Seamless Header + Hero
             (Menyatukan header transparan langsung ke hero seperti Gambar 5)
             ================================================================= --}}
        <section class="hidden md:block">
            <div class="relative bg-[#0E1E18] min-h-[560px] lg:min-h-[620px] flex flex-col justify-between overflow-hidden">
                @if ($heroImageUrl)
                    <img
                        src="{{ $heroImageUrl }}"
                        alt="Villa privat menghadap pegunungan Dieng saat kabut pagi"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                        class="absolute inset-0 w-full h-full object-cover object-center"
                    >
                @endif
                {{-- Top header scrim + Left readability scrim + Bottom anchor scrim --}}
                <div class="absolute inset-0 bg-gradient-to-b from-[#0A1612]/75 via-[#0E1F19]/30 to-[#0B1511]/90"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-[#0B1713]/85 via-[#0E201A]/45 to-transparent"></div>

                <div class="relative z-10 max-w-7xl mx-auto w-full px-6 pt-28 pb-20 lg:pt-32 lg:pb-24 flex-1 flex flex-col justify-between gap-10">
                    <div class="max-w-xl">
                        <h1 class="text-4xl lg:text-[56px] font-bold leading-[1.06] tracking-tight text-white">
                            Satu Villa Utuh.<br>
                            Ketenangan Dieng.<br>
                            Hanya Untuk Anda.
                        </h1>
                    </div>

                    <div class="flex items-end justify-between gap-8">
                        <div aria-hidden="true" class="font-bold text-6xl lg:text-[104px] leading-[0.84] tracking-tighter text-white/22 select-none">
                            Dieng
                        </div>

                        <div class="max-w-md text-left space-y-4">
                            <p class="text-sm lg:text-[15px] text-white/90 leading-relaxed">
                                Villa privat terkurasi di Dataran Tinggi Dieng dengan kalender harga harian transparan. Check-in mulai 14.00 WIB, check-out maksimal 12.00 WIB.
                            </p>
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('villas.index') }}" class="inline-flex items-center justify-center px-6 py-3 min-h-[44px] rounded-full bg-white hover:bg-[#F4F3EF] text-[#141917] text-sm font-semibold transition active:scale-[0.98] whitespace-nowrap">
                                    Pesan Sekarang
                                </a>
                                <a href="#jelajahi-villa" class="inline-flex items-center justify-center px-6 py-3 min-h-[44px] rounded-full border border-white/45 bg-white/10 hover:bg-white/20 backdrop-blur-xs text-white text-sm font-semibold transition whitespace-nowrap">
                                    Jelajahi Unit
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Floating Unified Availability Bar --}}
            <div class="relative z-20 max-w-5xl mx-auto px-4 sm:px-6 -mt-11">
                <form
                    action="{{ route('villas.index') }}"
                    method="GET"
                    onsubmit="window.villaTrack?.event(null, 'search', { search_term: 'home_quick_search' })"
                    class="bg-white rounded-[24px] p-3.5 lg:p-4 villa-float-shadow border border-[#E7E5DE] grid grid-cols-12 gap-3 items-end"
                >
                    <div class="col-span-4">
                        <label for="home-checkin" class="block text-xs font-semibold text-[#68706C] mb-1 px-1">Check-in (14.00 WIB)</label>
                        <input id="home-checkin" type="date" name="checkin" x-model="checkin" min="{{ $minDate }}" required class="w-full min-h-[46px] px-3.5 rounded-2xl border border-[#E7E5DE] bg-[#F4F3EF] text-[#141917] text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                    </div>
                    <div class="col-span-4">
                        <label for="home-checkout" class="block text-xs font-semibold text-[#68706C] mb-1 px-1">Check-out (12.00 WIB)</label>
                        <input id="home-checkout" type="date" name="checkout" x-model="checkout" :min="minCheckout()" required class="w-full min-h-[46px] px-3.5 rounded-2xl border border-[#E7E5DE] bg-[#F4F3EF] text-[#141917] text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                    </div>
                    <div class="col-span-2">
                        <label for="home-tamu" class="block text-xs font-semibold text-[#68706C] mb-1 px-1">Jumlah Tamu</label>
                        <input id="home-tamu" type="number" name="tamu" min="1" max="50" x-model.number="tamu" class="w-full min-h-[46px] px-3.5 rounded-2xl border border-[#E7E5DE] bg-[#F4F3EF] text-[#141917] text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                    </div>
                    <div class="col-span-2">
                        <button type="submit" class="w-full min-h-[46px] px-4 rounded-2xl bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition active:scale-[0.98] cursor-pointer whitespace-nowrap">
                            Cari Villa
                        </button>
                    </div>
                </form>
            </div>

            {{-- 4-Column Optically Centered Trust Strip (Gambar 2 fixed: sejajar simetris tepat di bawah bar pencarian) --}}
            <div class="max-w-5xl mx-auto px-4 sm:px-6 mt-9">
                <div class="grid grid-cols-4 divide-x divide-[#E7E5DE] border-b border-[#E7E5DE] pb-8">
                    <div class="flex items-center justify-center gap-3 px-3">
                        <span class="w-10 h-10 rounded-full bg-[#F4F3EF] text-[#1E4638] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        </span>
                        <div class="text-left">
                            <div class="text-sm font-bold text-[#141917] leading-tight">Booking Langsung</div>
                            <div class="text-xs text-[#68706C] mt-0.5">Tanpa biaya platform</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-center gap-3 px-3">
                        <span class="w-10 h-10 rounded-full bg-[#F4F3EF] text-[#D98A1F] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.48 3.499 2.24 4.539 5.01.728-3.625 3.533.856 4.989-4.481-2.356-4.481 2.356.856-4.99-3.625-3.532 5.01-.728 2.24-4.539Z"/></svg>
                        </span>
                        <div class="text-left">
                            <div class="text-sm font-bold text-[#141917] leading-tight">Rating 5.0</div>
                            <div class="text-xs text-[#68706C] mt-0.5">Ulasan terverifikasi</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-center gap-3 px-3">
                        <span class="w-10 h-10 rounded-full bg-[#F4F3EF] text-[#1E4638] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                        </span>
                        <div class="text-left">
                            <div class="text-sm font-bold text-[#141917] leading-tight">Respon Cepat WA</div>
                            <div class="text-xs text-[#68706C] mt-0.5">Pengelola lokal Dieng</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-center gap-3 px-3">
                        <span class="w-10 h-10 rounded-full bg-[#F4F3EF] text-[#1E4638] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
                        </span>
                        <div class="text-left">
                            <div class="text-sm font-bold text-[#141917] leading-tight">Privasi Penuh</div>
                            <div class="text-xs text-[#68706C] mt-0.5">1 unit utuh eksklusif</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =================================================================
             SECTION 2: VILLA SHOWCASE
             Mobile: Casa Ola horizontal snap slider
             Tablet & Desktop: Karaya Asymmetric 1 + 2 Bento Explorer
             ================================================================= --}}
        <section id="jelajahi-villa" class="max-w-7xl mx-auto px-5 sm:px-6 mt-7 md:mt-14 scroll-mt-24">
            <div class="flex items-end justify-between gap-4 mb-5 md:mb-7">
                <div>
                    <h2 class="text-xl sm:text-3xl font-bold text-[#141917] leading-tight">
                        <span class="md:hidden">Rekomendasi</span>
                        <span class="hidden md:inline">Setiap sudut villa siap Anda jelajahi</span>
                    </h2>
                    <p class="hidden md:block text-sm text-[#68706C] mt-1">Pilih unit sesuai ukuran rombongan. Seluruh rumah disewa penuh tanpa berbagi ruang.</p>
                </div>
                <a href="{{ route('villas.index') }}" class="inline-flex items-center justify-center text-xs sm:text-sm font-semibold text-[#1E4638] md:px-5 md:py-2.5 md:rounded-full md:bg-[#1E4638] md:hover:bg-[#153328] md:text-white transition whitespace-nowrap">
                    Lihat semua
                </a>
            </div>

            {{-- Mobile Horizontal Snap Carousel (< md) dengan padding tepi nyaman --}}
            <div class="md:hidden flex gap-4 overflow-x-auto snap-x snap-mandatory -mx-5 px-5 scroll-pl-5 pb-4 no-scrollbar">
                @foreach ($featuredVillas as $villa)
                    <div
                        x-show="matchesCard(@js($villa->nama), {{ (int) $villa->kapasitas_tamu }}, @js($villa->slug))"
                        class="w-[80vw] max-w-[300px] shrink-0 snap-start"
                    >
                        <x-villa-card :villa="$villa" :eager="$loop->first" variant="overlay" />
                    </div>
                @endforeach
            </div>

            {{-- Tablet & Desktop: Compact Horizontal Spotlight + Balanced 3-Column Grid (>= md) --}}
            <div class="hidden md:block space-y-6">
                @if ($leadVilla)
                    @php
                        $leadCover = $leadVilla->coverPhoto ? asset('storage/' . $leadVilla->coverPhoto->path) : $heroImageUrl;
                        $leadRating = $leadVilla->published_reviews_avg_rating ? number_format((float) $leadVilla->published_reviews_avg_rating, 1) : null;
                    @endphp
                    <article class="group rounded-[24px] overflow-hidden bg-white border border-[#E7E5DE] villa-card-shadow grid grid-cols-12 items-stretch">
                        <a href="{{ route('villas.show', $leadVilla->slug) }}" class="col-span-6 relative h-[250px] lg:h-[290px] overflow-hidden bg-[#142F25] block">
                            @if ($leadCover)
                                <img src="{{ $leadCover }}" alt="{{ $leadVilla->nama }}" loading="eager" class="w-full h-full object-cover transition duration-700 group-hover:scale-[1.03]">
                            @endif
                            <div class="absolute top-4 left-4 flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full bg-[#1E4638] text-white text-xs font-semibold shadow-sm">
                                    Unit Favorit
                                </span>
                                @if ($leadRating)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/95 text-[#141917] text-xs font-bold tabular-nums shadow-sm">
                                        <span class="text-[#D98A1F]">&#9733;</span> {{ $leadRating }}
                                    </span>
                                @endif
                            </div>
                        </a>

                        <div class="col-span-6 p-6 lg:p-8 flex flex-col justify-between gap-4">
                            <div class="space-y-2.5">
                                <div class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#A8763E]">
                                    Rekomendasi Utama Dieng
                                </div>
                                <h3 class="text-xl lg:text-2xl font-bold leading-snug text-[#141917]">
                                    <a href="{{ route('villas.show', $leadVilla->slug) }}" class="hover:text-[#1E4638] transition">
                                        {{ $leadVilla->nama }}
                                    </a>
                                </h3>
                                <p class="text-sm text-[#5B635F] leading-relaxed line-clamp-2">
                                    {{ $leadVilla->deskripsi }}
                                </p>
                                <div class="pt-1 flex flex-wrap items-center gap-2 text-xs font-medium text-[#3F4643] tabular-nums">
                                    <span class="px-3 py-1 rounded-full bg-[#F4F3EF]">Kap. {{ $leadVilla->kapasitas_tamu }} tamu</span>
                                    <span class="px-3 py-1 rounded-full bg-[#F4F3EF]">{{ $leadVilla->jumlah_kamar }} kamar tidur</span>
                                    <span class="px-3 py-1 rounded-full bg-[#F4F3EF]">{{ $leadVilla->jumlah_kamar_mandi }} kamar mandi</span>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-[#E7E5DE] flex items-center justify-between gap-4">
                                <div class="tabular-nums">
                                    <div class="text-[11px] text-[#68706C]">Mulai dari</div>
                                    <div class="text-lg lg:text-xl font-bold text-[#141917]">
                                        Rp {{ number_format($leadVilla->startingPrice(), 0, ',', '.') }}
                                        <span class="text-xs font-normal text-[#68706C]">/ malam</span>
                                    </div>
                                </div>
                                <a href="{{ route('villas.show', $leadVilla->slug) }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[42px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition shrink-0">
                                    Jelajahi Villa
                                </a>
                            </div>
                        </div>
                    </article>
                @endif

                @if ($secondaryVillas->isNotEmpty())
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($secondaryVillas->take(3) as $villa)
                            <x-villa-card :villa="$villa" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- =================================================================
             SECTION 3: EVERY COMFORT, ALREADY HERE
             ================================================================= --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-12 md:mt-16">
            <div class="border-y border-[#E7E5DE] py-8 md:py-10">
                <div class="mb-5">
                    <h2 class="text-xl sm:text-2xl font-bold text-[#141917]">Semua kenyamanan sudah tersedia</h2>
                    <p class="text-xs sm:text-sm text-[#68706C] mt-1">Fasilitas standar seluruh unit untuk menjaga kehangatan istirahat di udara sejuk Dieng.</p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @php
                        $comforts = [
                            ['Air Hangat 24 Jam', 'M12 3c2.5 3.5 5 6.3 5 9.5a5 5 0 1 1-10 0C7 9.3 9.5 6.5 12 3Z'],
                            ['Wi-Fi Stabil', 'M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M12 18.75h.008v.008H12v-.008Z'],
                            ['Dapur & Alat Masak', 'M4 7h16M6 7v11a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7'],
                            ['Teras & Alat BBQ', 'M12 3v3m0 12v3M4.93 4.93l2.12 2.12m9.9 9.9 2.12 2.12M3 12h3m12 0h3'],
                            ['Parkir Mobil Luas', 'M5 17h14M6 17V9l3-4h6l3 4v8'],
                            ['View Pegunungan', 'm3 18 6-9 4 5 3-4 5 8H3Z'],
                            ['Check-in 14.00 WIB', 'M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z'],
                            ['Gratis Reschedule H-7', 'm9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                        ];
                    @endphp
                    @foreach ($comforts as [$label, $path])
                        <div class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-[#F4F3EF]">
                            <svg class="w-4 h-4 text-[#1E4638] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                            <span class="text-xs sm:text-sm font-semibold text-[#141917]">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =================================================================
             SECTION 4: SUASANA & AKTIVITAS DIENG
             ================================================================= --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-12 md:mt-16">
            <div class="mb-5 md:mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-[#141917]">Suasana &amp; aktivitas di Dieng</h2>
                <p class="text-sm text-[#68706C] mt-1">Dekat dengan titik matahari terbit Sikunir, Telaga Warna, dan area santai privat di villa.</p>
            </div>

            @php
                $experiences = [
                    ['img' => 'images/resort/exp-sunrise.webp', 'title' => 'Sunrise Bukit Sikunir', 'desc' => 'Berangkat pagi menuju puncak awan keemasan.'],
                    ['img' => 'images/resort/exp-telaga.webp', 'title' => 'Telaga Warna', 'desc' => 'Danau mineral tenang dikelilingi hutan pinus.'],
                    ['img' => 'images/resort/exp-lounge.webp', 'title' => 'Perapian & Ruang Hangat', 'desc' => 'Tempat berkumpul saat kabut sore turun.'],
                    ['img' => 'images/resort/exp-bbq.webp', 'title' => 'BBQ di Teras Privat', 'desc' => 'Alat panggang siap pakai untuk malam keluarga.'],
                ];
            @endphp

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                @foreach ($experiences as $exp)
                    <div class="space-y-2.5">
                        <div class="rounded-[22px] overflow-hidden aspect-[4/3] bg-[#F4F3EF]">
                            @if (file_exists(public_path($exp['img'])))
                                <img src="{{ asset($exp['img']) }}" alt="{{ $exp['title'] }}" loading="lazy" class="w-full h-full object-cover">
                            @endif
                        </div>
                        <div class="px-0.5">
                            <h3 class="text-sm sm:text-base font-bold text-[#141917] leading-snug">{{ $exp['title'] }}</h3>
                            <p class="text-xs text-[#68706C] mt-0.5 leading-relaxed">{{ $exp['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- =================================================================
             SECTION 5: ALUR PESAN 3 LANGKAH
             ================================================================= --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14 md:mt-20">
            <div class="bg-[#F4F3EF] rounded-[28px] p-5 sm:p-8 lg:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <div>
                        <h2 class="text-xl sm:text-3xl font-bold text-[#141917] leading-tight">Pesan langsung tanpa perantara</h2>
                        <p class="text-sm text-[#68706C] mt-2 leading-relaxed">
                            Tarif harian, sisa pelunasan, dan aturan reschedule H-7 tampil lengkap sebelum Anda mengirim pesan WhatsApp.
                        </p>
                    </div>

                    <ol class="space-y-3">
                        <li class="flex items-start gap-3.5 bg-white rounded-2xl p-3.5 border border-[#E7E5DE]">
                            <span class="w-7 h-7 rounded-full bg-[#1E4638] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div>
                                <div class="text-sm font-bold text-[#141917]">Pilih tanggal di kalender</div>
                                <p class="text-xs text-[#68706C] mt-0.5">Total biaya weekday, weekend, atau hari libur terhitung otomatis.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5 bg-white rounded-2xl p-3.5 border border-[#E7E5DE]">
                            <span class="w-7 h-7 rounded-full bg-[#1E4638] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div>
                                <div class="text-sm font-bold text-[#141917]">Kirim draft otomatis ke WhatsApp</div>
                                <p class="text-xs text-[#68706C] mt-0.5">Pesan sudah berisi ID Draft, rincian malam, dan catatan khusus Anda.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5 bg-white rounded-2xl p-3.5 border border-[#E7E5DE]">
                            <span class="w-7 h-7 rounded-full bg-[#1E4638] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <div>
                                <div class="text-sm font-bold text-[#141917]">Kunci tanggal &amp; terima kode booking</div>
                                <p class="text-xs text-[#68706C] mt-0.5">Setelah DP diverifikasi, tanggal dikunci agar tidak bentrok dengan tamu lain.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="lg:col-span-6">
                    @if ($aboutImageUrl)
                        <div class="rounded-[24px] overflow-hidden aspect-[4/3] bg-white">
                            <img src="{{ $aboutImageUrl }}" alt="Ruang keluarga dengan perapian batu di Villa Edelweiss Dieng" loading="lazy" class="w-full h-full object-cover">
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- =================================================================
             SECTION 6: KATA TAMU SEBELUMNYA (6 Ulasan Pilihan - Gambar 3)
             ================================================================= --}}
        @if ($reviews->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14 md:mt-20">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-xl sm:text-3xl font-bold text-[#141917]">Kata tamu sebelumnya</h2>
                        <p class="text-sm text-[#68706C] mt-1">Ulasan asli dari keluarga dan rombongan yang telah menginap di unit kami.</p>
                    </div>
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#F4F3EF] text-xs font-bold text-[#141917] tabular-nums">
                        <span class="text-[#D98A1F]">&#9733; 5.0</span>
                        <span class="text-[#68706C] font-medium">&middot; {{ $reviews->count() }} ulasan pilihan</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($reviews as $review)
                        <blockquote class="bg-[#F4F3EF]/75 rounded-[24px] border border-[#E7E5DE] p-6 flex flex-col justify-between gap-5">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="w-8 h-8 rounded-full bg-[#1E4638] text-white flex items-center justify-center font-bold text-lg leading-none">&ldquo;</span>
                                    <div class="flex items-center gap-0.5 text-[#D98A1F]" aria-label="{{ $review->rating }} dari 5 bintang">
                                        @for ($s = 0; $s < $review->rating; $s++)
                                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 0 0 .95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 0 0-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 0 0-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 0 0-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 0 0 .951-.69l1.07-3.292Z"/></svg>
                                        @endfor
                                    </div>
                                </div>
                                <p class="text-sm text-[#141917] leading-relaxed">{{ $review->komentar }}</p>
                            </div>
                            <footer class="pt-4 border-t border-[#E7E5DE] flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-bold text-[#141917]">{{ $review->nama_tamu }}</div>
                                    <div class="text-[#68706C]">{{ $review->villa?->nama }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-white border border-[#E7E5DE] text-[11px] font-semibold text-[#68706C]">{{ $review->sumber }}</span>
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
