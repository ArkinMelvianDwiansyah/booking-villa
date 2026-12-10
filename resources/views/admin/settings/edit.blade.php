@extends('layouts.admin')

@section('title', 'Pengaturan Situs (Khusus Owner)')

@section('content')
@php
    $rawBanks = $settings['bank_accounts'] ?? [];
    $banksList = is_array($rawBanks) ? $rawBanks : (json_decode((string) $rawBanks, true) ?: []);
    $oldBanks = old('bank_accounts');
    if (is_array($oldBanks)) {
        $banksList = array_values($oldBanks);
    }

    $darkLogoUrl = !empty($settings['site_logo_dark_path'])
        ? asset('storage/' . ltrim((string) $settings['site_logo_dark_path'], '/'))
        : asset('images/brand/logo-villa-dieng-dark.webp');
    $lightLogoUrl = !empty($settings['site_logo_light_path'])
        ? asset('storage/' . ltrim((string) $settings['site_logo_light_path'], '/'))
        : asset('images/brand/logo-villa-dieng-light.webp');
    $faviconUrl = !empty($settings['site_favicon_path'])
        ? asset('storage/' . ltrim((string) $settings['site_favicon_path'], '/'))
        : asset('favicon.png');

    $settingsJsConfig = [
        'banks' => $banksList,
        'darkPreview' => $darkLogoUrl,
        'lightPreview' => $lightLogoUrl,
        'faviconPreview' => $faviconUrl,
    ];
    $mapJsConfig = [
        'lat' => old('site_latitude', $settings['site_latitude'] ?? ''),
        'lng' => old('site_longitude', $settings['site_longitude'] ?? ''),
        'address' => old('site_address', $settings['site_address'] ?? ''),
    ];
@endphp

