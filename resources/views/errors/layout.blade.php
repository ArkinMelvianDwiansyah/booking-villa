@php
    $code = (string) ($code ?? '404');
    $label = (string) ($label ?? 'Halaman Tidak Ditemukan');
    $title = (string) ($title ?? 'Halaman yang Anda cari tidak tersedia');
    $description = (string) ($description ?? 'Tautan mungkin sudah berubah, dihapus, atau alamat yang diketik kurang tepat.');
    $hint = $hint ?? null;
    $showReload = (bool) ($showReload ?? false);
    $showLogin = (bool) ($showLogin ?? false);
    $isAdminPath = false;
    try {
        $isAdminPath = request()->is('admin') || request()->is('admin/*');
    } catch (\Throwable) {
        $isAdminPath = false;
    }

    $homeUrl = '/';
    $catalogUrl = '/villa';
    $contactUrl = '/kontak';
    $aboutUrl = '/tentang';
    $adminUrl = '/admin';
    $loginUrl = '/admin/login';
    $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ $site['favicon_url'] ?? '/favicon.png' }}">
    <title>{{ $code }} — {{ $label }} | Villa Dieng Pilihan</title>
    @if($hasViteManifest)
        @vite(['resources/css/app.css'])
    @endif
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #F7F6F2;
            color: #141917;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#F7F6F2] text-[#141917] antialiased selection:bg-[#EAF2EE] selection:text-[#1E4638]">
    {{-- Header minimal --}}
    <header class="w-full border-b border-[#E7E5DE] bg-white/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 md:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 min-h-[44px]">
                <x-brand-logo variant="solid" size="md" />
                <span class="flex flex-col leading-tight">
                    <span class="font-bold text-[15px] sm:text-base tracking-tight text-[#141917]">Villa Dieng Pilihan</span>
                    <span class="text-[11px] font-medium text-[#68706C]">Dieng, Jawa Tengah</span>
                </span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                @if($isAdminPath)
                    <a href="{{ $adminUrl }}" class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-xs sm:text-sm font-semibold transition">
                        Dashboard Admin
                    </a>
                @else
                    <a href="{{ $catalogUrl }}" class="hidden sm:inline-flex items-center px-3.5 py-2 min-h-[40px] text-sm font-medium text-[#3F4643] hover:text-[#141917] transition">
                        Katalog Villa
                    </a>
                    <a href="{{ $homeUrl }}" class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-xs sm:text-sm font-semibold transition">
                        Ke Beranda
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Konten Utama Error --}}
    <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-10 md:py-16">
        <div class="w-full max-w-5xl rounded-[28px] overflow-hidden bg-white border border-[#E7E5DE] shadow-sm grid grid-cols-1 lg:grid-cols-12">
            {{-- Panel Kiri: Pesan & Aksi --}}
            <div class="lg:col-span-7 p-7 sm:p-10 lg:p-12 flex flex-col justify-between gap-8">
                <div class="space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EAF2EE] text-[#1E4638] text-xs font-semibold tracking-wide uppercase">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E4638]"></span>
                        Error {{ $code }} &middot; {{ $label }}
                    </div>

                    <div class="space-y-3">
                        <div class="text-6xl sm:text-7xl font-bold tracking-tight text-[#1E4638] leading-none tabular-nums">
                            {{ $code }}
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#141917] leading-snug">
                            {{ $title }}
                        </h1>
                        <p class="text-sm sm:text-[15px] text-[#5B635F] leading-relaxed max-w-xl">
                            {{ $description }}
                        </p>
                    </div>

                    @if($hint)
                        <div class="rounded-2xl bg-[#F7F6F2] border border-[#E7E5DE] px-4 py-3.5 text-xs sm:text-sm text-[#3F4643] leading-relaxed">
                            {{ $hint }}
                        </div>
                    @endif
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @if($showReload)
                        <button
                            type="button"
                            onclick="window.location.reload()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 0 0 4.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 0 1-15.357-2m15.357 2H15"/>
                            </svg>
                            Muat Ulang Halaman
                        </button>
                    @elseif($showLogin)
                        <a href="{{ $loginUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition">
                            Masuk ke Dashboard
                        </a>
                    @elseif($isAdminPath)
                        <a href="{{ $adminUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition">
                            Kembali ke Dashboard Admin
                        </a>
                    @else
                        <a href="{{ $homeUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full bg-[#1E4638] hover:bg-[#153328] text-white text-sm font-semibold transition">
                            Kembali ke Beranda
                        </a>
                    @endif

                    @if(! $isAdminPath)
                        <a href="{{ $catalogUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full border border-[#D7D4CB] bg-white hover:bg-[#F7F6F2] text-[#141917] text-sm font-semibold transition">
                            Lihat Katalog Villa
                        </a>
                    @else
                        <a href="{{ $homeUrl }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-full border border-[#D7D4CB] bg-white hover:bg-[#F7F6F2] text-[#141917] text-sm font-semibold transition">
                            Buka Beranda Publik
                        </a>
                    @endif

                    <button
                        type="button"
                        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ $homeUrl }}'; }"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-3 min-h-[44px] rounded-full text-sm font-medium text-[#5B635F] hover:text-[#141917] transition cursor-pointer"
                    >
                        &larr; Halaman Sebelumnya
                    </button>
                </div>
            </div>

            {{-- Panel Kanan: Atmosfer Dieng & Tautan Cepat --}}
            <div class="lg:col-span-5 relative bg-[#101C18] text-white p-7 sm:p-10 flex flex-col justify-between gap-8 overflow-hidden">
                <img
                    src="/images/resort/hero-dieng.webp"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 w-full h-full object-cover opacity-25 pointer-events-none select-none"
                    onerror="this.style.display='none'"
                >
                <div class="absolute inset-0 bg-gradient-to-b from-[#0E1915]/80 via-[#101C18]/75 to-[#0B1411]/95 pointer-events-none"></div>

                <div class="relative z-10 space-y-5">
                    <div class="flex items-center gap-3">
                        <x-brand-logo variant="light" size="md" />
                        <div>
                            <div class="text-xs uppercase tracking-[0.14em] text-[#E6B667] font-semibold">Navigasi Cepat</div>
                            <div class="text-sm font-semibold text-white">Villa Dieng Pilihan</div>
                        </div>
                    </div>

                    <p class="text-xs sm:text-sm text-[#B8C4BE] leading-relaxed">
                        Butuh cek ketersediaan villa, tarif harian, atau bantuan reservasi? Pilih salah satu halaman di bawah ini.
                    </p>

                    <nav aria-label="Tautan bantuan" class="grid grid-cols-1 gap-2 pt-1">
                        <a href="{{ $homeUrl }}" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-white/8 hover:bg-white/14 border border-white/10 text-sm text-white transition">
                            <span>Beranda Utama</span>
                            <span class="text-[#E6B667]" aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $catalogUrl }}" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-white/8 hover:bg-white/14 border border-white/10 text-sm text-white transition">
                            <span>Katalog &amp; Kalender Villa</span>
                            <span class="text-[#E6B667]" aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $aboutUrl }}" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-white/8 hover:bg-white/14 border border-white/10 text-sm text-white transition">
                            <span>Tentang &amp; Lokasi Dieng</span>
                            <span class="text-[#E6B667]" aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $contactUrl }}" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-white/8 hover:bg-white/14 border border-white/10 text-sm text-white transition">
                            <span>Hubungi Pengelola</span>
                            <span class="text-[#E6B667]" aria-hidden="true">&rarr;</span>
                        </a>
                    </nav>
                </div>

                <div class="relative z-10 pt-5 border-t border-white/12 text-xs text-[#9AA6A0] space-y-1">
                    <div class="font-medium text-white/90">Check-in 14.00 WIB &middot; Check-out 12.00 WIB</div>
                    <div>Kawasan Wisata Dataran Tinggi Dieng, Wonosobo, Jawa Tengah</div>
                </div>
            </div>
        </div>
    </main>

    {{-- Footer Ringkas --}}
    <footer class="w-full py-5 px-4 sm:px-6 text-center text-xs text-[#68706C]">
        &copy; {{ date('Y') }} Villa Dieng Pilihan &middot; Semua waktu menggunakan WIB (Asia/Jakarta)
    </footer>
</body>
</html>
