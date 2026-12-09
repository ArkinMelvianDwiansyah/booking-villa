@extends('layouts.public')

@section('title', 'Katalog Villa Dieng — ' . ($site['name'] ?? 'Villa Dieng Pilihan'))

@section('content')
@php
    $bannerImg = file_exists(public_path('images/resort/hero-dieng.webp'))
        ? asset('images/resort/hero-dieng.webp')
        : null;
    $totalUnits = (int) ($catalogStats['total_count'] ?? $villas->total());
    $minStartPrice = (int) ($catalogStats['min_price'] ?? 650000);
    $minCap = (int) ($catalogStats['min_cap'] ?? 4);
    $maxCap = (int) ($catalogStats['max_cap'] ?? 12);
    $rangeNights = $catalogStats['range_nights'] ?? null;
@endphp

{{-- Calm Editorial Architectural Banner (De-slopped: tanpa pill soup & kartu frosted generik) --}}
<section class="relative bg-[#0E1E18] text-white overflow-hidden">
    @if ($bannerImg)
        <img src="{{ $bannerImg }}" alt="Deretan villa di Dataran Tinggi Dieng" loading="eager" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover opacity-30">
    @endif
    <div class="absolute inset-0 bg-gradient-to-b from-[#0A1612]/80 via-[#0E1F19]/75 to-[#0C1A15]/95"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-5 sm:px-6 pt-24 pb-16 md:pt-28 md:pb-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-end">
            {{-- Kiri: Judul & Pengantar Ringkas --}}
            <div class="lg:col-span-7 space-y-3">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#C6D4CD]">
                    Koleksi Hunian Privat &middot; Dataran Tinggi Dieng
                </p>
                <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-semibold tracking-[-0.03em] leading-[1.1] text-white">
                    Katalog Villa Dieng
                </h1>
                <p class="text-sm sm:text-[15px] text-white/80 font-normal leading-relaxed max-w-xl">
                    Seluruh rumah disewakan utuh tanpa berbagi ruang. Masukkan tanggal menginap untuk memeriksa unit kosong dan rincian tarif hariannya.
                </p>
            </div>

            {{-- Kanan: Angka Ringkas Editorial (Hairline, tanpa kotak/ikon berlebihan) --}}
            <div class="lg:col-span-5 space-y-4">
                <div class="grid grid-cols-3 divide-x divide-white/15">
                    <div class="pr-4">
                        <div class="text-xl sm:text-2xl font-semibold tracking-tight text-white tabular-nums">{{ $totalUnits }}</div>
                        <div class="text-[11px] text-white/65 mt-0.5">Unit aktif</div>
                    </div>
                    <div class="px-4">
                        <div class="text-xl sm:text-2xl font-semibold tracking-tight text-white tabular-nums">{{ $minCap }}&ndash;{{ $maxCap }}</div>
                        <div class="text-[11px] text-white/65 mt-0.5">Kapasitas tamu</div>
                    </div>
                    <div class="pl-4">
                        <div class="text-lg sm:text-xl font-semibold tracking-tight text-[#E6B667] tabular-nums">Rp {{ number_format($minStartPrice / 1000, 0, ',', '.') }} rb</div>
                        <div class="text-[11px] text-white/65 mt-0.5">Mulai / malam</div>
                    </div>
                </div>
                <div class="pt-3 border-t border-white/12 text-xs text-white/70 leading-relaxed">
                    Check-in 14.00 WIB &middot; Check-out 12.00 WIB &middot; Tanggal dikunci setelah DP &middot; Reschedule hingga H-7
                </div>
            </div>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 pb-12">
    {{-- Floating Unified White Filter Bar --}}
    <form
        action="{{ route('villas.index') }}"
        method="GET"
        onsubmit="window.villaTrack?.event('Search', 'search', { search_term: 'catalog_filter' })"
        x-data="{
            showAmenities: {{ count($filters['amenities']) > 0 ? 'true' : 'false' }},
            checkin: @js($filters['checkin']),
            checkout: @js($filters['checkout']),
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
            }
        }"
        class="-mt-10 relative z-20 bg-white rounded-[24px] border border-[#E7E5DE] villa-float-shadow p-4 sm:p-5 mb-7 space-y-4"
    >
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-[#68706C] mb-1">Check-in (14.00 WIB)</label>
                <input type="date" name="checkin" x-model="checkin" min="{{ $minDate }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-[#F4F3EF] text-sm text-[#141917] font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#68706C] mb-1">Check-out (12.00 WIB)</label>
                <input type="date" name="checkout" x-model="checkout" :min="minCheckout()" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-[#F4F3EF] text-sm text-[#141917] font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#68706C] mb-1">Min. Tamu</label>
                <input type="number" name="tamu" min="1" max="50" value="{{ $filters['tamu'] }}" placeholder="Semua" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-[#F4F3EF] text-sm text-[#141917] font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#68706C] mb-1">Urutkan</label>
                <select name="sort" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-[#F4F3EF] text-sm text-[#141917] font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                    <option value="urutan" @selected($filters['sort'] === 'urutan')>Rekomendasi</option>
                    <option value="harga_asc" @selected($filters['sort'] === 'harga_asc')>Harga Terendah</option>
                    <option value="harga_desc" @selected($filters['sort'] === 'harga_desc')>Harga Tertinggi</option>
                    <option value="terbaru" @selected($filters['sort'] === 'terbaru')>Terbaru</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-h-[44px] px-4 rounded-xl bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition cursor-pointer">
                    Terapkan
                </button>
                @if (request()->query())
                    <a href="{{ route('villas.index') }}" class="inline-flex items-center justify-center px-3.5 min-h-[44px] rounded-xl bg-[#F4F3EF] border border-[#E7E5DE] text-xs font-semibold text-[#68706C] hover:text-[#141917]">
                        Reset
                    </a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[#E7E5DE]">
            <button type="button" @click="showAmenities = !showAmenities" class="text-xs font-semibold text-[#1E4638] hover:underline cursor-pointer">
                <span x-text="showAmenities ? 'Sembunyikan filter fasilitas & harga' : '+ Filter fasilitas & maks. harga'"></span>
            </button>
            @if ($hasValidDateRange)
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EAF2EE] text-[#1E4638] text-xs font-semibold tabular-nums">
                    <span>{{ $availableCount }} villa tersedia</span>
                    <span>&middot;</span>
                    <span>{{ $filters['checkin'] }} – {{ $filters['checkout'] }}@if($rangeNights) ({{ $rangeNights }} malam)@endif</span>
                    @if ($filters['tamu'])
                        <span>&middot; Min. {{ $filters['tamu'] }} tamu</span>
                    @endif
                </span>
            @endif
        </div>

        <div x-show="showAmenities" x-cloak x-transition class="pt-3 border-t border-[#E7E5DE] space-y-3">
            <div class="max-w-xs">
                <label class="block text-xs font-semibold text-[#68706C] mb-1">Harga dasar maksimal / malam (Rp)</label>
                <input type="number" name="max_harga" step="50000" value="{{ $filters['max_harga'] }}" placeholder="Mis. 1200000" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-[#F4F3EF] text-sm">
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($amenities as $amenity)
                    <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-[#E7E5DE] bg-[#F4F3EF] text-xs font-medium cursor-pointer hover:border-[#1E4638] transition">
                        <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $filters['amenities'], true)) class="rounded text-[#1E4638]">
                        <span>{{ $amenity->nama }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        @if ($dateError)
            <p class="text-xs text-red-700 font-medium">{{ $dateError }}</p>
        @endif
    </form>

    {{-- Quick Category Shortcut Row --}}
    <div class="flex items-center gap-2.5 overflow-x-auto no-scrollbar pb-2 mb-7">
        <a href="{{ route('villas.index') }}" class="px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold whitespace-nowrap inline-flex items-center transition {{ !request()->except('page') ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917] hover:bg-[#E7E5DE]' }}">
            Semua Unit ({{ $totalUnits }})
        </a>
        <a href="{{ route('villas.index', array_merge(request()->except('page'), ['tamu' => 8])) }}" class="px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold whitespace-nowrap inline-flex items-center transition {{ (string) request('tamu') === '8' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917] hover:bg-[#E7E5DE]' }}">
            Keluarga Besar (8+ Tamu)
        </a>
        <a href="{{ route('villas.index', array_merge(request()->except('page'), ['sort' => 'harga_asc'])) }}" class="px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold whitespace-nowrap inline-flex items-center transition {{ request('sort') === 'harga_asc' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917] hover:bg-[#E7E5DE]' }}">
            Tarif Paling Hemat
        </a>
        <a href="{{ route('villas.index', array_merge(request()->except('page'), ['sort' => 'harga_desc'])) }}" class="px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold whitespace-nowrap inline-flex items-center transition {{ request('sort') === 'harga_desc' ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917] hover:bg-[#E7E5DE]' }}">
            Unit Kapasitas Tertinggi
        </a>
    </div>

    {{-- Grid Villa --}}
    @php
        $carryQuery = $hasValidDateRange
            ? http_build_query(array_filter([
                'checkin' => $filters['checkin'],
                'checkout' => $filters['checkout'],
                'tamu' => $filters['tamu'],
            ]))
            : '';
    @endphp

    @if ($villas->isEmpty() || ($hasValidDateRange && $availableCount === 0))
        <div class="bg-[#F4F3EF] rounded-[24px] p-10 text-center mb-8">
            <h2 class="text-lg font-bold text-[#141917]">Belum ada villa yang tersedia untuk tanggal atau filter ini</h2>
            <p class="text-sm text-[#68706C] mt-1.5">Geser tanggal menginap atau kurangi filter fasilitas untuk melihat unit lainnya.</p>
            <a href="{{ route('villas.index') }}" class="inline-flex items-center justify-center mt-5 px-6 py-3 min-h-[44px] rounded-full bg-[#1E4638] text-white text-sm font-semibold">
                Lihat Semua Villa
            </a>
        </div>
    @endif

    @if ($villas->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($villas as $villa)
                <x-villa-card
                    :villa="$villa"
                    :eager="$loop->index < 2"
                    :hasDateRange="$hasValidDateRange"
                    :queryString="$carryQuery"
                />
            @endforeach
        </div>

        {{-- Pagination Katalog Villa --}}
        @if ($villas->hasPages())
            <nav aria-label="Navigasi halaman katalog" class="mt-10 pt-6 border-t border-[#E7E5DE] flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs sm:text-sm text-[#68706C] tabular-nums">
                    Menampilkan <strong class="text-[#141917]">{{ $villas->firstItem() }}&ndash;{{ $villas->lastItem() }}</strong> dari <strong class="text-[#141917]">{{ $villas->total() }}</strong> unit villa
                </p>

                <div class="inline-flex items-center gap-1.5">
                    @if ($villas->onFirstPage())
                        <span class="inline-flex items-center justify-center px-3.5 min-h-[40px] rounded-full border border-[#E7E5DE] bg-[#F4F3EF] text-xs font-semibold text-[#A0A8A4] cursor-not-allowed">
                            &larr; Sebelumnya
                        </span>
                    @else
                        <a href="{{ $villas->previousPageUrl() }}" class="inline-flex items-center justify-center px-3.5 min-h-[40px] rounded-full border border-[#D7D4CB] bg-white hover:bg-[#F4F3EF] text-xs font-semibold text-[#141917] transition">
                            &larr; Sebelumnya
                        </a>
                    @endif

                    @for ($page = 1; $page <= $villas->lastPage(); $page++)
                        @if ($page === $villas->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-[#1E4638] text-white text-xs font-bold tabular-nums shadow-xs">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $villas->url($page) }}" class="inline-flex items-center justify-center w-10 h-10 rounded-full border border-[#E7E5DE] bg-white hover:bg-[#F4F3EF] text-[#141917] text-xs font-semibold tabular-nums transition">
                                {{ $page }}
                            </a>
                        @endif
                    @endfor

                    @if ($villas->hasMorePages())
                        <a href="{{ $villas->nextPageUrl() }}" class="inline-flex items-center justify-center px-3.5 min-h-[40px] rounded-full border border-[#D7D4CB] bg-white hover:bg-[#F4F3EF] text-xs font-semibold text-[#141917] transition">
                            Berikutnya &rarr;
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center px-3.5 min-h-[40px] rounded-full border border-[#E7E5DE] bg-[#F4F3EF] text-xs font-semibold text-[#A0A8A4] cursor-not-allowed">
                            Berikutnya &rarr;
                        </span>
                    @endif
                </div>
            </nav>
        @endif
    @endif

    {{-- Bottom Concierge Strip --}}
    <section class="mt-14 bg-[#142F25] text-white rounded-[28px] p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
        <div class="max-w-xl">
            <h2 class="text-xl sm:text-2xl font-bold text-white">Butuh rekomendasi villa untuk rombongan?</h2>
            <p class="text-sm text-white/80 mt-1">Sampaikan jumlah peserta dan tanggal rencana perjalanan Anda, pengelola akan bantu memilihkan unit paling sesuai.</p>
        </div>
        <a href="{{ $site['wa_url'] ?? '#' }}" target="_blank" rel="noopener" onclick="window.villaTrack?.waGeneral('CatalogBottom')" class="inline-flex items-center justify-center px-6 py-3 min-h-[44px] rounded-full bg-white hover:bg-[#F4F3EF] text-[#141917] text-sm font-semibold transition shrink-0 whitespace-nowrap">
            Konsultasi via WhatsApp
        </a>
    </section>
</div>
@endsection
