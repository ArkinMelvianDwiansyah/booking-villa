@extends('layouts.public')

@section('title', 'Tentang Kami — ' . ($site['name'] ?? 'Villa Dieng Pilihan'))

@section('content')
@php
    $galleryPhotos = collect([
        file_exists(public_path('images/resort/hero-dieng.webp')) ? asset('images/resort/hero-dieng.webp') : null,
        file_exists(public_path('images/resort/about-sanctuary.webp')) ? asset('images/resort/about-sanctuary.webp') : null,
        file_exists(public_path('images/resort/exp-bbq.webp')) ? asset('images/resort/exp-bbq.webp') : null,
    ])->filter()->values();

    if ($galleryPhotos->isEmpty() && isset($villas)) {
        $galleryPhotos = $villas->map(fn ($v) => $v->coverPhoto ? asset('storage/' . $v->coverPhoto->path) : null)->filter()->values();
    }

    $storyPhoto = file_exists(public_path('images/resort/about-sanctuary.webp'))
        ? asset('images/resort/about-sanctuary.webp')
        : ($galleryPhotos->first());
    $suitePhoto = isset($villas) && $villas->get(1)?->coverPhoto
        ? asset('storage/' . $villas->get(1)->coverPhoto->path)
        : $storyPhoto;
    $unitCount = max(1, (int) ($activeVillaCount ?? 3));
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-14 md:pt-16 md:pb-20 space-y-14 md:space-y-20">
    {{-- Section 1: Kreativy Asymmetric Editorial Header --}}
    <section class="space-y-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7">
                <h1 class="text-4xl sm:text-6xl lg:text-[68px] font-bold tracking-tight leading-[1.02] text-[#141917]">
                    Tentang<br>{{ $site['name'] ?? 'Villa Dieng Pilihan' }}.
                </h1>
            </div>
            <div class="lg:col-span-5 lg:pt-3">
                <p class="text-sm text-[#68706C] leading-relaxed max-w-sm lg:ml-auto">
                    Berbasis di kawasan Dataran Tinggi Dieng, kami mengelola setiap unit villa privat secara langsung tanpa perantara agar perjalanan keluarga Anda berjalan tenang dan jelas sejak hari pertama.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center pt-2">
            <div class="lg:col-span-8">
                <p class="text-lg sm:text-xl text-[#141917] leading-relaxed font-medium max-w-2xl">
                    Setiap rumah disewakan sebagai satu unit utuh. Harga harian, kalender ketersediaan, fasilitas air hangat 24 jam, dan syarat pembatalan H-7 kami sajikan terbuka sebelum Anda memutuskan memesan.
                </p>
            </div>
            <div class="lg:col-span-4 flex lg:justify-end">
                <a
                    href="#cerita-kami"
                    class="w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-[#141917] hover:bg-[#1E4638] text-white text-xs font-semibold flex flex-col items-center justify-center gap-1 transition active:scale-95"
                >
                    <span>Cerita</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0-5-5m5 5 5-5"/></svg>
                </a>
            </div>
        </div>

        {{-- 3-Image Horizontal Architectural Gallery Strip (Kreativy / Ditre style) --}}
        @if ($galleryPhotos->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                @foreach ($galleryPhotos as $idx => $photoUrl)
                    <div class="rounded-[24px] overflow-hidden bg-[#F4F3EF] aspect-[4/3]">
                        <img src="{{ $photoUrl }}" alt="Suasana villa di Dataran Tinggi Dieng {{ $idx + 1 }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}" class="w-full h-full object-cover">
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Section 2: Dark Editorial Key Figures Block (inspired by Kreativy black metrics panel) --}}
    <section class="bg-[#141917] text-white rounded-[28px] p-7 sm:p-10 lg:p-12">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-6 lg:divide-x lg:divide-white/15">
            <div class="lg:pr-6">
                <div class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums text-white">{{ $unitCount }}</div>
                <div class="text-sm font-semibold text-white mt-2">Unit Villa Utuh</div>
                <p class="text-xs text-[#A3ACA7] mt-1">Disewakan privat penuh tanpa berbagi ruang dengan rombongan lain.</p>
            </div>
            <div class="lg:px-6">
                <div class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums text-white">24 Jam</div>
                <div class="text-sm font-semibold text-white mt-2">Air Hangat &amp; Kenyamanan</div>
                <p class="text-xs text-[#A3ACA7] mt-1">Disiapkan khusus untuk suhu dingin Dataran Tinggi Dieng.</p>
            </div>
            <div class="lg:px-6">
                <div class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums text-white">14.00</div>
                <div class="text-sm font-semibold text-white mt-2">Check-in · CO 12.00 WIB</div>
                <p class="text-xs text-[#A3ACA7] mt-1">Jeda 2 jam memastikan pembersihan menyeluruh sebelum tamu berikutnya tiba.</p>
            </div>
            <div class="lg:pl-6">
                <div class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums text-white">H-7</div>
                <div class="text-sm font-semibold text-white mt-2">Reschedule &amp; Refund Jelas</div>
                <p class="text-xs text-[#A3ACA7] mt-1">Aturan pindah tanggal dan pembatalan transparan tanpa biaya tersembunyi.</p>
            </div>
        </div>
    </section>

    {{-- Section 3: Ditre Italia Editorial Story Split ("Ruang Tenang, Pengalaman Bermakna") --}}
    <section id="cerita-kami" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        <div class="lg:col-span-5">
            @if ($storyPhoto)
                <div class="rounded-[28px] overflow-hidden bg-[#F4F3EF] aspect-[4/4.6]">
                    <img src="{{ $storyPhoto }}" alt="Interior hangat Villa Dieng" loading="lazy" class="w-full h-full object-cover">
                </div>
            @endif
        </div>

        <div class="lg:col-span-7 space-y-8 lg:pt-4">
            <div class="space-y-4">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-tight leading-[1.15] text-[#141917]">
                    Misi kami menghadirkan tempat pulang yang hangat di tengah kabut Dieng.
                </h2>
                <p class="text-sm sm:text-base text-[#68706C] leading-relaxed max-w-2xl">
                    Banyak wisatawan kesulitan memastikan apakah foto villa sesuai kondisi asli, berapa tarif sebenarnya saat akhir pekan, atau apakah jadwal benar-benar aman setelah transfer DP. Situs ini kami bangun untuk menjawab hal tersebut secara langsung.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-[#E7E5DE]">
                <div class="space-y-1.5">
                    <div class="text-xs font-bold text-[#1E4638]">01</div>
                    <h3 class="text-sm font-bold text-[#141917]">Kalender Real-Time</h3>
                    <p class="text-xs text-[#68706C] leading-relaxed">Begitu DP diverifikasi pengelola, tanggal langsung terkunci agar tidak terjadi bentrok jadwal.</p>
                </div>
                <div class="space-y-1.5">
                    <div class="text-xs font-bold text-[#1E4638]">02</div>
                    <h3 class="text-sm font-bold text-[#141917]">Pengelola Lokal</h3>
                    <p class="text-xs text-[#68706C] leading-relaxed">Anda berkomunikasi langsung dengan tim di Dieng yang mengenal kondisi jalan dan cuaca harian.</p>
                </div>
                <div class="space-y-1.5">
                    <div class="text-xs font-bold text-[#1E4638]">03</div>
                    <h3 class="text-sm font-bold text-[#141917]">Privasi Data Aman</h3>
                    <p class="text-xs text-[#68706C] leading-relaxed">Foto KTP untuk registrasi check-in disimpan terenkripsi dan tidak dibagikan ke pihak lain.</p>
                </div>
            </div>

            {{-- Secondary Editorial Image + Actions --}}
            <div class="bg-[#F4F3EF] rounded-[24px] p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    @if ($suitePhoto)
                        <img src="{{ $suitePhoto }}" alt="Pemandangan teras villa di Dieng" loading="lazy" class="w-16 h-16 rounded-2xl object-cover shrink-0">
                    @endif
                    <div>
                        <div class="text-sm font-bold text-[#141917]">Ingin melihat seluruh pilihan unit?</div>
                        <p class="text-xs text-[#68706C] mt-0.5">Bandingkan kapasitas, fasilitas, dan tarif per malamnya sekarang.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('villas.index') }}" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-xs font-semibold transition whitespace-nowrap">
                        Lihat Katalog Villa
                    </a>
                    <a href="{{ $generalWaUrl }}" target="_blank" rel="noopener" onclick="window.villaTrack?.waGeneral('AboutPage')" class="inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] rounded-full bg-white border border-[#E7E5DE] hover:border-[#1E4638] text-[#141917] text-xs font-semibold transition whitespace-nowrap">
                        Hubungi WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
