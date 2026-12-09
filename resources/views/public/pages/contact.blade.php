@extends('layouts.public')

@section('title', 'Kontak — ' . ($site['name'] ?? 'Villa Dieng Pilihan'))

@section('content')
@php
    $heroImg = file_exists(public_path('images/resort/exp-bbq.webp'))
        ? asset('images/resort/exp-bbq.webp')
        : (file_exists(public_path('images/resort/hero-dieng.webp')) ? asset('images/resort/hero-dieng.webp') : null);
    $displayWa = preg_replace('/^62/', '0', (string) ($waPhone ?? '6289680551957'));
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5 pb-14 md:pt-8 md:pb-20 space-y-14 md:space-y-20">
    {{-- Section 1: Kontako Framed Full-Bleed Architectural Hero --}}
    <section class="relative rounded-[28px] md:rounded-[32px] overflow-hidden bg-[#142F25] min-h-[340px] sm:min-h-[420px] flex items-end p-6 sm:p-10 lg:p-12 villa-card-shadow">
        @if ($heroImg)
            <img src="{{ $heroImg }}" alt="Suasana malam hangat di teras Villa Dieng" loading="eager" class="absolute inset-0 w-full h-full object-cover object-center">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#0B1511]/92 via-[#0E1D17]/50 to-[#0B1511]/20"></div>

        <div class="relative z-10 w-full flex flex-col sm:flex-row sm:items-end justify-between gap-6">
            <div class="max-w-xl space-y-3">
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight leading-[1.06] text-white">
                    Hubungi pengelola<br>villa di Dieng.
                </h1>
                <p class="text-sm sm:text-base text-white/85 leading-relaxed max-w-md">
                    Konsultasikan tanggal kosong, kebutuhan rombongan, extra bed, hingga kondisi akses jalan mobil menuju lokasi.
                </p>
            </div>

            <a
                href="#kirim-pesan"
                aria-label="Lompat ke formulir pesan WhatsApp"
                class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-[#1E4638] hover:bg-white text-white hover:text-[#141917] border border-white/25 flex items-center justify-center transition active:scale-95 shrink-0 shadow-lg"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0H8m9 0v9"/></svg>
            </a>
        </div>
    </section>

    {{-- Section 2: Centered Editorial Statement (Kontako signature middle band) --}}
    <section class="max-w-3xl mx-auto text-center space-y-4 px-2">
        <p class="text-xl sm:text-3xl font-semibold tracking-tight leading-snug text-[#141917]">
            &ldquo;Setiap pertanyaan dijawab langsung oleh pengelola lokal di Dieng, sehingga Anda memperoleh kepastian jadwal dan tarif secara cepat.&rdquo;
        </p>
        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-[#F4F3EF] text-xs font-semibold text-[#141917]">
            <span class="w-2 h-2 rounded-full bg-[#1E4638]"></span>
            <span>{{ $site['name'] ?? 'Villa Dieng Pilihan' }} &middot; Respon Cepat 08.00 – 21.00 WIB</span>
        </div>
    </section>

    {{-- Section 3: 2-Column Direct Channels + Interactive Quick WhatsApp Inquiry Builder --}}
    <section id="kirim-pesan" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
        {{-- Left: Direct Info & Lazy Map --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="p-6 rounded-[24px] bg-[#F4F3EF] space-y-4">
                <div>
                    <div class="text-xs font-semibold text-[#68706C]">WhatsApp Admin Resmi</div>
                    <div class="text-xl font-bold text-[#141917] mt-1 tabular-nums">{{ $displayWa }}</div>
                    <p class="text-xs text-[#68706C] mt-1">Jam layanan aktif: setiap hari pukul 08.00 – 21.00 WIB.</p>
                </div>
                <a
                    href="{{ $generalWaUrl }}"
                    target="_blank"
                    rel="noopener"
                    onclick="window.villaTrack?.waGeneral('ContactCard')"
                    class="inline-flex items-center justify-center w-full px-5 py-3 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition"
                >
                    Chat Langsung via WhatsApp
                </a>
            </div>

            <div class="p-6 rounded-[24px] border border-[#E7E5DE] bg-white space-y-4" x-data="lazyMap(@js($mapsEmbedUrl ?? ''))">
                <div>
                    <div class="text-xs font-semibold text-[#68706C]">Alamat Kawasan</div>
                    <p class="text-sm font-semibold text-[#141917] mt-1 leading-relaxed">{{ $site['address'] ?? 'Dataran Tinggi Dieng, Jawa Tengah' }}</p>
                    <a href="{{ $mapsOpenUrl }}" target="_blank" rel="noopener" class="inline-block mt-2 text-xs font-semibold text-[#1E4638] underline underline-offset-4">
                        Buka di Google Maps
                    </a>
                </div>

                @if (!empty($mapsEmbedUrl))
                    <div class="rounded-2xl overflow-hidden bg-[#F4F3EF] border border-[#E7E5DE] h-48 flex items-center justify-center">
                        <template x-if="loaded">
                            <iframe :src="embedUrl" title="Peta Kawasan Dieng" class="w-full h-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </template>
                        <button x-show="!loaded" type="button" @click="loaded = true" class="px-4 py-2 rounded-full bg-white border border-[#E7E5DE] text-xs font-semibold hover:bg-[#141917] hover:text-white transition cursor-pointer">
                            Muat Peta Kawasan
                        </button>
                    </div>
                @endif
            </div>

            @if (!empty($socialLinks))
                <div class="p-6 rounded-[24px] border border-[#E7E5DE] bg-white space-y-3">
                    <div class="text-xs font-semibold text-[#68706C]">Kanal Media Sosial Resmi</div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($socialLinks as $soc)
                            <a href="{{ $soc['url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#F4F3EF] hover:bg-[#1E4638] text-xs font-semibold text-[#141917] hover:text-white transition">
                                <span>{{ $soc['label'] }}</span>
                                <span aria-hidden="true">&nearr;</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Right: Quick WhatsApp Message Composer --}}
        <div
            class="lg:col-span-7 bg-white rounded-[28px] border border-[#E7E5DE] p-6 sm:p-8 villa-card-shadow space-y-5"
            x-data="{
                topic: 'Tanya ketersediaan tanggal',
                name: '',
                note: '',
                siteName: @js($site['name'] ?? 'Villa Dieng Pilihan'),
                waPhone: @js($waPhone ?? '6289680551957'),
                topics: [
                    'Tanya ketersediaan tanggal',
                    'Rombongan & extra bed',
                    'Rute & parkir mobil',
                    'Pertanyaan lainnya'
                ],
                openWa() {
                    const lines = [
                        'Halo admin ' + this.siteName + ',',
                        '',
                        'Topik: ' + this.topic,
                        this.name.trim() ? ('Nama: ' + this.name.trim()) : null,
                        this.note.trim() ? ('Pesan: ' + this.note.trim()) : 'Mohon informasi lebih lanjut terkait penyewaan villa di Dieng.'
                    ].filter((v) => v !== null);
                    window.villaTrack?.waGeneral('ContactComposer');
                    window.open('https://wa.me/' + this.waPhone + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
                }
            }"
        >
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#141917]">Tulis pesan cepat ke WhatsApp</h2>
                <p class="text-xs sm:text-sm text-[#68706C] mt-1">Pilih topik pertanyaan agar admin dapat segera menyiapkan informasi yang Anda butuhkan.</p>
            </div>

            <div class="space-y-2">
                <div class="text-xs font-semibold text-[#68706C]">Pilih topik</div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="item in topics" :key="item">
                        <button
                            type="button"
                            @click="topic = item"
                            class="px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold transition cursor-pointer"
                            :class="topic === item ? 'bg-[#141917] text-white' : 'bg-[#F4F3EF] text-[#141917] hover:bg-[#E7E5DE]'"
                            x-text="item"
                        ></button>
                    </template>
                </div>
            </div>

            <form @submit.prevent="openWa()" class="space-y-4">
                <div>
                    <label for="ct-name" class="block text-xs font-semibold text-[#68706C] mb-1.5">Nama Anda</label>
                    <input id="ct-name" type="text" x-model="name" placeholder="Contoh: Rina Pratama" class="w-full min-h-[46px] px-4 rounded-2xl border border-[#E7E5DE] bg-[#F4F3EF] focus:bg-white text-sm text-[#141917] focus:outline-none focus:ring-2 focus:ring-[#1E4638]">
                </div>
                <div>
                    <label for="ct-note" class="block text-xs font-semibold text-[#68706C] mb-1.5">Detail pertanyaan</label>
                    <textarea id="ct-note" rows="4" x-model="note" placeholder="Contoh: Rencana menginap 10 orang di akhir bulan, apakah tersedia unit dengan area BBQ?" class="w-full px-4 py-3 rounded-2xl border border-[#E7E5DE] bg-[#F4F3EF] focus:bg-white text-sm text-[#141917] focus:outline-none focus:ring-2 focus:ring-[#1E4638]"></textarea>
                </div>
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center px-7 py-3 min-h-[48px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition active:scale-[0.98] cursor-pointer">
                    Kirim Pesan via WhatsApp
                </button>
            </form>
        </div>
    </section>

    {{-- Section 4: Dark Architectural 4-Pillar Strip (Kontako right-panel inspired) --}}
    <section class="bg-[#141917] text-white rounded-[28px] p-7 sm:p-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:divide-x lg:divide-white/15">
            <div class="lg:pr-5 space-y-2">
                <div class="text-xs font-bold text-[#9ED3BE]">01</div>
                <h3 class="text-base font-bold text-white">Respon Langsung Pengelola</h3>
                <p class="text-xs text-[#A3ACA7] leading-relaxed">Pertanyaan langsung ditangani oleh tim operasional villa di Dieng.</p>
            </div>
            <div class="lg:px-5 space-y-2">
                <div class="text-xs font-bold text-[#9ED3BE]">02</div>
                <h3 class="text-base font-bold text-white">Kepastian Kalender</h3>
                <p class="text-xs text-[#A3ACA7] leading-relaxed">Informasi tanggal kosong selaras langsung dengan kalender resmi situs ini.</p>
            </div>
            <div class="lg:px-5 space-y-2">
                <div class="text-xs font-bold text-[#9ED3BE]">03</div>
                <h3 class="text-base font-bold text-white">Rekomendasi Rombongan</h3>
                <p class="text-xs text-[#A3ACA7] leading-relaxed">Dibantu memilih unit pas mulai dari kabin 4 orang hingga villa keluarga besar 12 orang.</p>
            </div>
            <div class="lg:pl-5 space-y-2">
                <div class="text-xs font-bold text-[#9ED3BE]">04</div>
                <h3 class="text-base font-bold text-white">Panduan Akses &amp; Parkir</h3>
                <p class="text-xs text-[#A3ACA7] leading-relaxed">Disediakan titik koordinat rute terbaik yang aman dilalui mobil MPV menuju villa.</p>
            </div>
        </div>
    </section>
</div>
@endsection
