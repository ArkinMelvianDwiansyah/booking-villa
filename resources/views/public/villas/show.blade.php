@extends('layouts.public')

@section('title', $villa->nama . ' — ' . ($site['name'] ?? 'Villa Dieng Pilihan'))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $villa->deskripsi), 155))
@section('og_type', 'product')
@section('og_title', $villa->nama . ' — Mulai Rp ' . number_format($villa->startingPrice(), 0, ',', '.') . '/malam')
@section('og_description', \Illuminate\Support\Str::limit(strip_tags((string) $villa->deskripsi), 155))
@if ($villa->photos->first())
    @section('og_image', asset('storage/' . $villa->photos->first()->path))
@endif

@push('head')
@php
    $schemaData = [
        '@context' => 'https://schema.org',
        '@type' => 'LodgingBusiness',
        'name' => $villa->nama,
        'description' => strip_tags((string) $villa->deskripsi),
        'address' => $villa->alamat ?: 'Dieng, Jawa Tengah',
        'priceRange' => 'Rp ' . number_format($villa->startingPrice(), 0, ',', '.'),
        'url' => url()->current(),
    ];
    if ($villa->photos->first()) {
        $schemaData['image'] = asset('storage/' . $villa->photos->first()->path);
    }
    if ($avgRating && $villa->publishedReviews->count() > 0) {
        $schemaData['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $avgRating,
            'reviewCount' => $villa->publishedReviews->count(),
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($schemaData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('floating_cta')
    {{-- Casa Ola Screen 2 Mobile Bottom Reserve Bar --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E7E5DE] px-4 py-3 flex items-center justify-between gap-3">
        <div class="min-w-0 tabular-nums">
            <div class="text-base font-bold text-[#141917] leading-tight">
                Rp {{ number_format($priceToday, 0, ',', '.') }}
                <span class="text-xs font-normal text-[#68706C]">/ malam</span>
            </div>
            <div class="text-[11px] text-[#68706C] truncate">Check-in 14.00 · CO 12.00 WIB</div>
        </div>
        <a href="#kartu-booking" class="inline-flex items-center justify-center px-6 py-2.5 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition active:scale-[0.98] whitespace-nowrap shrink-0">
            Pilih Tanggal
        </a>
    </div>
@endsection

@section('content')
@php
    $galleryPayload = $villa->photos->map(fn ($p) => [
        'url' => asset('storage/' . $p->path),
        'thumb' => asset('storage/' . $p->thumb_path),
        'alt' => $p->alt_text ?: $villa->nama,
    ])->values()->all();

    $widgetConfig = [
        'slug' => $villa->slug,
        'villaName' => $villa->nama,
        'kapasitas' => $villa->kapasitas_tamu,
        'minDate' => $minDate,
        'initialMonths' => $initialCalendar,
        'prefillCheckin' => $prefillCheckin,
        'prefillCheckout' => $prefillCheckout,
        'prefillTamu' => $prefillTamu,
    ];
    $coverThumb = $villa->coverPhoto ? asset('storage/' . $villa->coverPhoto->thumb_path) : null;
@endphp

<div class="max-w-7xl mx-auto md:px-6 md:pt-7 pb-10">
    {{-- Breadcrumb (Desktop & Tablet) --}}
    <div class="hidden md:flex mb-4 items-center gap-2 text-xs text-[#68706C]">
        <a href="{{ route('villas.index') }}" class="inline-flex items-center gap-1.5 hover:text-[#141917] font-medium min-h-[36px]">
            &larr; Kembali ke Katalog
        </a>
        <span class="text-[#D2D5D3]">/</span>
        <span class="truncate text-[#141917] font-semibold">{{ $villa->nama }}</span>
    </div>

    {{-- Edge-to-Edge Mobile Hero Gallery + Floating Thumbnails (Casa Ola Screen 2) / Desktop Bento Gallery --}}
    <section
        x-data="villaGallery(@js($galleryPayload))"
        @keydown.window.escape="lightboxOpen && closeLightbox()"
        @keydown.window.arrow-right="lightboxOpen && next()"
        @keydown.window.arrow-left="lightboxOpen && prev()"
        class="md:mb-8"
    >
        @if (count($galleryPayload) > 0)
            <div
                class="relative md:rounded-[28px] overflow-hidden bg-[#F4F3EF] h-[340px] sm:h-[400px] md:h-[470px] w-full select-none villa-card-shadow"
                @touchstart.passive="onTouchStart($event)"
                @touchend.passive="onTouchEnd($event)"
            >
                <template x-for="(photo, index) in photos" :key="index">
                    <img
                        x-show="activeIndex === index"
                        :src="photo.url"
                        :alt="photo.alt"
                        :loading="index === 0 ? 'eager' : 'lazy'"
                        :fetchpriority="index === 0 ? 'high' : 'auto'"
                        decoding="async"
                        @click="openLightbox(index)"
                        class="w-full h-full object-cover cursor-zoom-in"
                    >
                </template>

                <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-black/45 to-transparent pointer-events-none"></div>

                {{-- Floating Top Action Buttons (Mobile Back + Share) --}}
                <div class="absolute top-4 inset-x-4 flex items-center justify-between gap-2 z-10">
                    <a href="{{ route('villas.index') }}" aria-label="Kembali ke katalog" class="md:hidden w-11 h-11 rounded-full bg-white/92 backdrop-blur-md text-[#141917] flex items-center justify-center shadow-md active:scale-95 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                    <div class="hidden md:block"></div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText(window.location.href); $store.toast.show('Tautan villa disalin.');"
                            aria-label="Salin tautan villa"
                            class="w-11 h-11 rounded-full bg-white/92 backdrop-blur-md text-[#141917] flex items-center justify-center shadow-md hover:bg-white transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8M16 6l-4-4-4 4M12 2v13"/></svg>
                        </button>
                        <button
                            type="button"
                            @click="openLightbox()"
                            aria-label="Perbesar galeri foto"
                            class="px-3.5 h-11 rounded-full bg-white/92 backdrop-blur-md text-[#141917] text-xs font-semibold shadow-md hover:bg-white transition tabular-nums cursor-pointer"
                        >
                            <span x-text="activeIndex + 1"></span> / <span x-text="photos.length"></span>
                        </button>
                    </div>
                </div>

                {{-- Prev / Next Arrows (Desktop) --}}
                <button x-show="photos.length > 1" type="button" @click="prev()" aria-label="Foto sebelumnya" class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white text-[#141917] items-center justify-center shadow-md transition cursor-pointer">
                    &#8249;
                </button>
                <button x-show="photos.length > 1" type="button" @click="next()" aria-label="Foto berikutnya" class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white text-[#141917] items-center justify-center shadow-md transition cursor-pointer">
                    &#8250;
                </button>

                {{-- Floating Thumbnail Preview Strip inside Photo Bottom-Left (Casa Ola Screen 2) --}}
                @if (count($galleryPayload) > 1)
                    <div class="absolute bottom-9 md:bottom-4 left-4 flex items-center gap-2 z-10">
                        <template x-for="(photo, idx) in photos.slice(0, 4)" :key="'thumb-' + idx">
                            <button
                                type="button"
                                @click="activeIndex = idx"
                                class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl overflow-hidden border-2 shadow-md transition shrink-0 cursor-pointer"
                                :class="activeIndex === idx ? 'border-white scale-105' : 'border-white/70 opacity-85 hover:opacity-100'"
                            >
                                <img :src="photo.thumb" :alt="photo.alt" loading="lazy" class="w-full h-full object-cover">
                            </button>
                        </template>
                    </div>
                @endif
            </div>

            {{-- Lightbox Modal --}}
            <div
                x-show="lightboxOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-50 bg-[#0D1311]/95 flex items-center justify-center p-4"
                @click.self="closeLightbox()"
            >
                <button type="button" @click="closeLightbox()" aria-label="Tutup" class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-xl cursor-pointer">
                    &times;
                </button>
                <button x-show="photos.length > 1" type="button" @click="prev()" aria-label="Sebelumnya" class="absolute left-3 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-2xl cursor-pointer">
                    &#8249;
                </button>
                <img :src="current?.url" :alt="current?.alt" class="max-h-[85vh] max-w-full object-contain rounded-2xl">
                <button x-show="photos.length > 1" type="button" @click="next()" aria-label="Berikutnya" class="absolute right-3 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-2xl cursor-pointer">
                    &#8250;
                </button>
                <div class="absolute bottom-4 left-1/2 -translate-x-1/2 text-xs text-white/80 tabular-nums">
                    <span x-text="activeIndex + 1"></span> / <span x-text="photos.length"></span>
                </div>
            </div>
        @endif
    </section>

    {{-- Curved White Content Sheet overlapping photo on mobile + 2-Column Desktop Grid --}}
    <div x-data="villaBookingWidget(@js($widgetConfig))" class="relative z-10 bg-white rounded-t-[28px] -mt-6 md:mt-0 md:rounded-none px-4 pt-6 md:px-0 md:pt-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Kolom Kiri --}}
        <div class="lg:col-span-7 space-y-8 min-w-0">
            {{-- Judul, Rating & Ringkasan (Casa Ola Screen 2) --}}
            <section class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-[#68706C]">
                            Satu unit utuh &middot; {{ $villa->jumlah_kamar }} kamar tidur &middot; {{ $villa->jumlah_kamar_mandi }} kamar mandi
                        </p>
                        <h1 class="text-2xl sm:text-3xl font-bold text-[#141917] mt-1 leading-tight">{{ $villa->nama }}</h1>
                        <p class="text-sm text-[#68706C] mt-1">{{ $villa->alamat ?: 'Dataran Tinggi Dieng, Jawa Tengah' }}</p>
                    </div>
                    @if ($avgRating)
                        <div class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#F4F3EF] text-xs font-bold text-[#141917] shrink-0 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-[#D98A1F] fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 0 0 .95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 0 0-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 0 0-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 0 0-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 0 0 .951-.69l1.07-3.292Z"/></svg>
                            <span>{{ $avgRating }}</span>
                            <span class="font-normal text-[#68706C]">({{ $villa->publishedReviews->count() }})</span>
                        </div>
                    @endif
                </div>

                {{-- Square-Rounded Amenity Tiles (Casa Ola Screen 2) --}}
                @if ($villa->amenities->isNotEmpty())
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 pt-1">
                        @foreach ($villa->amenities as $amenity)
                            <div class="p-3 rounded-2xl bg-[#F4F3EF] flex flex-col items-center justify-center text-center gap-1.5 min-h-[76px]">
                                <x-amenity-icon :name="$amenity->ikon" class="w-5 h-5 text-[#1E4638]" />
                                <span class="text-[11px] font-semibold text-[#141917] leading-tight">{{ $amenity->nama }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($villa->deskripsi)
                    <div class="pt-4 border-t border-[#E7E5DE] text-sm sm:text-[15px] text-[#141917] leading-relaxed whitespace-pre-line max-w-[68ch]">
                        {{ $villa->deskripsi }}
                    </div>
                @endif
            </section>

            {{-- Kalender Ketersediaan & Harga 2 Bulan (Casa Ola Screen 3 minimal calendar) --}}
            <section class="bg-white rounded-[24px] border border-[#E7E5DE] p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold text-[#141917]">Kalender Ketersediaan &amp; Harga</h2>
                        <p class="text-xs text-[#68706C] mt-1">Ketuk tanggal Check-in (14.00 WIB) lalu Check-out (12.00 WIB). Contoh 3 malam (30, 31, 1): ketuk tgl 30 lalu tgl 2.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="shiftMonths(-1)" :disabled="!canShiftPrev || loadingCalendar" class="w-10 h-10 rounded-full border border-[#E7E5DE] flex items-center justify-center text-sm font-semibold hover:bg-[#F4F3EF] disabled:opacity-35 disabled:cursor-not-allowed transition cursor-pointer" aria-label="Bulan sebelumnya">
                            &#8249;
                        </button>
                        <button type="button" @click="shiftMonths(1)" :disabled="!canShiftNext || loadingCalendar" class="w-10 h-10 rounded-full border border-[#E7E5DE] flex items-center justify-center text-sm font-semibold hover:bg-[#F4F3EF] disabled:opacity-35 disabled:cursor-not-allowed transition cursor-pointer" aria-label="Bulan berikutnya">
                            &#8250;
                        </button>
                    </div>
                </div>

                {{-- Skeleton Loader --}}
                <div x-show="loadingCalendar" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-6 py-4">
                    <div class="h-64 rounded-2xl bg-[#F4F3EF] animate-pulse"></div>
                    <div class="h-64 rounded-2xl bg-[#F4F3EF] animate-pulse hidden md:block"></div>
                </div>

                {{-- Grid 2 Bulan --}}
                <div x-show="!loadingCalendar" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <template x-for="month in months" :key="month.month_key">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#141917] text-center mb-3" x-text="month.label"></h3>
                            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-[#68706C] mb-1.5">
                                <span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span><span>MIN</span>
                            </div>
                            <div class="grid grid-cols-7 gap-1">
                                <template x-for="blank in month.leading_blanks" :key="'b-' + month.month_key + '-' + blank">
                                    <div class="min-h-[44px]"></div>
                                </template>
                                <template x-for="day in month.days" :key="day.date">
                                    <button
                                        type="button"
                                        @click="selectDate(day)"
                                        :disabled="!day.is_available && (!checkin || checkout || day.date <= checkin)"
                                        class="min-h-[46px] px-0.5 py-1 rounded-xl text-center flex flex-col items-center justify-center transition tabular-nums min-w-0 cursor-pointer"
                                        :class="{
                                            'bg-[#1E4638] text-white font-bold shadow-xs': isCheckin(day.date),
                                            'border-2 border-dashed border-[#1E4638] bg-[#EAF2EE] text-[#1E4638] font-bold': isCheckout(day.date),
                                            'bg-[#EAF2EE] text-[#141917]': !isSelected(day.date) && isInRange(day.date),
                                            'bg-[#F4F3EF] text-[#A3ACA7] cursor-not-allowed': !day.is_available && !isSelected(day.date),
                                            'bg-white hover:bg-[#F4F3EF] text-[#141917]': day.is_available && !isSelected(day.date) && !isInRange(day.date)
                                        }"
                                    >
                                        <span class="text-xs leading-none" :class="{ 'line-through': !day.is_available && !isCheckout(day.date) }" x-text="day.day"></span>
                                        <span
                                            class="text-[9px] leading-tight mt-0.5 tracking-tight whitespace-nowrap"
                                            :class="{
                                                'text-white/90 font-semibold': isCheckin(day.date),
                                                'text-[#1E4638] font-semibold': isCheckout(day.date),
                                                'text-[#A3ACA7] line-through': !day.is_available && !isSelected(day.date),
                                                'text-[#68706C]': day.is_available && !isSelected(day.date)
                                            }"
                                            :title="isCheckin(day.date) ? 'Check-in mulai pukul {{ str_replace(':', '.', substr((string) $villa->jam_checkin, 0, 5)) }} WIB' : (isCheckout(day.date) ? 'Check-out maksimal pukul {{ str_replace(':', '.', substr((string) $villa->jam_checkout, 0, 5)) }} WIB' : '')"
                                            x-text="isCheckin(day.date) ? 'CI ' + '{{ substr((string) $villa->jam_checkin, 0, 2) }}' : (isCheckout(day.date) ? 'CO ' + '{{ substr((string) $villa->jam_checkout, 0, 2) }}' : day.price_short)"
                                        ></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Legenda --}}
                <div class="mt-5 pt-4 border-t border-[#E7E5DE] space-y-2 text-xs text-[#68706C]">
                    <div class="flex flex-wrap gap-3.5">
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#1E4638] inline-block"></span> Check-in (CI {{ substr((string) $villa->jam_checkin, 0, 2) }})</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#EAF2EE] border border-[#1E4638]/30 inline-block"></span> Malam menginap</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full border-2 border-dashed border-[#1E4638] bg-[#EAF2EE] inline-block"></span> Check-out (CO {{ substr((string) $villa->jam_checkout, 0, 2) }}, tanpa tarif)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#F4F3EF] border border-[#E7E5DE] inline-block"></span> Terisi / diblokir</span>
                    </div>
                    <p class="text-[11px]">
                        Check-in mulai pukul <strong>{{ str_replace(':', '.', substr((string) $villa->jam_checkin, 0, 5)) }} WIB</strong>, check-out maksimal pukul <strong>{{ str_replace(':', '.', substr((string) $villa->jam_checkout, 0, 5)) }} WIB</strong>. Tanggal dicoret tetap bisa dipilih sebagai tanggal check-out bila malam sebelumnya kosong.
                    </p>
                </div>
            </section>

            {{-- Peta Lokasi --}}
            <section class="space-y-3 pt-2 border-t border-[#E7E5DE]" x-data="lazyMap(@js($mapsEmbedUrl))">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-[#141917]">Lokasi</h2>
                        <p class="text-sm text-[#68706C] mt-0.5">
                            {{ $villa->alamat ?: 'Dataran Tinggi Dieng' }}
                            @if ($villa->plus_code)
                                <span class="text-xs ml-1">({{ $villa->plus_code }})</span>
                            @endif
                        </p>
                    </div>
                    @if ($mapsOpenUrl)
                        <a href="{{ $mapsOpenUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[44px] rounded-full bg-[#F4F3EF] hover:bg-[#E7E5DE] text-xs font-semibold text-[#141917] transition">
                            Buka di Google Maps
                        </a>
                    @endif
                </div>

                @if ($mapsEmbedUrl)
                    <div class="rounded-[22px] overflow-hidden bg-[#F4F3EF] border border-[#E7E5DE] h-60 flex items-center justify-center">
                        <template x-if="loaded">
                            <iframe :src="embedUrl" title="Peta Lokasi {{ $villa->nama }}" class="w-full h-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </template>
                        <button x-show="!loaded" type="button" @click="loaded = true" class="px-5 py-2.5 rounded-full bg-white border border-[#E7E5DE] text-xs font-semibold hover:bg-[#141917] hover:text-white transition cursor-pointer">
                            Muat Peta Lokasi
                        </button>
                    </div>
                @endif
            </section>

            {{-- Ulasan Tamu --}}
            @if ($villa->publishedReviews->isNotEmpty())
                <section class="space-y-4 pt-2 border-t border-[#E7E5DE]">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold text-[#141917]">Ulasan Tamu</h2>
                        @if ($avgRating)
                            <span class="text-sm font-bold text-[#141917] tabular-nums"><span class="text-[#D98A1F]">&#9733;</span> {{ $avgRating }} / 5.0</span>
                        @endif
                    </div>
                    <div class="space-y-3">
                        @foreach ($villa->publishedReviews as $review)
                            <div class="p-4 rounded-2xl bg-[#F4F3EF]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-sm text-[#141917]">{{ $review->nama_tamu }}</span>
                                    <span class="text-xs text-[#D98A1F]">{{ str_repeat('★', $review->rating) }}</span>
                                </div>
                                <p class="text-sm text-[#141917] mt-1.5 leading-relaxed">"{{ $review->komentar }}"</p>
                                <div class="text-[11px] text-[#68706C] mt-2">
                                    {{ $review->sumber }}
                                    @if ($review->tanggal_menginap)
                                        &middot; Menginap {{ $review->tanggal_menginap->translatedFormat('M Y') }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Aturan & FAQ --}}
            <section class="space-y-5 pt-2 border-t border-[#E7E5DE]">
                <div>
                    <h2 class="text-lg font-bold text-[#141917] mb-3">Aturan &amp; Jam Menginap</h2>
                    <div class="grid grid-cols-2 gap-3 text-sm mb-3">
                        <div class="p-3.5 rounded-2xl bg-[#F4F3EF]">
                            <div class="text-xs text-[#68706C]">Check-in</div>
                            <div class="font-bold text-[#141917] mt-0.5">{{ substr((string) $villa->jam_checkin, 0, 5) }} WIB</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#F4F3EF]">
                            <div class="text-xs text-[#68706C]">Check-out</div>
                            <div class="font-bold text-[#141917] mt-0.5">{{ substr((string) $villa->jam_checkout, 0, 5) }} WIB</div>
                        </div>
                    </div>
                    @if ($villa->aturan)
                        <p class="text-sm text-[#141917] whitespace-pre-line leading-relaxed">{{ $villa->aturan }}</p>
                    @endif
                    @if ($villa->deposit_nominal)
                        <div class="mt-3 p-3.5 rounded-2xl bg-[#EAF2EE] text-xs text-[#1E4638]">
                            <strong>Jaminan Kerusakan:</strong> Rp {{ number_format($villa->deposit_nominal, 0, ',', '.') }}.
                            {{ $villa->deposit_catatan ?: 'Dititipkan saat check-in dan dikembalikan penuh saat check-out apabila kondisi unit aman.' }}
                        </div>
                    @endif
                </div>

                @if (!empty($villa->faq))
                    <div class="pt-4 border-t border-[#E7E5DE]" x-data="{ openIdx: null }">
                        <h3 class="text-base font-bold text-[#141917] mb-3">Pertanyaan Umum</h3>
                        <div class="space-y-2">
                            @foreach ($villa->faq as $idx => $faq)
                                <div class="rounded-2xl border border-[#E7E5DE] overflow-hidden">
                                    <button type="button" @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}" class="w-full px-4 py-3.5 text-left text-sm font-semibold flex items-center justify-between gap-3 hover:bg-[#F4F3EF] text-[#141917] cursor-pointer">
                                        <span>{{ $faq['q'] ?? '' }}</span>
                                        <span class="text-[#1E4638] text-lg leading-none" x-text="openIdx === {{ $idx }} ? '−' : '+'"></span>
                                    </button>
                                    <div x-show="openIdx === {{ $idx }}" x-cloak x-transition class="px-4 pb-3.5 text-sm text-[#68706C]">
                                        {{ $faq['a'] ?? '' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        </div>

        {{-- Kolom Kanan: Select Dates & Booking Summary Card (Casa Ola Screen 3) --}}
        <aside id="kartu-booking" class="lg:col-span-5 scroll-mt-20 lg:sticky lg:top-24">
            <div class="bg-white rounded-[28px] border border-[#E7E5DE] p-5 sm:p-6 villa-float-shadow space-y-5">
                {{-- Selected Villa Mini Preview (Casa Ola Screen 3 top card) --}}
                <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-[#F4F3EF]">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($coverThumb)
                            <img src="{{ $coverThumb }}" alt="{{ $villa->nama }}" class="w-12 h-12 rounded-xl object-cover shrink-0">
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-[#141917] truncate">{{ $villa->nama }}</div>
                            <div class="text-xs text-[#68706C] flex items-center gap-1 truncate">
                                @if ($avgRating)
                                    <span class="text-[#D98A1F]">&#9733;</span>
                                    <span class="font-semibold text-[#141917]">{{ $avgRating }}</span>
                                    <span>&middot;</span>
                                @endif
                                <span>Min. {{ $villa->min_malam }} malam</span>
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0 tabular-nums">
                        <div class="text-sm font-bold text-[#141917]">Rp {{ number_format($priceToday, 0, ',', '.') }}</div>
                        <div class="text-[11px] text-[#68706C]">/ malam</div>
                    </div>
                </div>

                {{-- Dual Check-in / Check-out Cards (Casa Ola Screen 3) --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-[#E7E5DE] bg-white p-3 focus-within:border-2 focus-within:border-[#1E4638] transition">
                        <label for="bk-checkin" class="block text-[11px] font-semibold text-[#68706C] mb-1">
                            Check-in <span class="font-normal">({{ str_replace(':', '.', substr((string) $villa->jam_checkin, 0, 5)) }} WIB)</span>
                        </label>
                        <input id="bk-checkin" type="date" x-model="checkin" @change="onDateInputChange()" :min="minDate" class="w-full text-sm font-bold text-[#141917] bg-transparent focus:outline-none min-h-[34px]">
                    </div>
                    <div class="rounded-2xl border-2 border-[#1E4638] bg-white p-3 transition">
                        <label for="bk-checkout" class="block text-[11px] font-semibold text-[#1E4638] mb-1">
                            Check-out <span class="font-normal">({{ str_replace(':', '.', substr((string) $villa->jam_checkout, 0, 5)) }} WIB)</span>
                        </label>
                        <input id="bk-checkout" type="date" x-model="checkout" @change="onDateInputChange()" :min="checkin ? nextDay(checkin) : minDate" class="w-full text-sm font-bold text-[#141917] bg-transparent focus:outline-none min-h-[34px]">
                    </div>
                </div>

                {{-- Guest Stepper (Casa Ola Screen 3) --}}
                <div class="flex items-center justify-between gap-3 py-3 border-y border-[#E7E5DE]">
                    <div>
                        <label for="bk-tamu" class="block text-sm font-bold text-[#141917]">Jumlah Tamu</label>
                        <p class="text-xs text-[#68706C]">Kapasitas standar {{ $villa->kapasitas_tamu }} orang</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="tamu = Math.max(1, Number(tamu || 1) - 1)"
                            aria-label="Kurangi jumlah tamu"
                            class="w-10 h-10 rounded-full border border-[#E7E5DE] bg-white hover:bg-[#F4F3EF] text-[#141917] font-bold flex items-center justify-center transition cursor-pointer"
                        >
                            &minus;
                        </button>
                        <input id="bk-tamu" type="number" min="1" max="50" x-model.number="tamu" class="w-11 text-center text-sm font-bold text-[#141917] bg-transparent tabular-nums focus:outline-none">
                        <button
                            type="button"
                            @click="tamu = Math.min(50, Number(tamu || 1) + 1)"
                            aria-label="Tambah jumlah tamu"
                            class="w-10 h-10 rounded-full bg-[#1E4638] hover:bg-[#153328] text-white font-bold flex items-center justify-center transition cursor-pointer"
                        >
                            +
                        </button>
                    </div>
                </div>

                <p x-show="overCapacity" x-cloak class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    Jumlah tamu melebihi kapasitas standar ({{ $villa->kapasitas_tamu }} orang). Potensi biaya tambahan dapat dikonfirmasi lewat WhatsApp.
                </p>

                {{-- Loading / Error Quote --}}
                <div x-show="loadingQuote" x-cloak class="h-24 rounded-2xl bg-[#F4F3EF] animate-pulse"></div>
                <p x-show="quoteError" x-cloak class="p-3 rounded-2xl bg-red-50 border border-red-200 text-xs font-medium text-red-700" x-text="quoteError"></p>

                {{-- Rincian Harga + Form Pengiriman WA --}}
                <div x-show="quote && !loadingQuote" x-cloak x-transition class="space-y-4">
                    <div class="bg-[#F4F3EF] rounded-2xl p-4 space-y-2 text-sm tabular-nums">
                        <div class="pb-2 border-b border-[#E7E5DE] text-xs text-[#141917] space-y-0.5">
                            <div>Check-in: <strong x-text="checkin"></strong> (mulai {{ str_replace(':', '.', substr((string) $villa->jam_checkin, 0, 5)) }} WIB)</div>
                            <div>Check-out: <strong x-text="checkout"></strong> (maks. {{ str_replace(':', '.', substr((string) $villa->jam_checkout, 0, 5)) }} WIB)</div>
                        </div>
                        <div class="flex items-center justify-between text-xs font-semibold text-[#68706C]">
                            <span>Rincian (<span x-text="quote?.malam"></span> malam)</span>
                            <button x-show="(quote?.nights?.length || 0) > 4" type="button" @click="showAllNights = !showAllNights" class="text-[#1E4638] hover:underline cursor-pointer">
                                <span x-text="showAllNights ? 'Tutup rincian' : 'Lihat semua malam'"></span>
                            </button>
                        </div>

                        <div x-show="showAllNights" class="space-y-1 text-xs border-b border-[#E7E5DE] pb-2">
                            <template x-for="n in (quote?.nights || [])" :key="n.date">
                                <div class="flex justify-between">
                                    <span class="text-[#68706C]" x-text="n.label"></span>
                                    <span class="font-medium text-[#141917]" x-text="formatRp(n.price)"></span>
                                </div>
                            </template>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-[#68706C]">Subtotal sewa</span>
                            <span class="font-medium text-[#141917]" x-text="formatRp(quote?.subtotal)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#68706C]">Biaya admin (estimasi)</span>
                            <span class="font-medium text-[#141917]" x-text="formatRp(quote?.biaya_admin)"></span>
                        </div>
                        <div class="flex justify-between font-bold text-base pt-2 border-t border-[#E7E5DE] text-[#141917]">
                            <span>Total Estimasi</span>
                            <span x-text="formatRp(quote?.total)"></span>
                        </div>
                        <div class="flex justify-between text-xs font-bold text-[#1E4638]">
                            <span>DP untuk kunci tanggal</span>
                            <span x-text="formatRp(quote?.dp_nominal)"></span>
                        </div>
                        <div class="flex justify-between text-xs text-[#68706C]">
                            <span>Sisa pelunasan (maks. H-7)</span>
                            <span x-text="formatRp(quote?.sisa_pelunasan)"></span>
                        </div>
                    </div>

                    @if ($villa->deposit_nominal)
                        <p class="text-[11px] text-[#68706C]">
                            *Catatan: Jaminan kerusakan Rp {{ number_format($villa->deposit_nominal, 0, ',', '.') }} dititipkan terpisah saat check-in.
                        </p>
                    @endif

                    {{-- Form Data Tamu --}}
                    <form @submit.prevent="submitDraft()" class="space-y-3">
                        <div class="hidden" aria-hidden="true">
                            <label>Website URL <input type="text" x-model="websiteUrl" tabindex="-1" autocomplete="off"></label>
                        </div>

                        <div>
                            <label for="bk-nama" class="block text-xs font-semibold text-[#68706C] mb-1">Nama Lengkap *</label>
                            <input id="bk-nama" type="text" x-model="nama" required placeholder="Nama Anda" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                            <p x-show="fieldErrors.nama" x-text="fieldErrors.nama?.[0]" class="text-xs text-red-600 mt-1"></p>
                        </div>
                        <div>
                            <label for="bk-wa" class="block text-xs font-semibold text-[#68706C] mb-1">Nomor WhatsApp *</label>
                            <input id="bk-wa" type="tel" x-model="waNumber" required placeholder="0812xxxxxxxx" class="w-full min-h-[44px] px-3.5 rounded-xl border border-[#E7E5DE] bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                            <p x-show="fieldErrors.wa_number" x-text="fieldErrors.wa_number?.[0]" class="text-xs text-red-600 mt-1"></p>
                        </div>
                        <div>
                            <label for="bk-catatan" class="block text-xs font-semibold text-[#68706C] mb-1">Catatan Khusus (opsional)</label>
                            <textarea id="bk-catatan" rows="2" x-model="catatan" placeholder="Mis. butuh extra bed, perkiraan jam tiba" class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E5DE] bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#1E4638]"></textarea>
                        </div>

                        <p x-show="formError" x-cloak class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700" x-text="formError"></p>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full min-h-[48px] px-5 py-3 rounded-full bg-[#1E4638] hover:bg-[#153328] disabled:opacity-60 text-white text-sm font-semibold transition flex items-center justify-center gap-2 shadow-sm active:scale-[0.98] cursor-pointer"
                        >
                            <span x-show="!submitting">Booking via WhatsApp</span>
                            <span x-show="submitting" x-cloak>Menyiapkan WhatsApp...</span>
                        </button>
                        <p class="text-[11px] text-center text-[#68706C]">Pesan WhatsApp terisi otomatis beserta ID Draft Anda.</p>
                    </form>
                </div>

                {{-- Tombol WA Umum --}}
                <div class="space-y-2.5">
                    <button
                        type="button"
                        x-show="!quote"
                        @click="scrollToBooking(); if(!checkin) $store.toast.show('Pilih tanggal check-in & check-out pada kalender terlebih dahulu.');"
                        class="w-full min-h-[48px] px-5 py-3 rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition cursor-pointer"
                    >
                        Pilih Tanggal di Kalender
                    </button>
                    <a
                        href="{{ $generalWaUrl }}"
                        target="_blank"
                        rel="noopener"
                        onclick="window.villaTrack?.waGeneral(@js($villa->nama))"
                        class="w-full min-h-[44px] px-4 py-2.5 rounded-full border border-[#E7E5DE] hover:border-[#1E4638] text-[#141917] hover:bg-[#F4F3EF] text-sm font-semibold transition flex items-center justify-center gap-2"
                    >
                        Tanya Pengelola via WhatsApp
                    </a>
                    <p class="text-[11px] text-[#68706C] text-center">
                        Reschedule &amp; pembatalan refund maksimal H-7 sebelum check-in.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.villaTrack?.event('ViewContent', 'view_item', {
            content_name: @json($villa->nama),
            content_ids: [@json($villa->slug)],
            value: {{ (int) $priceToday }},
            currency: 'IDR',
        });
    });
</script>
@endpush
