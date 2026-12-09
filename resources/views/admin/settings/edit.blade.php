@extends('layouts.admin')

@section('title', 'Pengaturan Situs (Khusus Owner)')

@section('content')
@php
    $banksList = json_decode((string) ($settings['bank_accounts'] ?? '[]'), true) ?: [];
    $banksRaw = collect($banksList)->map(fn ($b) => ($b['bank'] ?? '') . '|' . ($b['number'] ?? '') . '|' . ($b['holder'] ?? ''))->implode("\n");
@endphp

<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Pengaturan Situs &amp; Kebijakan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Hanya dapat diakses oleh peran Owner.</p>
        </div>

        <form action="{{ route('admin.settings.test-telegram') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                Kirim Pesan Tes Telegram
            </button>
        </form>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6">
        @csrf @method('PUT')

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Identitas, Kontak &amp; Rekening</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Situs *</label>
                    <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">No. WhatsApp Bisnis Global *</label>
                    <input type="text" name="wa_global" value="{{ old('wa_global', $settings['wa_global']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Tagline</label>
                    <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline']) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">URL Instagram</label>
                    <input type="url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url']) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Alamat Kawasan</label>
                <input type="text" name="site_address" value="{{ old('site_address', $settings['site_address']) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Rekening Pembayaran (1 rekening per baris: BANK|NOMOR|ATAS_NAMA)</label>
                <textarea name="bank_accounts_raw" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">{{ old('bank_accounts_raw', $banksRaw) }}</textarea>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Aturan Keuangan, DP &amp; Batas H-7</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Biaya Admin Default (Rp)</label>
                    <input type="number" name="biaya_admin_default" min="0" value="{{ old('biaya_admin_default', $settings['biaya_admin_default']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Mode DP</label>
                    <select name="dp_mode" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 bg-white text-sm">
                        <option value="persen" @selected(old('dp_mode', $settings['dp_mode']) === 'persen')>Persen (%)</option>
                        <option value="nominal" @selected(old('dp_mode', $settings['dp_mode']) === 'nominal')>Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Nilai DP</label>
                    <input type="number" name="dp_value" min="0" value="{{ old('dp_value', $settings['dp_value']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Prefix Kode Default</label>
                    <input type="text" name="kode_prefix_default" value="{{ old('kode_prefix_default', $settings['kode_prefix_default']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm uppercase">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Batas Pelunasan (H-?)</label>
                    <input type="number" name="batas_pelunasan_hari" min="1" value="{{ old('batas_pelunasan_hari', $settings['batas_pelunasan_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Batas Reschedule (H-?)</label>
                    <input type="number" name="batas_reschedule_hari" min="1" value="{{ old('batas_reschedule_hari', $settings['batas_reschedule_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Batas Batal Refund (H-?)</label>
                    <input type="number" name="batas_batal_hari" min="1" value="{{ old('batas_batal_hari', $settings['batas_batal_hari']) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Notifikasi Telegram Bot &amp; Pelacakan Iklan</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
                <label class="inline-flex items-center gap-2 text-sm font-medium pt-4">
                    <input type="checkbox" name="telegram_enabled" value="1" @checked(old('telegram_enabled', $settings['telegram_enabled']) === '1')>
                    <span>Aktifkan Notifikasi Telegram</span>
                </label>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Bot Token {{ $hasTelegramToken ? '(sudah tersimpan terenkripsi — kosongkan jika tidak diubah)' : '' }}</label>
                    <input type="password" name="telegram_bot_token" placeholder="123456:ABC-DEF..." class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Chat ID Admin / Grup</label>
                    <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $settings['telegram_chat_id']) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Meta Pixel ID (opsional)</label>
                    <input type="text" name="meta_pixel_id" value="{{ old('meta_pixel_id', $settings['meta_pixel_id']) }}" placeholder="Contoh: 123456789012345" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">GA4 Measurement ID (opsional)</label>
                    <input type="text" name="ga4_measurement_id" value="{{ old('ga4_measurement_id', $settings['ga4_measurement_id']) }}" placeholder="Contoh: G-XXXXXXXXXX" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Teks Legal &amp; Kebijakan (Format Markdown Aman)</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Syarat &amp; Ketentuan Booking</label>
                <textarea name="kebijakan_booking_md" rows="5" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">{{ old('kebijakan_booking_md', $settings['kebijakan_booking_md']) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Kebijakan Privasi &amp; Penyimpanan Data KTP (UU PDP)</label>
                <textarea name="kebijakan_privasi_md" rows="5" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">{{ old('kebijakan_privasi_md', $settings['kebijakan_privasi_md']) }}</textarea>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Template Pesan WhatsApp (Tamu &amp; Admin B1–B12)</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Template A (Tamu &rarr; Admin)</label>
                <textarea name="wa_template_guest" rows="5" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">{{ old('wa_template_guest', $settings['wa_template_guest']) }}</textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach (range(1, 12) as $num)
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Template B{{ $num }}</label>
                        <textarea name="wa_template_b{{ $num }}" rows="4" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">{{ old("wa_template_b{$num}", $settings["wa_template_b{$num}"]) }}</textarea>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold shadow-sm">
                Simpan Semua Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
