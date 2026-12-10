@extends('layouts.admin')

@section('title', 'Buat Booking Manual')

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8763E]">Operasional Pemesanan</p>
            <h1 class="font-serif text-2xl font-bold text-[#16231D]">Buat Booking Manual</h1>
            <p class="text-xs text-[#6B705C]">Pilih unit dan rentang tanggal dari kalender agar bebas bentrok blokir maupun booking lain.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.calendar.index') }}" class="px-3.5 py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#16231D] transition">Kalender Villa</a>
            <a href="{{ route('admin.bookings.index') }}" class="px-3.5 py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#4A5043] transition">&larr; Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 space-y-1">
            @foreach ($errors->all() as $error)
                <p>&bull; {{ $error }}</p>
            @endforeach
        </div>
    @endif

    @php
        $manualConfig = [
            'villas' => $villasPayload,
            'initialVillaId' => $initialVillaId,
            'initialCalendar' => $initialCalendar,
            'defaultAdminFee' => $defaultAdminFee,
            'dpMode' => $dpMode,
            'dpValue' => $dpValue,
            'today' => $today,
            'oldCheckin' => old('checkin_date', ''),
            'oldCheckout' => old('checkout_date', ''),
            'oldTamu' => old('jumlah_tamu', ''),
            'oldExtraFee' => old('biaya_tambahan', 0),
            'oldAdminFee' => old('biaya_admin', $defaultAdminFee),
            'oldDpNominal' => old('dp_paid_nominal', ''),
            'oldConfirmDp' => old('confirm_dp', '1') ? true : false,
        ];
    @endphp

    <form
        action="{{ route('admin.bookings.store') }}"
        method="POST"
        x-data="adminManualBooking({{ \Illuminate\Support\Js::from($manualConfig) }})"
        class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start"
    >
        @csrf

        {{-- KOLOM KIRI: Unit Villa + Kalender Interaktif + Tanggal & Tamu --}}
        <div class="lg:col-span-7 space-y-5">
            {{-- 1. Pilih Villa & Informasi Spesifikasi Villa --}}
            <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Unit Villa *</label>
                        <select name="villa_id" x-model="villaId" @change="onVillaChange()" required class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2.5 text-sm font-medium bg-[#FAF8F4] focus:bg-white focus:border-[#172A22]">
                            @foreach ($villas as $v)
                                <option value="{{ $v->id }}">{{ $v->nama }} (Maks. {{ $v->kapasitas_tamu }} tamu)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Sumber Booking *</label>
                        <select name="sumber" required class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2.5 text-sm bg-white focus:border-[#172A22]">
                            <option value="wa" @selected(old('sumber') === 'wa')>Chat WhatsApp Langsung</option>
                            <option value="manual" @selected(old('sumber') === 'manual')>Telepon / Walk-in / Manual</option>
                        </select>
                    </div>
                </div>

                {{-- Detail Spesifikasi & Tarif Unit Terpilih --}}
                <template x-if="selectedVilla">
                    <div class="rounded-2xl bg-[#F9F6F0] border border-[#E5DEC9] p-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div>
                            <p class="text-[11px] text-[#6B705C]">Kapasitas &amp; Ruang</p>
                            <p class="font-bold text-[#16231D] mt-0.5"><span x-text="selectedVilla.kapasitas_tamu"></span> Tamu Maks.</p>
                            <p class="text-[11px] text-[#6B705C]"><span x-text="selectedVilla.jumlah_kamar"></span> KT &bull; <span x-text="selectedVilla.jumlah_kamar_mandi"></span> KM</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#6B705C]">Tarif Weekday</p>
                            <p class="font-bold text-[#16231D] mt-0.5 tabular-nums" x-text="formatRp(selectedVilla.harga_weekday)"></p>
                            <p class="text-[11px] text-[#6B705C]">Min. <span x-text="selectedVilla.min_malam"></span> malam</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#6B705C]">Tarif Weekend</p>
                            <p class="font-bold text-[#A8763E] mt-0.5 tabular-nums" x-text="formatRp(selectedVilla.harga_weekend)"></p>
                            <p class="text-[11px] text-[#6B705C]">Jumat &amp; Sabtu</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#6B705C]">Jam &amp; Deposit</p>
                            <p class="font-semibold text-[#16231D] mt-0.5">CI <span x-text="selectedVilla.jam_checkin"></span> &bull; CO <span x-text="selectedVilla.jam_checkout"></span></p>
                            <p class="text-[11px] text-[#6B705C]" x-text="selectedVilla.deposit_nominal > 0 ? 'Dep. ' + formatRp(selectedVilla.deposit_nominal) : 'Tanpa deposit kunci'"></p>
                        </div>
                    </div>
                </template>
            </section>

            {{-- 2. Kalender Ketersediaan Interaktif (2 Bulan) --}}
            <section data-tour="manual-booking-calendar" class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-[#16231D]">Kalender Ketersediaan &amp; Tarif Harian</h2>
                        <p class="text-xs text-[#6B705C]">Klik tanggal check-in, lalu klik tanggal check-out. Tanggal diblokir / terisi tidak dapat dipilih.</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="shiftMonths(-1)" :disabled="monthOffset <= 0 || loadingCalendar" class="px-3 py-1.5 rounded-full border border-[#D8CEBC] text-xs font-semibold hover:bg-[#FAF6EE] disabled:opacity-40 cursor-pointer">&larr;</button>
                        <button type="button" @click="shiftMonths(1)" :disabled="monthOffset >= 12 || loadingCalendar" class="px-3 py-1.5 rounded-full border border-[#D8CEBC] text-xs font-semibold hover:bg-[#FAF6EE] disabled:opacity-40 cursor-pointer">&rarr;</button>
                        <button type="button" x-show="checkin || checkout" @click="clearDates()" class="px-3 py-1.5 rounded-full bg-[#F5EFE6] text-xs font-semibold text-[#6B705C] hover:text-[#16231D] cursor-pointer">Reset</button>
                    </div>
                </div>

                {{-- Alert Konflik / Aturan --}}
                <div x-show="quoteError" x-cloak class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-medium text-red-800 flex items-start gap-2.5">
                    <span class="shrink-0 mt-0.5 inline-flex w-4 h-4 items-center justify-center rounded-full bg-red-600 text-white text-[10px] font-bold">!</span>
                    <span x-text="quoteError"></span>
                </div>

                <div class="relative" :class="loadingCalendar ? 'opacity-60 pointer-events-none' : ''">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <template x-for="month in months" :key="month.month_key">
                            <div class="rounded-2xl border border-[#ECE4D4] bg-[#FDFBF7] p-3.5">
                                <p class="text-xs font-bold text-[#16231D] text-center mb-2.5" x-text="month.label"></p>
                                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase tracking-wider text-[#6B705C] mb-1.5">
                                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                                </div>
                                <div class="grid grid-cols-7 gap-1">
                                    <template x-for="blank in month.leading_blanks" :key="'b-' + month.month_key + '-' + blank">
                                        <div class="h-11"></div>
                                    </template>
                                    <template x-for="day in month.days" :key="day.date">
                                        <button
                                            type="button"
                                            @click="selectDay(day)"
                                            :title="day.date + ' — ' + formatRp(day.price) + (day.reason ? ' (' + day.reason + ')' : '')"
                                            :class="dayClass(day)"
                                            class="h-11 rounded-xl border text-center flex flex-col items-center justify-center leading-tight transition px-0.5 cursor-pointer"
                                        >
                                            <span class="text-[11px] font-bold tabular-nums" x-text="day.day"></span>
                                            <span class="text-[9px] tabular-nums opacity-85" x-show="day.reason !== 'past'" x-text="day.reason === 'blocked' ? 'BLOK' : (day.reason === 'booked' ? 'ISI' : day.price_short)"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Legenda --}}
                <div class="flex flex-wrap items-center gap-4 text-[11px] text-[#6B705C] pt-1">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-white border border-[#D8CEBC]"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#172A22]"></span> Check-in / Out</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-300"></span> Terisi (ISI)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-200 border border-slate-400"></span> Diblok Admin (BLOK)</span>
                </div>

                {{-- Input Tanggal & Jumlah Tamu --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[#EFE8DA]">
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Check-in (<span x-text="selectedVilla?.jam_checkin || '14:00'"></span> WIB) *</label>
                        <input type="date" name="checkin_date" x-model="checkin" @change="onDateInputChange()" required class="w-full rounded-xl border border-[#D8CEBC] px-3 py-2 text-sm tabular-nums bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Check-out (<span x-text="selectedVilla?.jam_checkout || '12:00'"></span> WIB) *</label>
                        <input type="date" name="checkout_date" x-model="checkout" @change="onDateInputChange()" required class="w-full rounded-xl border border-[#D8CEBC] px-3 py-2 text-sm tabular-nums bg-white">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-[#4A5043]">Jumlah Tamu *</label>
                            <button type="button" @click="clampTamuToCapacity()" class="text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">
                                Maks <span x-text="selectedVilla?.kapasitas_tamu || 1"></span> org
                            </button>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="jumlahTamu = Math.max(1, Number(jumlahTamu) - 1)" class="w-9 h-9 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#EFE8DA] text-sm font-bold cursor-pointer">-</button>
                            <input type="number" name="jumlah_tamu" x-model.number="jumlahTamu" min="1" max="100" required class="w-full text-center rounded-xl border border-[#D8CEBC] px-2 py-2 text-sm tabular-nums font-semibold">
                            <button type="button" @click="jumlahTamu = Math.min(100, Number(jumlahTamu) + 1)" class="w-9 h-9 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#EFE8DA] text-sm font-bold cursor-pointer">+</button>
                        </div>
                    </div>
                </div>

                {{-- Warning Kapasitas Tamu & Minimal Malam --}}
                <div x-show="isOverCapacity" x-cloak class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 space-y-2">
                    <p class="font-semibold">
                        Jumlah tamu (<span x-text="jumlahTamu"></span> orang) melebihi kapasitas standar villa (<span x-text="selectedVilla?.kapasitas_tamu"></span> orang).
                    </p>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="allowOverCapacity" class="rounded border-amber-400">
                            <span>Konfirmasi khusus: tetap izinkan tamu melebihi kapasitas (extra bed / kesepakatan WA)</span>
                        </label>
                        <button type="button" @click="clampTamuToCapacity()" class="px-3 py-1 rounded-full bg-amber-900 text-white font-semibold cursor-pointer">Sesuaikan ke Maks.</button>
                    </div>
                </div>

                <div x-show="belowMinMalam && !quoteError" x-cloak class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-900">
                    Minimal menginap standar untuk villa ini adalah <strong x-text="selectedVilla?.min_malam"></strong> malam.
                </div>
            </section>
        </div>

        {{-- KOLOM KANAN: Data Tamu, Biaya & Ringkasan Pembayaran --}}
        <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-6">
            {{-- 3. Identitas Tamu & Biaya Tambahan --}}
            <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Data Tamu &amp; Rincian Biaya</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Nama Lengkap Tamu *</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="cth. Budi Santoso" class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">No. WhatsApp Tamu *</label>
                        <input type="text" name="wa_number" value="{{ old('wa_number') }}" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Biaya Tambahan (Rp)</label>
                        <input type="number" name="biaya_tambahan" x-model.number="biayaTambahan" @input="onFeeChange()" min="0" class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Biaya Admin / Layanan (Rp)</label>
                        <input type="number" name="biaya_admin" x-model.number="biayaAdmin" @input="onFeeChange()" min="0" class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm tabular-nums">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Keterangan Biaya Tambahan</label>
                    <input type="text" name="catatan_biaya_tambahan" value="{{ old('catatan_biaya_tambahan') }}" placeholder="cth. 2 extra bed / alat BBQ paket lengkap" class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Catatan Tamu</label>
                        <textarea name="catatan_tamu" rows="2" placeholder="Permintaan khusus tamu..." class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm">{{ old('catatan_tamu') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Catatan Internal Admin</label>
                        <textarea name="catatan_internal" rows="2" placeholder="Catatan operasional pengelola..." class="w-full rounded-xl border border-[#D8CEBC] px-3.5 py-2 text-sm">{{ old('catatan_internal') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- 4. Kalkulator & Konfirmasi DP --}}
            <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Estimasi Tagihan &amp; DP</h2>
                    <span x-show="loadingQuote" x-cloak class="text-[11px] font-medium text-[#A8763E]">Menghitung...</span>
                </div>

                <template x-if="!quote">
                    <div class="rounded-2xl border border-dashed border-[#D8CEBC] bg-[#FAF8F4] px-4 py-5 text-center text-xs text-[#6B705C]">
                        Pilih tanggal check-in dan check-out pada kalender untuk melihat total harga dan nominal DP otomatis.
                    </div>
                </template>

                <template x-if="quote">
                    <div class="rounded-2xl bg-[#F9F6F0] border border-[#E5DEC9] p-4 space-y-2.5 text-xs">
                        <div class="flex justify-between items-center text-[#4A5043]">
                            <span>Sewa Villa (<strong x-text="quote.malam"></strong> malam)</span>
                            <span class="font-semibold text-[#16231D] tabular-nums" x-text="formatRp(quote.subtotal)"></span>
                        </div>
                        <div class="space-y-1.5 pl-2.5 border-l-2 border-[#D9C096] max-h-32 overflow-y-auto text-[11px] text-[#6B705C] pr-1">
                            <template x-for="n in (quote.nights || [])" :key="n.date">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5">
                                        <span x-text="formatShortDate(n.date)"></span>
                                        <span
                                            :class="n.is_override ? 'bg-amber-100 text-amber-800' : (n.is_weekend ? 'bg-[#FAF2E3] text-[#8A5D28]' : 'bg-[#EFECE4] text-[#5C6B63]')"
                                            class="px-1.5 py-0.5 rounded text-[9px] font-semibold"
                                            x-text="n.is_override ? 'Override' : (n.is_weekend ? 'Weekend' : 'Weekday')"
                                        ></span>
                                    </span>
                                    <span class="tabular-nums font-medium text-[#16231D]" x-text="formatRp(n.price)"></span>
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-between items-center text-[#4A5043]" x-show="Number(biayaTambahan) > 0">
                            <span>Biaya Tambahan</span>
                            <span class="font-semibold tabular-nums" x-text="formatRp(biayaTambahan)"></span>
                        </div>
                        <div class="flex justify-between items-center text-[#4A5043]">
                            <span>Biaya Admin</span>
                            <span class="font-semibold tabular-nums" x-text="formatRp(biayaAdmin)"></span>
                        </div>
                        <div class="pt-2 border-t border-[#E3DCCE] flex justify-between items-center text-sm font-bold text-[#16231D]">
                            <span>Total Tagihan</span>
                            <span class="tabular-nums text-base" x-text="formatRp(calculatedTotal)"></span>
                        </div>
                        <div class="flex justify-between items-center text-[11px] text-[#6B705C]">
                            <span>Sisa Pelunasan Setelah DP</span>
                            <span class="font-semibold text-[#16231D] tabular-nums" x-text="formatRp(sisaPelunasan)"></span>
                        </div>
                    </div>
                </template>

                {{-- Box DP --}}
                <div class="rounded-2xl bg-[#FEF9EC] border border-[#EAD49B] p-4 space-y-3">
                    <label class="flex items-center gap-2.5 text-sm font-semibold text-[#7A5311] cursor-pointer">
                        <input type="checkbox" name="confirm_dp" value="1" x-model="confirmDp" class="rounded border-[#C8A878] text-[#172A22]">
                        DP sudah dibayar &mdash; langsung kunci tanggal
                    </label>

                    <div x-show="confirmDp" class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-semibold text-[#7A5311]">Nominal DP / Bayar Masuk (Rp)</label>
                            <div class="flex items-center gap-1.5" x-show="quote">
                                <button type="button" @click="applySuggestedDp()" class="px-2.5 py-1 rounded-full bg-white border border-[#D9C096] text-[11px] font-semibold text-[#7A5311] hover:bg-[#FAF1D6] cursor-pointer">
                                    DP Standar (<span x-text="dpMode === 'persen' ? dpValue + '%' : formatRp(dpValue)"></span>)
                                </button>
                                <button type="button" @click="applyFullPayment()" class="px-2.5 py-1 rounded-full bg-[#172A22] text-[11px] font-semibold text-white hover:bg-[#234034] cursor-pointer">
                                    Lunas 100%
                                </button>
                            </div>
                        </div>

                        <input type="number" name="dp_paid_nominal" x-model.number="dpNominal" @input="dpManualOverride = true" :disabled="!confirmDp" min="1" class="w-full rounded-xl border border-[#E5DEC9] px-3.5 py-2 text-sm font-bold tabular-nums bg-white" placeholder="Otomatis sesuai total DP">

                        <x-admin.bank-select
                            :accounts="$bankAccounts ?? []"
                            name="rekening_tujuan"
                            label="Rekening Tujuan Transfer DP"
                            :value="old('rekening_tujuan', '')"
                            disabled-expr="!confirmDp"
                            :compact="true"
                        />

                        <label class="inline-flex items-center gap-2 text-xs text-[#7A5311] cursor-pointer">
                            <input type="checkbox" name="issue_code" value="1" checked :disabled="!confirmDp" class="rounded border-[#C8A878] text-[#172A22]">
                            Sekaligus terbitkan kode booking resmi
                        </label>
                    </div>
                </div>

                <div class="pt-1 flex flex-col gap-2">
                    <button
                        type="submit"
                        :disabled="!canSubmit"
                        class="w-full px-6 py-3 rounded-full bg-[#172A22] hover:bg-[#234034] disabled:bg-[#9CA39B] disabled:cursor-not-allowed text-white text-sm font-semibold transition cursor-pointer shadow-xs"
                    >
                        Simpan Booking Manual
                    </button>
                    <p x-show="!canSubmit" class="text-[11px] text-center text-[#6B705C]">
                        Lengkapi tanggal check-in &amp; check-out yang bebas bentrok sebelum menyimpan booking.
                    </p>
                </div>
            </section>
        </div>
    </form>
</div>
@endsection
