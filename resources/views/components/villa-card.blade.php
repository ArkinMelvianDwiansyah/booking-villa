@props([
    'villa',
    'eager' => false,
    'hasDateRange' => false,
    'queryString' => '',
    'variant' => 'default',
])

@php
    $available = $villa->getAttribute('is_available_for_range') ?? true;
    $unavailableReason = $villa->getAttribute('unavailable_reason');
    $cover = $villa->coverPhoto;
    $thumbUrl = $cover ? asset('storage/' . $cover->thumb_path) : null;
    $detailUrl = route('villas.show', $villa->slug) . ($queryString ? '?' . $queryString : '');
    $displayPrice = (int) ($villa->getAttribute('display_price') ?? $villa->startingPrice());
    $nights = $villa->getAttribute('range_nights');
    $rating = $villa->published_reviews_avg_rating ? number_format((float) $villa->published_reviews_avg_rating, 1) : null;
    $shortLoc = \Illuminate\Support\Str::limit($villa->alamat ?: 'Dieng, Jawa Tengah', 34);
@endphp

@if ($variant === 'overlay')
    {{-- Casa Ola Full-Bleed Editorial Photo Card --}}
    <article class="group relative rounded-[28px] overflow-hidden bg-[#F4F3EF] aspect-[4/4.8] sm:aspect-[4/4.4] villa-card-shadow transition duration-300 hover:-translate-y-0.5">
        <a href="{{ $detailUrl }}" class="block w-full h-full relative" x-data="{ imgLoaded: false }">
            <div x-show="!imgLoaded" class="absolute inset-0 bg-[#F4F3EF] animate-pulse"></div>
            @if ($thumbUrl)
                <img
                    src="{{ $thumbUrl }}"
                    alt="{{ $cover->alt_text ?: $villa->nama }}"
                    x-init="if ($el.complete && $el.naturalWidth > 0) imgLoaded = true"
                    x-on:load="imgLoaded = true"
                    x-on:error="imgLoaded = true"
                    loading="{{ $eager ? 'eager' : 'lazy' }}"
                    @if ($eager) fetchpriority="high" @endif
                    decoding="async"
                    class="w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]"
                >
            @else
                <div x-init="imgLoaded = true" class="w-full h-full flex items-center justify-center text-[#68706C] text-sm">
                    Foto Villa
                </div>
            @endif

            {{-- Bottom legibility scrim --}}
            <div class="absolute inset-0 bg-gradient-to-t from-[#0D1613]/85 via-[#0D1613]/25 to-transparent"></div>

            {{-- Top badges --}}
            <div class="absolute top-3.5 inset-x-3.5 flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/92 backdrop-blur-sm text-[#141917] text-[11px] font-semibold shadow-xs">
                    <svg class="w-3.5 h-3.5 text-[#1E4638]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span>Gratis reschedule H-7</span>
                </span>
                <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-full bg-[#141917]/55 backdrop-blur-sm text-white text-[11px] font-semibold">
                    {{ $villa->kapasitas_tamu }} tamu
                </span>
            </div>

            {{-- Bottom metadata overlay --}}
            <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 text-white">
                <h3 class="text-lg sm:text-xl font-bold leading-snug tracking-tight text-white">
                    {{ $villa->nama }}
                </h3>
                <p class="text-xs text-white/80 mt-0.5 flex items-center gap-1 truncate">
                    <svg class="w-3.5 h-3.5 shrink-0 text-white/75" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                    <span class="truncate">{{ $shortLoc }}</span>
                </p>

                <div class="mt-3 pt-2.5 border-t border-white/15 flex items-center justify-between gap-2">
                    <div class="tabular-nums">
                        <span class="text-base font-bold text-white">Rp {{ number_format($displayPrice, 0, ',', '.') }}</span>
                        <span class="text-xs text-white/75">/ malam</span>
                    </div>
                    @if ($rating)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/18 backdrop-blur-sm text-white text-xs font-semibold tabular-nums">
                            <svg class="w-3.5 h-3.5 text-[#F6B84C] fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 0 0 .95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 0 0-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 0 0-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 0 0-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 0 0 .951-.69l1.07-3.292Z"/></svg>
                            <span>{{ $rating }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </a>
    </article>
@else
    {{-- Clean Modern Catalog Card --}}
    <article class="group bg-white rounded-[26px] border border-[#E7E5DE] overflow-hidden villa-card-shadow transition duration-200 flex flex-col {{ $available ? 'hover:-translate-y-0.5' : 'opacity-75 grayscale-[35%]' }}">
        <a href="{{ $available ? $detailUrl : '#' }}" class="block relative aspect-[4/3] bg-[#F4F3EF] overflow-hidden {{ $available ? '' : 'pointer-events-none' }}" x-data="{ imgLoaded: false }">
            <div x-show="!imgLoaded" class="absolute inset-0 bg-[#F4F3EF] animate-pulse"></div>
            @if ($thumbUrl)
                <img
                    src="{{ $thumbUrl }}"
                    alt="{{ $cover->alt_text ?: $villa->nama }}"
                    x-init="if ($el.complete && $el.naturalWidth > 0) imgLoaded = true"
                    x-on:load="imgLoaded = true"
                    x-on:error="imgLoaded = true"
                    loading="{{ $eager ? 'eager' : 'lazy' }}"
                    @if ($eager) fetchpriority="high" @endif
                    decoding="async"
                    class="w-full h-full object-cover transition duration-500 {{ $available ? 'group-hover:scale-[1.03]' : '' }}"
                >
            @else
                <div x-init="imgLoaded = true" class="w-full h-full flex items-center justify-center text-[#68706C] text-sm">
                    Foto Villa
                </div>
            @endif

            @if (!$available)
                <span class="absolute top-3.5 left-3.5 px-3 py-1.5 rounded-full bg-[#141917]/90 text-white text-xs font-semibold backdrop-blur-xs">
                    {{ $unavailableReason ?: 'Tidak tersedia' }}
                </span>
            @else
                <span class="absolute top-3.5 left-3.5 px-3 py-1.5 rounded-full bg-white/92 backdrop-blur-xs text-[#141917] text-[11px] font-semibold">
                    {{ $villa->kapasitas_tamu }} tamu &middot; {{ $villa->jumlah_kamar }} kamar
                </span>
            @endif

            @if ($available && $rating)
                <span class="absolute top-3.5 right-3.5 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-white/95 text-[#141917] text-xs font-semibold shadow-xs tabular-nums">
                    <svg class="w-3.5 h-3.5 text-[#D98A1F] fill-current" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 0 0 .95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 0 0-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 0 0-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 0 0-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 0 0 .951-.69l1.07-3.292Z"/></svg>
                    <span>{{ $rating }}</span>
                </span>
            @endif
        </a>

        <div class="p-5 flex-1 flex flex-col gap-3">
            <div>
                <h3 class="text-lg font-bold text-[#141917] leading-snug">
                    @if ($available)
                        <a href="{{ $detailUrl }}" class="hover:text-[#1E4638] transition">{{ $villa->nama }}</a>
                    @else
                        <span>{{ $villa->nama }}</span>
                    @endif
                </h3>
                <p class="text-xs text-[#68706C] mt-1 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z"/><circle cx="12" cy="11" r="2"/></svg>
                    <span class="truncate">{{ $shortLoc }}</span>
                </p>
            </div>

            @if ($villa->amenities->isNotEmpty())
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($villa->amenities->take(3) as $amenity)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F4F3EF] text-[11px] font-medium text-[#141917]">
                            <x-amenity-icon :name="$amenity->ikon" class="w-3.5 h-3.5 text-[#1E4638]" />
                            <span>{{ $amenity->nama }}</span>
                        </span>
                    @endforeach
                </div>
            @endif

            <div class="pt-3.5 mt-auto border-t border-[#E7E5DE] space-y-3">
                <div class="flex items-baseline justify-between gap-2 tabular-nums">
                    @if ($hasDateRange && $nights)
                        <span class="text-xs text-[#68706C]">Est. {{ $nights }} malam</span>
                        <span class="text-lg font-bold text-[#141917]">
                            Rp {{ number_format($displayPrice, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="text-xs text-[#68706C]">Mulai dari</span>
                        <span class="text-lg font-bold text-[#141917]">
                            Rp {{ number_format($displayPrice, 0, ',', '.') }}
                            <span class="text-xs font-normal text-[#68706C]">/ malam</span>
                        </span>
                    @endif
                </div>

                @if ($available)
                    <a href="{{ $detailUrl }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-xl bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition active:scale-[0.98] whitespace-nowrap">
                        Lihat &amp; Pesan
                    </a>
                @else
                    <span class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-xl bg-[#F4F3EF] text-[#68706C] text-sm font-semibold cursor-not-allowed">
                        Tidak Tersedia
                    </span>
                @endif
            </div>
        </div>
    </article>
@endif
