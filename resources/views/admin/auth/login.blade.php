@php
    $loginPhoto = file_exists(public_path('storage/villas/demo/villa-arjuna-panorama-1.webp'))
        ? asset('storage/villas/demo/villa-arjuna-panorama-1.webp')
        : (file_exists(public_path('images/resort/hero-dieng.webp')) ? asset('images/resort/hero-dieng.webp') : null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" href="{{ $site['favicon_url'] ?? asset('favicon.png') }}">
    <title>Login Pengelola — {{ $site['name'] ?? config('app.name', 'Villa Dieng') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .login-grid-bg {
            background-color: #F6F5F1;
            background-image:
                linear-gradient(to right, rgba(20, 25, 23, 0.035) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(20, 25, 23, 0.035) 1px, transparent 1px);
            background-size: 48px 48px;
        }
    </style>
</head>
<body class="min-h-screen login-grid-bg flex items-center justify-center p-4 sm:p-6 text-[#141917] antialiased">
    <main class="w-full max-w-[1040px] bg-white rounded-[28px] border border-[#E7E5DE] shadow-[0_24px_64px_-24px_rgba(20,25,23,0.18)] p-3 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        {{-- Kolom Kiri: Form Login Interaktif (Owner / Admin Switcher) --}}
        <section
            class="lg:col-span-6 px-5 sm:px-10 lg:px-12 py-7 sm:py-9 flex flex-col justify-between gap-6"
            x-data="{
                roleTab: '{{ str_contains((string) old('email'), 'admin') ? 'admin' : 'owner' }}',
                showPassword: false
            }"
        >
            {{-- Top Brand Lockup + Switcher Peran Interaktif --}}
            <div class="flex flex-col items-center text-center gap-4">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                    <x-brand-logo variant="solid" size="lg" />
                    <span class="text-left leading-tight">
                        <span class="block font-bold text-lg tracking-tight text-[#141917] group-hover:text-[#1E4638] transition">Villa Dieng Pilihan</span>
                        <span class="block text-xs font-medium text-[#68706C]">Dieng, Jawa Tengah</span>
                    </span>
                </a>

                {{-- Segmented Tab Switcher (Bisa Diklik: Owner vs Admin) --}}
                <div class="inline-flex items-center p-1 rounded-xl bg-[#F4F3EF] border border-[#E7E5DE] text-xs font-semibold" role="tablist" aria-label="Pilih peran pengelola">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(roleTab === 'owner').toString()"
                        @click="roleTab = 'owner'"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg transition cursor-pointer"
                        :class="roleTab === 'owner' ? 'bg-white text-[#141917] shadow-xs' : 'text-[#68706C] hover:text-[#141917]'"
                    >
                        <svg class="w-3.5 h-3.5" :class="roleTab === 'owner' ? 'text-[#1E4638]' : 'text-[#8C9490]'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                        <span>Login Owner</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(roleTab === 'admin').toString()"
                        @click="roleTab = 'admin'"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg transition cursor-pointer"
                        :class="roleTab === 'admin' ? 'bg-white text-[#141917] shadow-xs' : 'text-[#68706C] hover:text-[#141917]'"
                    >
                        <svg class="w-3.5 h-3.5" :class="roleTab === 'admin' ? 'text-[#1E4638]' : 'text-[#8C9490]'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                        <span>Login Admin</span>
                    </button>
                </div>
            </div>

            {{-- Form Area --}}
            <div class="w-full max-w-sm mx-auto space-y-4">
                <div class="text-center space-y-1">
                    <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight text-[#141917]">Selamat Datang</h1>
                    <p class="text-xs sm:text-[13px] text-[#68706C] leading-relaxed" x-text="roleTab === 'owner'
                        ? 'Masuk sebagai Owner untuk akses penuh operasional, pengaturan, pengguna & log audit.'
                        : 'Masuk sebagai Admin untuk mengelola booking, kalender, villa, tamu & dokumen KTP.'">
                    </p>
                </div>

                @if ($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-[#2A332E] mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            :placeholder="roleTab === 'owner' ? 'owner@villadieng.local' : 'admin@villadieng.local'"
                            required
                            autofocus
                            autocomplete="username"
                            class="w-full h-11 px-3.5 rounded-xl border border-[#DCE0DE] bg-white text-sm text-[#141917] placeholder:text-[#9AA39F] focus:border-[#1E4638] focus:ring-2 focus:ring-[#1E4638]/15 focus:outline-none transition"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-[#2A332E]">Password</label>
                            <span class="text-[11px] font-medium text-[#68706C]">Akses Terenkripsi</span>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                placeholder="Masukkan password Anda"
                                required
                                autocomplete="current-password"
                                class="w-full h-11 pl-3.5 pr-11 rounded-xl border border-[#DCE0DE] bg-white text-sm text-[#141917] placeholder:text-[#9AA39F] focus:border-[#1E4638] focus:ring-2 focus:ring-[#1E4638]/15 focus:outline-none transition"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#68706C] hover:text-[#141917] transition cursor-pointer"
                            >
                                <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            </button>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-[#5B635F] cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="rounded border-[#C8CECB] text-[#1E4638] focus:ring-[#1E4638]">
                        <span>Ingat sesi saya di perangkat ini</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full h-11 px-4 rounded-xl bg-[#141B18] hover:bg-[#1E4638] text-white text-sm font-semibold transition active:scale-[0.99] shadow-sm cursor-pointer"
                        x-text="roleTab === 'owner' ? 'Masuk Dashboard Owner' : 'Masuk Dashboard Admin'"
                    >
                        Masuk Dashboard
                    </button>
                </form>

                {{-- Divider + Tautan Kembali --}}
                <div class="relative flex items-center py-0.5">
                    <div class="flex-grow border-t border-[#ECEAE3]"></div>
                    <span class="px-3 text-[11px] font-medium text-[#8E9692] uppercase tracking-wider">atau</span>
                    <div class="flex-grow border-t border-[#ECEAE3]"></div>
                </div>

                <a
                    href="{{ route('home') }}"
                    class="w-full h-11 px-4 rounded-xl border border-[#DCE0DE] bg-white hover:bg-[#F7F6F2] text-[#141917] text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-2 transition"
                >
                    <span>&larr;</span>
                    <span>Kembali ke Halaman Publik Villa Dieng</span>
                </a>
            </div>

            <div class="text-center text-[11px] text-[#838C88]">
                Khusus pengelola resmi &middot; Seluruh aktivitas login &amp; akses KTP tercatat otomatis.
            </div>
        </section>

        {{-- Kolom Kanan: Foto Villa Dieng + Glass Testimonial Card --}}
        <section
            class="hidden lg:flex lg:col-span-6 relative min-h-[540px] rounded-[22px] overflow-hidden bg-[#101C18] flex-col justify-end p-6"
            x-data="{
                idx: 0,
                quotes: [
                    {
                        text: '“Seluruh jadwal booking, kunci tanggal otomatis, hingga arsip KTP tamu kini terpantau rapi dari satu dashboard tanpa risiko bentrok.”',
                        author: 'Operasional Villa Dieng',
                        role: 'Manajemen 13 Unit Privat · Dataran Tinggi Dieng'
                    },
                    {
                        text: '“Villanya bersih, air hangat lancar banget untuk udara Dieng yang dingin, dan view pagi dari balkon luar biasa.”',
                        author: 'Andi Pratama',
                        role: 'Tamu Terverifikasi · Villa Edelweiss Dieng'
                    },
                    {
                        text: '“Muat untuk keluarga besar kami 10 orang, ruang tengahnya nyaman sekali untuk kumpul malam sambil BBQ.”',
                        author: 'Budi Santoso',
                        role: 'Tamu Terverifikasi · Villa Arjuna Panorama'
                    }
                ],
                prev() { this.idx = (this.idx - 1 + this.quotes.length) % this.quotes.length; },
                next() { this.idx = (this.idx + 1) % this.quotes.length; }
            }"
        >
            @if ($loginPhoto)
                <img
                    src="{{ $loginPhoto }}"
                    alt="Suasana hangat Villa Dieng saat senja"
                    loading="eager"
                    class="absolute inset-0 w-full h-full object-cover object-center"
                >
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-[#0A1410]/80 via-[#0E1B16]/15 to-transparent"></div>

            {{-- Translucent Frosted Quote Card --}}
            <div class="relative z-10 rounded-2xl bg-[#101B16]/50 backdrop-blur-md border border-white/20 p-6 text-white space-y-5 shadow-lg">
                <p class="text-[15px] leading-relaxed text-white/95 font-normal min-h-[72px]" x-text="quotes[idx].text"></p>
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <div class="text-base font-bold text-white leading-tight" x-text="quotes[idx].author"></div>
                        <div class="text-xs text-white/75 mt-1" x-text="quotes[idx].role"></div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="prev()"
                            aria-label="Kutipan sebelumnya"
                            class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/25 border border-white/20 flex items-center justify-center text-white transition cursor-pointer"
                        >
                            &larr;
                        </button>
                        <button
                            type="button"
                            @click="next()"
                            aria-label="Kutipan berikutnya"
                            class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/25 border border-white/20 flex items-center justify-center text-white transition cursor-pointer"
                        >
                            &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