<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8763E]">Konfigurasi Owner</p>
            <h1 class="font-serif text-2xl font-bold text-[#16231D]">Pengaturan Situs &amp; Kebijakan</h1>
            <p class="text-xs text-[#6B705C] mt-0.5">Kelola identitas visual (logo hitam &amp; putih), rekening transfer, titik peta, sosmed, aturan DP, dan template WhatsApp.</p>
        </div>

        <form action="{{ route('admin.settings.test-telegram') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-full bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold cursor-pointer transition shadow-xs">
                Kirim Pesan Tes Telegram
            </button>
        </form>
    </div>

    <form
        action="{{ route('admin.settings.update') }}"
        method="POST"
        enctype="multipart/form-data"
        x-data="adminSettingsForm({{ \Illuminate\Support\Js::from($settingsJsConfig) }})"
        class="space-y-6"
    >
        @csrf
        @method('PUT')

        {{-- 1. Identitas Situs & Logo (Hitam, Putih & Favicon) --}}
        <section data-tour="settings-brand" class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-5">
            <div>
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Identitas Situs &amp; Brand Logo</h2>
                <p class="text-xs text-[#6B705C]">Sesuaikan logo versi latar terang (gelap/hitam), versi latar gelap (terang/putih), serta ikon tab browser.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Nama Situs *</label>
                    <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">No. WhatsApp Bisnis Global *</label>
                    <input type="text" name="wa_global" value="{{ old('wa_global', $settings['wa_global']) }}" required class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Tagline Situs</label>
                <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline']) }}" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
            </div>

            {{-- 3 Kartu Upload Logo Hitam, Logo Putih & Favicon --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-[#EFE8DA]">
                {{-- Logo Hitam / Gelap --}}
                <div class="rounded-2xl border border-[#E3DCCE] p-4 bg-[#FAF8F4] space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#16231D]">Logo Gelap / Hitam</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-white border border-[#D8CEBC] text-[#6B705C]">Untuk latar terang</span>
                        </div>
                        <div class="h-24 rounded-xl bg-white border border-[#E5DEC9] flex items-center justify-center p-3">
                            <img :src="darkPreview" alt="Preview Logo Gelap" class="max-h-16 w-auto object-contain">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[#D8CEBC] bg-white px-2.5 py-1.5">
                            <span class="text-[11px] text-[#5C6B63] truncate" x-text="darkFileName || 'Menggunakan logo saat ini'"></span>
                            <label class="px-3 py-1 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-[11px] font-semibold cursor-pointer shrink-0 transition">
                                Pilih File
                                <input type="file" name="logo_dark" accept="image/png,image/jpeg,image/webp" @change="previewImage($event, 'dark')" class="sr-only">
                            </label>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-[#6B705C] cursor-pointer">
                            <input type="checkbox" name="reset_logo_dark" value="1" x-model="resetDark" class="rounded border-[#D8CEBC]">
                            Kembalikan logo bawaan
                        </label>
                    </div>
                </div>

                {{-- Logo Putih / Terang --}}
                <div class="rounded-2xl border border-[#E3DCCE] p-4 bg-[#FAF8F4] space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#16231D]">Logo Terang / Putih</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#172A22] text-[#F6E4C5]">Untuk latar gelap</span>
                        </div>
                        <div class="h-24 rounded-xl bg-[#172A22] border border-[#244035] flex items-center justify-center p-3">
                            <img :src="lightPreview" alt="Preview Logo Terang" class="max-h-16 w-auto object-contain">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[#D8CEBC] bg-white px-2.5 py-1.5">
                            <span class="text-[11px] text-[#5C6B63] truncate" x-text="lightFileName || 'Menggunakan logo saat ini'"></span>
                            <label class="px-3 py-1 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-[11px] font-semibold cursor-pointer shrink-0 transition">
                                Pilih File
                                <input type="file" name="logo_light" accept="image/png,image/jpeg,image/webp" @change="previewImage($event, 'light')" class="sr-only">
                            </label>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-[#6B705C] cursor-pointer">
                            <input type="checkbox" name="reset_logo_light" value="1" x-model="resetLight" class="rounded border-[#D8CEBC]">
                            Kembalikan logo bawaan
                        </label>
                    </div>
                </div>

                {{-- Ikon / Favicon --}}
                <div class="rounded-2xl border border-[#E3DCCE] p-4 bg-[#FAF8F4] space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#16231D]">Ikon Situs (Favicon)</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-white border border-[#D8CEBC] text-[#6B705C]">Tab Browser</span>
                        </div>
                        <div class="h-24 rounded-xl bg-white border border-[#E5DEC9] flex items-center justify-center gap-3 p-3">
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#F4F1EA] border border-[#E5DEC9]">
                                <img :src="faviconPreview" alt="Preview Favicon" class="w-7 h-7 rounded object-contain">
                                <span class="text-[11px] font-semibold text-[#16231D]">Tab Website</span>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[#D8CEBC] bg-white px-2.5 py-1.5">
                            <span class="text-[11px] text-[#5C6B63] truncate" x-text="faviconFileName || 'Menggunakan ikon saat ini'"></span>
                            <label class="px-3 py-1 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-[11px] font-semibold cursor-pointer shrink-0 transition">
                                Pilih File
                                <input type="file" name="favicon" accept="image/png,image/jpeg,image/webp" @change="previewImage($event, 'favicon')" class="sr-only">
                            </label>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-[#6B705C] cursor-pointer">
                            <input type="checkbox" name="reset_favicon" value="1" x-model="resetFavicon" class="rounded border-[#D8CEBC]">
                            Kembalikan ikon bawaan
                        </label>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Daftar Rekening Transfer Bank (Repeater) --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Rekening Pembayaran Tamu</h2>
                    <p class="text-xs text-[#6B705C]">Tambah satu atau lebih rekening transfer yang tampil di instruksi pembayaran DP &amp; pelunasan.</p>
                </div>
                <button
                    type="button"
                    @click="addBankRow()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer"
                >
                    <span>+ Tambah Rekening</span>
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(row, index) in banks" :key="index">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] p-3.5">
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Nama Bank / E-Wallet</label>
                            <input type="text" :name="`bank_accounts[${index}][bank]`" x-model="row.bank" placeholder="cth. BCA / BRI / Mandiri" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Nomor Rekening</label>
                            <input type="text" :name="`bank_accounts[${index}][number]`" x-model="row.number" placeholder="cth. 1234567890" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm tabular-nums">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Atas Nama</label>
                            <input type="text" :name="`bank_accounts[${index}][holder]`" x-model="row.holder" placeholder="cth. Pengelola Villa Dieng" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm">
                        </div>
                        <div class="sm:col-span-1 flex justify-end">
                            <button
                                type="button"
                                @click="removeBankRow(index)"
                                title="Hapus rekening"
                                class="h-[38px] px-3 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition cursor-pointer"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- 3. Alamat & Pemilih Titik Peta (Maps) --}}
        <section
            class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4"
            x-data="adminMapPicker({{ \Illuminate\Support\Js::from($mapJsConfig) }})"
        >
            <div>
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Alamat Kawasan &amp; Titik Koordinat Peta</h2>
                <p class="text-xs text-[#6B705C]">Klik langsung pada peta atau cari nama area untuk menempatkan pin lokasi resmi halaman Kontak.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Alamat Kawasan Tampil di Publik</label>
                <input type="text" name="site_address" value="{{ old('site_address', $settings['site_address']) }}" @input="searchQuery = $event.target.value" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="searchQuery" @keydown.enter.prevent="searchLocation()" placeholder="Cari alamat atau desa di Dieng (cth. Dieng Wetan, Kejajar)" class="flex-1 min-w-[220px] min-h-[38px] px-3.5 rounded-xl border border-[#D8CEBC] text-xs bg-[#FAF8F4]">
                <button type="button" @click="searchLocation()" :disabled="searching" class="px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold cursor-pointer disabled:opacity-50">
                    <span x-text="searching ? 'Mencari...' : 'Cari di Peta'"></span>
                </button>
                <button type="button" @click="useDiengDefault()" class="px-3.5 py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#4A5043] cursor-pointer">
                    Titik Default Dieng
                </button>
                <button type="button" x-show="lat !== ''" @click="clearPin()" class="px-3.5 py-2 rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700 cursor-pointer">
                    Hapus Pin
                </button>
            </div>

            <div x-show="searchError" x-cloak class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs text-amber-900" x-text="searchError"></div>

            <div x-ref="mapCanvas" class="w-full h-72 rounded-2xl border border-[#D8CEBC] z-10 overflow-hidden bg-[#ECE6D9]"></div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Latitude</label>
                    <input type="text" name="site_latitude" x-model="lat" @change="syncFromInputs()" placeholder="-7.204400" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-mono tabular-nums bg-[#FAF8F4]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Longitude</label>
                    <input type="text" name="site_longitude" x-model="lng" @change="syncFromInputs()" placeholder="109.914500" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-mono tabular-nums bg-[#FAF8F4]">
                </div>
                <div>
                    <template x-if="mapsPreviewUrl">
                        <a :href="mapsPreviewUrl" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center min-h-[38px] px-4 rounded-xl bg-[#FAF2E3] border border-[#DFC79A] text-xs font-semibold text-[#7A5311] hover:bg-[#F3E2C4] transition">
                            Cek Titik di Google Maps &nearr;
                        </a>
                    </template>
                    <template x-if="!mapsPreviewUrl">
                        <div class="text-[11px] text-[#6B705C] py-2">Klik peta untuk mengisi koordinat titik.</div>
                    </template>
                </div>
            </div>
        </section>

        {{-- 4. Media Sosial Resmi --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <div>
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Tautan Media Sosial</h2>
                <p class="text-xs text-[#6B705C]">Tautan yang diisi akan tampil otomatis sebagai ikon media sosial di footer situs dan halaman Kontak.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Instagram (URL)</label>
                    <input type="url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url']) }}" placeholder="https://instagram.com/..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Facebook (URL)</label>
                    <input type="url" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}" placeholder="https://facebook.com/..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">X / Twitter (URL)</label>
                    <input type="url" name="x_url" value="{{ old('x_url', $settings['x_url'] ?? '') }}" placeholder="https://x.com/..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">TikTok (URL)</label>
                    <input type="url" name="tiktok_url" value="{{ old('tiktok_url', $settings['tiktok_url'] ?? '') }}" placeholder="https://tiktok.com/@..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">YouTube (URL)</label>
                    <input type="url" name="youtube_url" value="{{ old('youtube_url', $settings['youtube_url'] ?? '') }}" placeholder="https://youtube.com/@..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
            </div>
        </section>

        {{-- 5. Aturan Keuangan, DP & Batas H-7 --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <h2 class="font-serif text-lg font-bold text-[#16231D]">Aturan Keuangan, DP &amp; Batas H-7</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Biaya Admin Default (Rp)</label>
                    <input type="number" name="biaya_admin_default" min="0" value="{{ old('biaya_admin_default', $settings['biaya_admin_default']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Mode DP</label>
                    <select name="dp_mode" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm">
                        <option value="persen" @selected(old('dp_mode', $settings['dp_mode']) === 'persen')>Persen (%)</option>
                        <option value="nominal" @selected(old('dp_mode', $settings['dp_mode']) === 'nominal')>Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Nilai DP</label>
                    <input type="number" name="dp_value" min="0" value="{{ old('dp_value', $settings['dp_value']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Prefix Kode Default</label>
                    <input type="text" name="kode_prefix_default" value="{{ old('kode_prefix_default', $settings['kode_prefix_default']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm uppercase">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Batas Pelunasan (H-?)</label>
                    <input type="number" name="batas_pelunasan_hari" min="1" value="{{ old('batas_pelunasan_hari', $settings['batas_pelunasan_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Batas Reschedule (H-?)</label>
                    <input type="number" name="batas_reschedule_hari" min="1" value="{{ old('batas_reschedule_hari', $settings['batas_reschedule_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Batas Batal Refund (H-?)</label>
                    <input type="number" name="batas_batal_hari" min="1" value="{{ old('batas_batal_hari', $settings['batas_batal_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
            </div>
        </section>

        {{-- 6. Notifikasi Telegram & Tracking --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <h2 class="font-serif text-lg font-bold text-[#16231D]">Notifikasi Telegram Bot &amp; Pelacakan Iklan</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <span class="block text-xs font-semibold text-[#4A5043] mb-1">Status Pengiriman Bot</span>
                    <label class="flex items-center gap-2.5 min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#F5F0E6] text-sm font-medium text-[#16231D] cursor-pointer transition">
                        <input type="checkbox" name="telegram_enabled" value="1" @checked(old('telegram_enabled', $settings['telegram_enabled']) === '1') class="rounded border-[#CBBFA8] text-[#172A22]">
                        <span>Aktifkan Notifikasi Telegram</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Bot Token {{ $hasTelegramToken ? '(tersimpan terenkripsi — kosongkan jika tetap)' : '' }}</label>
                    <input type="password" name="telegram_bot_token" placeholder="123456:ABC-DEF..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Chat ID Admin / Grup</label>
                    <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $settings['telegram_chat_id']) }}" placeholder="Contoh: -1001234567890" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#EFE8DA]">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">Meta Pixel ID (opsional)</label>
                    <input type="text" name="meta_pixel_id" value="{{ old('meta_pixel_id', $settings['meta_pixel_id']) }}" placeholder="Contoh: 123456789012345" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1">GA4 Measurement ID (opsional)</label>
                    <input type="text" name="ga4_measurement_id" value="{{ old('ga4_measurement_id', $settings['ga4_measurement_id']) }}" placeholder="Contoh: G-XXXXXXXXXX" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
            </div>
        </section>

        {{-- 7. Kebijakan --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <h2 class="font-serif text-lg font-bold text-[#16231D]">Teks Legal &amp; Kebijakan (Format Markdown Aman)</h2>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1">Syarat &amp; Ketentuan Booking</label>
                <textarea name="kebijakan_booking_md" rows="5" class="w-full px-3 py-2 rounded-xl border border-[#D8CEBC] text-xs font-mono">{{ old('kebijakan_booking_md', $settings['kebijakan_booking_md']) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1">Kebijakan Privasi &amp; Penyimpanan Data KTP (UU PDP)</label>
                <textarea name="kebijakan_privasi_md" rows="5" class="w-full px-3 py-2 rounded-xl border border-[#D8CEBC] text-xs font-mono">{{ old('kebijakan_privasi_md', $settings['kebijakan_privasi_md']) }}</textarea>
            </div>
        </section>

        {{-- 8. Template WhatsApp --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-6 shadow-xs space-y-4">
            <h2 class="font-serif text-lg font-bold text-[#16231D]">Template Pesan WhatsApp (Tamu &amp; Admin B1&ndash;B12)</h2>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1">Template A (Tamu &rarr; Admin)</label>
                <textarea name="wa_template_guest" rows="5" required class="w-full px-3 py-2 rounded-xl border border-[#D8CEBC] text-xs font-mono">{{ old('wa_template_guest', $settings['wa_template_guest']) }}</textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach (range(1, 12) as $num)
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1">Template B{{ $num }}</label>
                        <textarea name="wa_template_b{{ $num }}" rows="4" required class="w-full px-3 py-2 rounded-xl border border-[#D8CEBC] text-xs font-mono">{{ old("wa_template_b{$num}", $settings["wa_template_b{$num}"]) }}</textarea>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="px-7 py-3 min-h-[44px] rounded-full bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold shadow-sm cursor-pointer transition">
                Simpan Semua Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
