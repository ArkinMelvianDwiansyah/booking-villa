@extends('layouts.admin')

@section('title', 'Kalender Operasional Villa')

@section('content')
<div class="space-y-6">
    {{-- Header & Pemilih Villa --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-[0.18em] text-[#A8763E] font-semibold">Jadwal &amp; Tarif Harian</p>
            <h1 class="font-serif text-2xl md:text-3xl font-semibold text-[#16231D] mt-0.5">Kalender Operasional Villa</h1>
            <p class="text-xs text-[#5C6B63] mt-0.5">Pilih rentang tanggal langsung di kalender (klik tanggal awal lalu tanggal akhir) untuk blok jadwal atau atur override harga.</p>
        </div>

        <form action="{{ route('admin.calendar.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <label for="calendar-villa-select" class="text-xs font-semibold text-[#5C6B63]">Unit Villa:</label>
            <select id="calendar-villa-select" name="villa_id" onchange="this.form.submit()" class="min-h-[42px] px-3.5 rounded-xl border border-[#D8D0C0] bg-white text-sm font-medium text-[#16231D] focus:border-[#1E4638] focus:outline-none">
                @foreach ($villas as $v)
                    <option value="{{ $v->id }}" @selected($selectedVilla?->id === $v->id)>{{ $v->nama }}</option>
                @endforeach
            </select>
            <input type="hidden" name="month" value="{{ $monthStart->format('Y-m') }}">
        </form>
    </div>

    @if (!$selectedVilla)
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-8 text-center text-sm text-[#5C6B63]">Belum ada data villa.</div>
    @else
        @php
            $formType = old('_form_type');
            $initBlockStart = $formType === 'block' ? old('tanggal_mulai', $defaultDate) : $defaultDate;
            $initBlockEnd = $formType === 'block' ? old('tanggal_selesai', $initBlockStart) : $defaultDate;
            $initOverrideStart = $formType === 'override' ? old('tanggal_mulai', $defaultDate) : $defaultDate;
            $initOverrideEnd = $formType === 'override' ? old('tanggal_selesai', $initOverrideStart) : $defaultDate;
        @endphp
        <div
            class="space-y-6"
            x-data="{
                pickTarget: 'both', // 'both' | 'block' | 'override'
                pickStage: 'start', // 'start' | 'end'
                blockStart: @js($initBlockStart),
                blockEnd: @js($initBlockEnd),
                overrideStart: @js($initOverrideStart),
                overrideEnd: @js($initOverrideEnd),
                pickDate(dateStr) {
                    if (this.pickStage === 'start') {
                        if (this.pickTarget === 'both' || this.pickTarget === 'block') {
                            this.blockStart = dateStr;
                            this.blockEnd = dateStr;
                        }
                        if (this.pickTarget === 'both' || this.pickTarget === 'override') {
                            this.overrideStart = dateStr;
                            this.overrideEnd = dateStr;
                        }
                        this.pickStage = 'end';
                        return;
                    }

                    if (this.pickTarget === 'both' || this.pickTarget === 'block') {
                        if (dateStr < this.blockStart) {
                            this.blockEnd = this.blockStart;
                            this.blockStart = dateStr;
                        } else {
                            this.blockEnd = dateStr;
                        }
                    }
                    if (this.pickTarget === 'both' || this.pickTarget === 'override') {
                        if (dateStr < this.overrideStart) {
                            this.overrideEnd = this.overrideStart;
                            this.overrideStart = dateStr;
                        } else {
                            this.overrideEnd = dateStr;
                        }
                    }
                    this.pickStage = 'start';
                },
                syncBlockStart() {
                    if (this.blockStart && (!this.blockEnd || this.blockEnd < this.blockStart)) {
                        this.blockEnd = this.blockStart;
                    }
                },
                syncOverrideStart() {
                    if (this.overrideStart && (!this.overrideEnd || this.overrideEnd < this.overrideStart)) {
                        this.overrideEnd = this.overrideStart;
                    }
                },
                inBlockRange(dateStr) {
                    return this.blockStart && this.blockEnd && dateStr >= this.blockStart && dateStr <= this.blockEnd;
                },
                inOverrideRange(dateStr) {
                    return this.overrideStart && this.overrideEnd && dateStr >= this.overrideStart && dateStr <= this.overrideEnd;
                },
                isHighlighted(dateStr) {
                    if (this.pickTarget === 'override') return this.inOverrideRange(dateStr);
                    if (this.pickTarget === 'block') return this.inBlockRange(dateStr);
                    return this.inBlockRange(dateStr) || this.inOverrideRange(dateStr);
                },
                daysBetween(start, end) {
                    if (!start || !end || end < start) return 0;
                    const s = Date.parse(start + 'T00:00:00Z');
                    const e = Date.parse(end + 'T00:00:00Z');
                    return Math.round((e - s) / 86400000) + 1;
                },
                formatShort(dateStr) {
                    if (!dateStr) return '-';
                    const [y, m, d] = dateStr.split('-');
                    return `${d}/${m}/${y}`;
                }
            }"
        >
            {{-- Panel Kalender Utama --}}
            <section data-tour="calendar-board" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 md:p-6 resort-card-shadow">
                {{-- Navigasi Bulan + Kontrol Mode Pemilihan --}}
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-4 border-b border-[#EFECE4]">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.calendar.index', ['villa_id' => $selectedVilla->id, 'month' => $prevMonth]) }}" class="px-3.5 py-2 rounded-xl border border-[#D8D0C0] hover:bg-[#FAF8F4] text-xs sm:text-sm font-medium whitespace-nowrap transition">&larr; Sebelumnya</a>
                        <h2 class="font-serif text-lg sm:text-xl font-bold text-[#16231D] px-2">{{ $monthStart->translatedFormat('F Y') }}</h2>
                        <a href="{{ route('admin.calendar.index', ['villa_id' => $selectedVilla->id, 'month' => $nextMonth]) }}" class="px-3.5 py-2 rounded-xl border border-[#D8D0C0] hover:bg-[#FAF8F4] text-xs sm:text-sm font-medium whitespace-nowrap transition">Berikutnya &rarr;</a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-[#5C6B63] font-medium">Klik kalender mengisi:</span>
                        <div class="inline-flex p-0.5 rounded-xl bg-[#F4F2EC] border border-[#E3DCCE]">
                            <button type="button" @click="pickTarget = 'both'; pickStage = 'start'" class="px-2.5 py-1.5 rounded-lg font-semibold transition cursor-pointer" :class="pickTarget === 'both' ? 'bg-white text-[#16231D] shadow-xs' : 'text-[#5C6B63]'">Keduanya</button>
                            <button type="button" @click="pickTarget = 'block'; pickStage = 'start'" class="px-2.5 py-1.5 rounded-lg font-semibold transition cursor-pointer" :class="pickTarget === 'block' ? 'bg-white text-[#16231D] shadow-xs' : 'text-[#5C6B63]'">Blok Tanggal</button>
                            <button type="button" @click="pickTarget = 'override'; pickStage = 'start'" class="px-2.5 py-1.5 rounded-lg font-semibold transition cursor-pointer" :class="pickTarget === 'override' ? 'bg-white text-[#16231D] shadow-xs' : 'text-[#5C6B63]'">Override Harga</button>
                        </div>
                        <span class="px-2.5 py-1.5 rounded-lg font-semibold" :class="pickStage === 'end' ? 'bg-amber-100 text-amber-900' : 'bg-[#EAF2EE] text-[#1E4638]'">
                            <span x-text="pickStage === 'start' ? 'Langkah 1: Pilih tgl mulai' : 'Langkah 2: Pilih tgl selesai'"></span>
                        </span>
                    </div>
                </div>

                {{-- Grid Kalender 7 Hari --}}
                <div class="overflow-x-auto -mx-2 px-2 pb-1">
                    <div class="min-w-[640px]">
                        <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-bold tracking-wider text-[#5C6B63] mb-2">
                            <span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span class="text-[#A8763E]">SAB</span><span class="text-[#A8763E]">MIN</span>
                        </div>

                        <div class="grid grid-cols-7 gap-2">
                            @for ($i = 0; $i < $leadingBlanks; $i++)
                                <div class="min-h-[84px] rounded-xl bg-[#FAF8F4]/70 border border-dashed border-[#EFECE4]"></div>
                            @endfor

                            @foreach ($days as $day)
                                @php
                                    $locked = $day['locked_night'];
                                    $block = $day['block'];
                                    $override = $day['override'];
                                    $pending = $day['pending_bookings'];
                                    $bgClass = 'bg-white border-[#E3DCCE]';
                                    if ($locked) {
                                        $bgClass = 'bg-emerald-50/90 border-emerald-300';
                                    } elseif ($block) {
                                        $bgClass = 'bg-slate-200/80 border-slate-300';
                                    } elseif ($pending->isNotEmpty()) {
                                        $bgClass = 'bg-amber-50/90 border-amber-300';
                                    } elseif ($override) {
                                        $bgClass = 'bg-amber-50/40 border-[#D99B38]';
                                    }
                                @endphp
                                <div
                                    @click="pickDate('{{ $day['date'] }}')"
                                    :class="isHighlighted('{{ $day['date'] }}') ? 'ring-2 ring-[#1E4638] ring-offset-1 bg-[#EAF2EE]/60' : ''"
                                    class="min-h-[84px] p-2 rounded-xl border text-xs flex flex-col justify-between cursor-pointer hover:border-[#1E4638] transition {{ $bgClass }}"
                                >
                                    <div class="flex items-start justify-between gap-1">
                                        <span class="font-bold text-sm text-[#16231D] tabular-nums leading-none">{{ $day['day'] }}</span>
                                        @if ($override)
                                            <span title="Tarif Override: {{ $override->catatan ?: 'Khusus' }}" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-bold tabular-nums leading-none">
                                                ★ {{ number_format($day['price'] / 1000, 0, ',', '.') }}rb
                                            </span>
                                        @else
                                            <span class="text-[10px] text-[#5C6B63] font-medium tabular-nums leading-none">
                                                {{ number_format($day['price'] / 1000, 0, ',', '.') }}rb
                                            </span>
                                        @endif
                                    </div>

                                    @if ($locked)
                                        <a href="{{ route('admin.bookings.show', $locked->booking_id) }}" @click.stop class="mt-1 px-1.5 py-1 rounded-md bg-emerald-700 hover:bg-emerald-800 text-white text-[10px] font-semibold truncate block">
                                            {{ $locked->booking?->displayGuestName() ?: 'Booked' }}
                                        </a>
                                    @elseif ($block)
                                        <span class="mt-1 px-1.5 py-1 rounded-md bg-slate-700 text-white text-[10px] font-medium truncate block">
                                            Blok: {{ $block->alasan }}
                                        </span>
                                    @elseif ($pending->isNotEmpty())
                                        <a href="{{ route('admin.bookings.show', $pending->first()) }}" @click.stop class="mt-1 px-1.5 py-1 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-[10px] font-semibold truncate block">
                                            {{ $pending->count() }} menunggu
                                        </a>
                                    @elseif ($override)
                                        <span class="mt-1 text-[10px] text-amber-800 font-medium truncate">
                                            {{ $override->catatan ?: 'Harga khusus' }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Legenda Status Kalender --}}
                <div class="mt-4 pt-3 border-t border-[#EFECE4] flex flex-wrap items-center justify-between gap-3 text-xs text-[#5C6B63]">
                    <div class="flex flex-wrap gap-4">
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-600 inline-block"></span> Terkonfirmasi / Check-in</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-500 inline-block"></span> Draft / Menunggu Bayar</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-600 inline-block"></span> Diblok Admin</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-100 border border-[#D99B38] inline-block"></span> Tarif Override Khusus (&#9733;)</span>
                    </div>
                    <div class="text-[11px] tabular-nums">
                        Tarif standar: Weekday <strong>Rp {{ number_format($selectedVilla->harga_weekday, 0, ',', '.') }}</strong> &middot; Weekend <strong>Rp {{ number_format($selectedVilla->harga_weekend, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </section>

            {{-- Form Independen Blok Tanggal & Override Harga (Tanpa Konflik x-model!) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Form Blok Tanggal Manual --}}
                <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 resort-card-shadow space-y-4">
                    <form action="{{ route('admin.villas.blocks.store', $selectedVilla) }}" method="POST" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="_form_type" value="block">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-serif text-base font-bold text-[#16231D]">Blok Tanggal Manual</h3>
                                <p class="text-[11px] text-[#5C6B63]">Semua tanggal dari Mulai sampai Selesai akan diblokir sekaligus.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 tabular-nums">
                                <span x-text="daysBetween(blockStart, blockEnd)"></span> hari (<span x-text="formatShort(blockStart)"></span> – <span x-text="formatShort(blockEnd)"></span>)
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="block-start" class="block text-xs font-semibold text-[#5C6B63] mb-1">Tanggal Mulai *</label>
                                <input id="block-start" type="date" name="tanggal_mulai" x-model="blockStart" @change="syncBlockStart()" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-semibold text-[#16231D] focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                            <div>
                                <label for="block-end" class="block text-xs font-semibold text-[#5C6B63] mb-1">Tanggal Selesai (Inklusif) *</label>
                                <input id="block-end" type="date" name="tanggal_selesai" x-model="blockEnd" :min="blockStart" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-semibold text-[#16231D] focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="block-reason" class="block text-xs font-semibold text-[#5C6B63] mb-1">Alasan Blokir</label>
                                <select id="block-reason" name="alasan" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-medium focus:bg-white focus:border-[#1E4638] focus:outline-none">
                                    <option value="perawatan" @selected(old('alasan') === 'perawatan')>Perawatan</option>
                                    <option value="pemilik" @selected(old('alasan') === 'pemilik')>Pemakaian Pemilik</option>
                                    <option value="lainnya" @selected(old('alasan') === 'lainnya')>Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label for="block-note" class="block text-xs font-semibold text-[#5C6B63] mb-1">Catatan Singkat (Opsional)</label>
                                <input id="block-note" type="text" name="catatan" value="{{ $formType === 'block' ? old('catatan') : '' }}" placeholder="Mis. Perbaikan water heater" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                        </div>

                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 min-h-[40px] rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition cursor-pointer">
                            Simpan Blok Tanggal (<span x-text="daysBetween(blockStart, blockEnd)"></span> hari)
                        </button>
                    </form>

                    {{-- Daftar Blok Tanggal Aktif --}}
                    <div class="pt-4 border-t border-[#EFECE4] space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5C6B63]">Blok Tanggal Tercatat ({{ $allBlocks->count() }})</div>
                        <div class="divide-y divide-[#EFECE4] max-h-56 overflow-y-auto text-xs">
                            @forelse ($allBlocks as $bl)
                                @php $blDays = $bl->tanggal_mulai->diffInDays($bl->tanggal_selesai) + 1; @endphp
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="font-semibold text-[#16231D] tabular-nums">
                                            {{ $bl->tanggal_mulai->format('d M Y') }} &ndash; {{ $bl->tanggal_selesai->format('d M Y') }}
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-semibold text-slate-700">{{ $blDays }} hari</span>
                                        </div>
                                        <div class="text-[11px] text-[#5C6B63] mt-0.5">
                                            Alasan: <span class="capitalize font-medium">{{ $bl->alasan }}</span>@if($bl->catatan) &middot; {{ $bl->catatan }}@endif
                                        </div>
                                    </div>
                                    <form action="{{ route('admin.villas.blocks.destroy', [$selectedVilla, $bl]) }}" method="POST" onsubmit="return confirm('Lepas blok tanggal ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">
                                            Lepas Blok
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <p class="py-2 text-[#838E88]">Belum ada blok tanggal pada {{ $selectedVilla->nama }}.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- Form Override Harga Periode --}}
                <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 resort-card-shadow space-y-4">
                    <form action="{{ route('admin.villas.overrides.store', $selectedVilla) }}" method="POST" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="_form_type" value="override">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-serif text-base font-bold text-[#16231D]">Tambah Override Harga Periode</h3>
                                <p class="text-[11px] text-[#5C6B63]">Mengganti tarif weekday/weekend selama rentang tanggal terpilih.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-semibold text-amber-900 tabular-nums">
                                <span x-text="daysBetween(overrideStart, overrideEnd)"></span> malam (<span x-text="formatShort(overrideStart)"></span> – <span x-text="formatShort(overrideEnd)"></span>)
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="override-start" class="block text-xs font-semibold text-[#5C6B63] mb-1">Tanggal Mulai *</label>
                                <input id="override-start" type="date" name="tanggal_mulai" x-model="overrideStart" @change="syncOverrideStart()" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-semibold text-[#16231D] focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                            <div>
                                <label for="override-end" class="block text-xs font-semibold text-[#5C6B63] mb-1">Tanggal Selesai (Inklusif) *</label>
                                <input id="override-end" type="date" name="tanggal_selesai" x-model="overrideEnd" :min="overrideStart" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-semibold text-[#16231D] focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="override-price" class="block text-xs font-semibold text-[#5C6B63] mb-1">Harga / Malam (Rp) *</label>
                                <input id="override-price" type="number" name="harga" value="{{ old('harga') }}" required min="0" step="10000" placeholder="Mis. 1800000" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-semibold focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                            <div>
                                <label for="override-min" class="block text-xs font-semibold text-[#5C6B63] mb-1">Min. Malam (Opsional)</label>
                                <input id="override-min" type="number" name="min_malam" value="{{ old('min_malam') }}" min="1" max="30" placeholder="Mis. 2" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                            <div>
                                <label for="override-note" class="block text-xs font-semibold text-[#5C6B63] mb-1">Keterangan</label>
                                <input id="override-note" type="text" name="catatan" value="{{ $formType === 'override' ? old('catatan') : '' }}" placeholder="Mis. Libur Nataru" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
                            </div>
                        </div>

                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 min-h-[40px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold transition cursor-pointer">
                            Simpan Override Harga (<span x-text="daysBetween(overrideStart, overrideEnd)"></span> malam)
                        </button>
                    </form>

                    {{-- Daftar Override Harga Aktif --}}
                    <div class="pt-4 border-t border-[#EFECE4] space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5C6B63]">Override Harga Tercatat ({{ $allOverrides->count() }})</div>
                        <div class="divide-y divide-[#EFECE4] max-h-56 overflow-y-auto text-xs">
                            @forelse ($allOverrides as $ov)
                                @php $ovDays = $ov->tanggal_mulai->diffInDays($ov->tanggal_selesai) + 1; @endphp
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="font-semibold text-[#16231D] tabular-nums">
                                            {{ $ov->tanggal_mulai->format('d M Y') }} &ndash; {{ $ov->tanggal_selesai->format('d M Y') }}
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-semibold">{{ $ovDays }} malam</span>
                                        </div>
                                        <div class="text-[11px] text-[#5C6B63] mt-0.5 tabular-nums">
                                            <strong class="text-[#1E4638]">Rp {{ number_format($ov->harga, 0, ',', '.') }}/mlm</strong>
                                            @if ($ov->min_malam) &middot; Min. {{ $ov->min_malam }} mlm @endif
                                            @if ($ov->catatan) &middot; {{ $ov->catatan }} @endif
                                        </div>
                                    </div>
                                    <form action="{{ route('admin.villas.overrides.destroy', [$selectedVilla, $ov]) }}" method="POST" onsubmit="return confirm('Hapus override harga ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <p class="py-2 text-[#838E88]">Belum ada override harga pada {{ $selectedVilla->nama }}.</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
@endsection
