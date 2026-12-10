@extends('layouts.admin')

@section('title', 'Detail Booking ' . ($booking->kode_booking ?: $booking->draft_token))

@section('content')
@php
    $payPct = $booking->total > 0 ? min(100, (int) round(($paidRental / $booking->total) * 100)) : 0;
    $checkinTime = str_replace(':', '.', substr((string) ($booking->villa?->jam_checkin ?? '14:00:00'), 0, 5));
    $checkoutTime = str_replace(':', '.', substr((string) ($booking->villa?->jam_checkout ?? '12:00:00'), 0, 5));

    $flowSteps = [
        ['key' => 'draft', 'label' => 'Draft'],
        ['key' => 'menunggu_pembayaran', 'label' => 'Menunggu DP'],
        ['key' => 'terkonfirmasi', 'label' => 'Terkonfirmasi'],
        ['key' => 'check_in', 'label' => 'Check-in'],
        ['key' => 'selesai', 'label' => 'Selesai'],
    ];
    $flowIndexMap = [
        'draft' => 0,
        'menunggu_pembayaran' => 1,
        'terkonfirmasi' => 2,
        'check_in' => 3,
        'selesai' => 4,
    ];
    $currentFlowIdx = $flowIndexMap[$booking->status->value] ?? -1;
@endphp

<div
    class="max-w-7xl mx-auto space-y-6"
    x-data="{
        viewerOpen: false,
        viewerUrl: '',
        viewerTitle: '',
        openViewer(url, title) {
            this.viewerUrl = url;
            this.viewerTitle = title;
            this.viewerOpen = true;
        },
        closeViewer() {
            this.viewerOpen = false;
            this.viewerUrl = '';
        }
    }"
    @keydown.escape.window="closeViewer()"
>
    {{-- Header Eksekutif & Status --}}
    <div class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-2">
                <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#6B705C] hover:text-[#16231D] transition">
                    &larr; Kembali ke Daftar Booking
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#16231D] tracking-tight">
                        {{ $booking->kode_booking ?: $booking->draft_token }}
                    </h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $booking->status->badgeClass() }}">
                        {{ $booking->status->label() }}
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $booking->status_pembayaran->badgeClass() }}">
                        Bayar: {{ $booking->status_pembayaran->label() }}
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#F4F2EC] border border-[#E3DCCE] text-[#4A5043]">
                        Deposit: {{ $booking->deposit_status->label() }}
                    </span>
                </div>
                <p class="text-xs text-[#6B705C]">
                    ID Draft: <span class="font-mono font-semibold text-[#16231D]">{{ $booking->draft_token }}</span>
                    &middot; Sumber: <span class="font-semibold">{{ strtoupper($booking->sumber) }}</span>
                    &middot; Dibuat {{ $booking->created_at->translatedFormat('d M Y, H:i') }} WIB
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($booking->displayGuestWa())
                    <a
                        href="{{ $guestWaUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-full bg-[#16803C] hover:bg-[#116630] text-white text-xs font-semibold transition shadow-xs"
                    >
                        <span>Chat Tamu via WA &nearr;</span>
                    </a>
                @endif
                @if (auth()->user()->isOwner() && !$booking->status->locksDates())
                    <form action="{{ route('admin.bookings.destroy', $booking) }}" method="POST" onsubmit="return confirm('Hapus booking ini secara permanen?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-4 py-2.5 min-h-[42px] rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                            Hapus (Owner)
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Indikator Tahapan Booking --}}
        @if ($currentFlowIdx >= 0)
            <div class="grid grid-cols-5 gap-2 pt-3 border-t border-[#EFE8DA]">
                @foreach ($flowSteps as $idx => $step)
                    @php
                        $done = $idx < $currentFlowIdx;
                        $active = $idx === $currentFlowIdx;
                    @endphp
                    <div class="space-y-1.5">
                        <div class="h-1.5 rounded-full {{ $done ? 'bg-emerald-600' : ($active ? 'bg-[#A8763E]' : 'bg-[#ECE4D4]') }}"></div>
                        <div class="text-[10px] sm:text-[11px] font-semibold truncate {{ $active ? 'text-[#16231D]' : ($done ? 'text-emerald-700' : 'text-[#8A8F84]') }}">
                            {{ $idx + 1 }}. {{ $step['label'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Peringatan Tumpang Tindih / Kapasitas --}}
    @if ($overlappingCount > 0 && !$booking->status->locksDates())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs sm:text-sm text-rose-900">
            <strong>Peringatan Tumpang Tindih:</strong> Terdapat <strong>{{ $overlappingCount }}</strong> booking draft/menunggu pembayaran lain untuk villa dan rentang tanggal yang bersinggungan. Pastikan tanggal masih kosong sebelum memberi instruksi DP.
        </div>
    @endif

    @if ($booking->villa && $booking->jumlah_tamu > $booking->villa->kapasitas_tamu)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs sm:text-sm text-amber-900">
            <strong>Tamu Melebihi Kapasitas Standar:</strong> {{ $booking->jumlah_tamu }} tamu (standar villa {{ $booking->villa->kapasitas_tamu }} tamu). Catat kesepakatan tarif tambahan di kolom <em>Biaya Tambahan</em>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI (7 cols): Info Villa/Tamu, Keuangan, Deposit, Template WA, Riwayat Pembayaran --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Info Villa, Jadwal & Tamu --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="space-y-2.5">
                        <div class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#A8763E]">Villa &amp; Jadwal Inap</div>
                        <div class="font-serif text-xl font-bold text-[#16231D]">{{ $booking->villa?->nama }}</div>
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#6B705C]">Check-in</span>
                                <span class="font-bold text-[#16231D] tabular-nums">{{ $booking->checkin_date->translatedFormat('D, d M Y') }} &middot; {{ $checkinTime }} WIB</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#6B705C]">Check-out</span>
                                <span class="font-bold text-[#16231D] tabular-nums">{{ $booking->checkout_date->translatedFormat('D, d M Y') }} &middot; {{ $checkoutTime }} WIB</span>
                            </div>
                            <div class="pt-1.5 border-t border-[#ECE4D4] flex items-center justify-between gap-2 text-[#4A5043]">
                                <span>{{ $booking->malam }} malam &middot; {{ $booking->jumlah_tamu }} tamu</span>
                                @if ($booking->batas_pelunasan_at)
                                    <span>Pelunasan s.d. <strong class="text-[#16231D]">{{ $booking->batas_pelunasan_at->format('d M Y') }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#A8763E]">Informasi Tamu</div>
                        <div class="font-serif text-xl font-bold text-[#16231D]">
                            @if ($booking->guest)
                                <a href="{{ route('admin.guests.show', $booking->guest) }}" class="text-[#16231D] hover:text-[#A8763E] transition">
                                    {{ $booking->displayGuestName() }} &nearr;
                                </a>
                            @else
                                {{ $booking->displayGuestName() }}
                            @endif
                        </div>
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#6B705C]">WhatsApp</span>
                                <span class="font-mono font-semibold text-[#16231D]">{{ $booking->displayGuestWa() }}</span>
                            </div>
                            @if ($booking->guest)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#6B705C]">Profil Tamu</span>
                                    <a href="{{ route('admin.guests.show', $booking->guest) }}" class="font-semibold text-[#A8763E] hover:underline">Buka Detail Tamu &rarr;</a>
                                </div>
                            @endif
                            @if ($booking->catatan_tamu)
                                <div class="pt-2 border-t border-[#ECE4D4] text-[#4A5043] leading-relaxed">
                                    <strong class="text-[#16231D]">Catatan Tamu:</strong> {{ $booking->catatan_tamu }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- Keuangan Sewa --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-[#16231D]">Keuangan Sewa</h2>
                        <p class="text-xs text-[#6B705C]">Ringkasan total tagihan, pembayaran masuk, dan penyesuaian biaya.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#FAF8F4] border border-[#E5DEC9] text-xs font-bold text-[#16231D] tabular-nums">
                        Terbayar {{ $payPct }}%
                    </span>
                </div>

                {{-- Progress Bar Pembayaran --}}
                <div class="w-full h-2 rounded-full bg-[#ECE6D8] overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-300 {{ $payPct >= 100 ? 'bg-emerald-600' : 'bg-[#A8763E]' }}" style="width: {{ $payPct }}%"></div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm tabular-nums bg-[#FAF8F4] p-4 rounded-2xl border border-[#E8E0D1]">
                    <div>
                        <div class="text-[11px] text-[#6B705C]">Sewa ({{ $booking->malam }} mlm)</div>
                        <div class="font-semibold text-[#16231D] mt-0.5">Rp {{ number_format($booking->harga_sewa_snapshot, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-[#6B705C]">Biaya Tambahan</div>
                        <div class="font-semibold text-[#16231D] mt-0.5">Rp {{ number_format($booking->biaya_tambahan, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-[#6B705C]">Biaya Admin</div>
                        <div class="font-semibold text-[#16231D] mt-0.5">Rp {{ number_format($booking->biaya_admin, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-[#6B705C]">Total Tagihan</div>
                        <div class="font-bold text-base text-[#16231D] mt-0.5">Rp {{ number_format($booking->total, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-span-2 pt-2.5 border-t border-[#E5DEC9]">
                        <div class="text-[11px] text-[#6B705C]">Total Sewa Terbayar</div>
                        <div class="font-bold text-base text-emerald-700 mt-0.5">Rp {{ number_format($paidRental, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-span-2 pt-2.5 border-t border-[#E5DEC9]">
                        <div class="text-[11px] text-[#6B705C]">Sisa Pelunasan</div>
                        <div class="font-bold text-base {{ $remaining > 0 ? 'text-[#A8763E]' : 'text-emerald-700' }} mt-0.5">
                            {{ $remaining > 0 ? 'Rp ' . number_format($remaining, 0, ',', '.') : 'Lunas' }}
                        </div>
                    </div>
                </div>

                @if (!$booking->status->isTerminal())
                    <form action="{{ route('admin.bookings.fees.update', $booking) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end pt-1">
                        @csrf @method('PATCH')
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Biaya Tambahan (Rp)</label>
                            <input type="number" name="biaya_tambahan" min="0" value="{{ $booking->biaya_tambahan }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-semibold tabular-nums">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Ket. Extra Bed / Tamu</label>
                            <input type="text" name="catatan_biaya_tambahan" value="{{ $booking->catatan_biaya_tambahan }}" placeholder="cth. 1 extra bed" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Biaya Admin (Rp)</label>
                            <input type="number" name="biaya_admin" min="0" value="{{ $booking->biaya_admin }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-semibold tabular-nums">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="w-full min-h-[40px] px-3 rounded-xl bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer">
                                Simpan
                            </button>
                        </div>
                    </form>
                @endif
            </section>

            {{-- Jaminan Kerusakan (Deposit) --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Jaminan Kerusakan (Deposit)</h2>
                    <span class="text-[11px] text-[#6B705C]">*Terpisah dari total sewa &amp; omzet</span>
                </div>
                <form action="{{ route('admin.bookings.deposit.update', $booking) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf @method('PATCH')
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Nominal Deposit (Rp)</label>
                        <input type="number" name="deposit_nominal" min="0" value="{{ $booking->deposit_nominal }}" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-semibold tabular-nums">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Status Deposit</label>
                        <select name="deposit_status" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-medium">
                            @foreach (\App\Enums\DepositStatus::cases() as $ds)
                                <option value="{{ $ds->value }}" @selected($booking->deposit_status === $ds)>{{ $ds->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Catatan Deposit</label>
                        <input type="text" name="deposit_catatan" value="{{ $booking->deposit_catatan }}" placeholder="Dikembalikan saat CO / potongan" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#EFE8DA] text-[#16231D] text-xs font-semibold transition cursor-pointer">
                            Update
                        </button>
                    </div>
                </form>
            </section>

            {{-- Riwayat Pembayaran & Mutasi --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Riwayat Pembayaran &amp; Mutasi</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F4F2EC] text-[11px] font-semibold text-[#4A5043] tabular-nums">{{ $booking->payments->count() }} transaksi</span>
                </div>

                <div class="space-y-2.5">
                    @forelse ($booking->payments as $p)
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#172A22]/10 text-[#172A22] text-[11px] font-bold">
                                        {{ $p->jenis->label() }}
                                    </span>
                                    <span class="font-bold text-sm text-[#16231D] tabular-nums">
                                        Rp {{ number_format($p->nominal, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[11px] text-[#6B705C] tabular-nums">&middot; {{ $p->tanggal_bayar->translatedFormat('d M Y') }}</span>
                                </div>
                                <div class="text-xs text-[#4A5043] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    @if ($p->rekening_tujuan)
                                        <span class="font-medium text-[#16231D]">Rek: {{ $p->rekening_tujuan }}</span>
                                    @endif
                                    @if ($p->catatan)
                                        <span class="text-[#6B705C]">&middot; {{ $p->catatan }}</span>
                                    @endif
                                    @if ($p->recorder?->name)
                                        <span class="text-[11px] text-[#8A8F84]">&middot; dicatat {{ $p->recorder->name }}</span>
                                    @endif
                                </div>
                            </div>

                            @if (isset($signedProofUrls[$p->id]))
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        type="button"
                                        @click="openViewer(@js($signedProofUrls[$p->id]), @js('Bukti ' . $p->jenis->label() . ' — Rp ' . number_format($p->nominal, 0, ',', '.')))"
                                        class="px-3 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-[11px] font-semibold transition cursor-pointer"
                                    >
                                        Pratinjau Bukti
                                    </button>
                                    <a
                                        href="{{ $signedProofUrls[$p->id] }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="px-2.5 py-1.5 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-[#4A5043] text-[11px] font-semibold transition"
                                    >
                                        &nearr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#D8CEBC] bg-[#FAF8F4] px-4 py-6 text-center text-xs text-[#6B705C]">
                            Belum ada transaksi pembayaran yang dicatat untuk booking ini.
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Kirim Pesan WA (Template B1-B12) --}}
            @php
                $defaultTemplate = match ($booking->status) {
                    \App\Enums\BookingStatus::Draft => 'b1',
                    \App\Enums\BookingStatus::MenungguPembayaran => 'b1',
                    \App\Enums\BookingStatus::Terkonfirmasi => $booking->kode_booking ? 'b3' : 'b4',
                    \App\Enums\BookingStatus::CheckIn => 'b6',
                    \App\Enums\BookingStatus::Dibatalkan => $booking->refund_nominal > 0 ? 'b9' : 'b10',
                    \App\Enums\BookingStatus::Kedaluwarsa => 'b11',
                    default => 'b5',
                };
            @endphp
            <section
                class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-3.5"
                x-data="{
                    code: '{{ $defaultTemplate }}',
                    alternatif: '',
                    catatanSelisih: '',
                    alasan: '',
                    message: '',
                    loading: false,
                    reqSeq: 0,
                    guestWa: @js($booking->displayGuestWa()),
                    async loadTemplate(targetCode = null) {
                        const codeToLoad = targetCode || this.code;
                        const seq = ++this.reqSeq;
                        this.loading = true;
                        const params = new URLSearchParams({
                            alternatif: this.alternatif,
                            catatan_selisih: this.catatanSelisih,
                            alasan: this.alasan,
                        });
                        const res = await fetch('/admin/bookings/{{ $booking->id }}/wa-template/' + codeToLoad + '?' + params.toString(), { headers: { Accept: 'application/json' } });
                        if (res.ok && seq === this.reqSeq) {
                            const data = await res.json();
                            this.message = data.message;
                        }
                        if (seq === this.reqSeq) {
                            this.loading = false;
                        }
                    },
                    init() {
                        this.$watch('code', (val) => this.loadTemplate(val));
                        this.loadTemplate(this.code);
                    },
                    get waHref() {
                        return 'https://wa.me/' + this.guestWa + '?text=' + encodeURIComponent(this.message || '');
                    },
                    copyText() {
                        navigator.clipboard?.writeText(this.message);
                        $store.toast.show('Teks pesan WhatsApp disalin.');
                    }
                }"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-[#16231D]">Kirim / Salin Pesan WA ke Tamu</h2>
                        <p class="text-xs text-[#6B705C]">Template otomatis sudah menyertakan rekening dari Pengaturan Situs.</p>
                    </div>
                    <select x-model="code" class="min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-medium">
                        <option value="b1">B1 &middot; Tanggal tersedia &amp; instruksi DP</option>
                        <option value="b2">B2 &middot; Tanggal tidak tersedia</option>
                        <option value="b3">B3 &middot; DP diterima + Kode Booking</option>
                        <option value="b4">B4 &middot; Pengingat pelunasan H-7</option>
                        <option value="b5">B5 &middot; Pelunasan diterima</option>
                        <option value="b6">B6 &middot; Info check-in &amp; minta foto KTP (H-1)</option>
                        <option value="b7">B7 &middot; Reschedule disetujui</option>
                        <option value="b8">B8 &middot; Reschedule ditolak (lewat H-7)</option>
                        <option value="b9">B9 &middot; Pembatalan sampai H-7 (refund)</option>
                        <option value="b10">B10 &middot; Pembatalan lewat H-7 (hangus)</option>
                        <option value="b11">B11 &middot; DP tidak diterima sampai batas waktu</option>
                        <option value="b12">B12 &middot; Pembatalan oleh pengelola</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2" x-show="['b2','b7','b12'].includes(code)" x-cloak>
                    <input x-show="code === 'b2'" type="text" x-model="alternatif" @input.debounce.300ms="loadTemplate()" placeholder="Alternatif kosong (B2)" class="min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs">
                    <input x-show="code === 'b7'" type="text" x-model="catatanSelisih" @input.debounce.300ms="loadTemplate()" placeholder="Catatan selisih harga (B7)" class="min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs">
                    <input x-show="code === 'b12'" type="text" x-model="alasan" @input.debounce.300ms="loadTemplate()" placeholder="Alasan pembatalan (B12)" class="min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs">
                </div>

                <textarea x-model="message" rows="6" class="w-full p-3.5 rounded-2xl border border-[#D8CEBC] bg-[#FAF8F4] text-xs leading-relaxed focus:bg-white focus:border-[#172A22] focus:outline-none"></textarea>
                <div class="flex flex-wrap gap-2">
                    <a :href="waHref" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-full bg-[#16803C] hover:bg-[#116630] text-white text-xs font-semibold transition">Buka WhatsApp &nearr;</a>
                    <button type="button" @click="copyText()" class="px-4 py-2.5 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-[#16231D] text-xs font-semibold transition cursor-pointer">Salin Teks</button>
                </div>
            </section>
        </div>

        {{-- KOLOM KANAN (5 cols): Panel Aksi Operasional, KTP & Log --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Aksi Booking --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Aksi Booking</h2>
                    @if ($booking->status->locksDates())
                        <span class="text-[11px] font-semibold text-emerald-700">Tanggal Terkunci</span>
                    @endif
                </div>

                {{-- 1. Set Menunggu Pembayaran (jika Draft) --}}
                @if ($booking->status === \App\Enums\BookingStatus::Draft)
                    <form action="{{ route('admin.bookings.waiting', $booking) }}" method="POST" class="p-4 rounded-2xl bg-[#FEF9EC] border border-[#EAD49B] space-y-3">
                        @csrf
                        <div class="text-xs font-bold text-[#7A5311]">1. Tetapkan Menunggu Pembayaran DP</div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#7A5311] mb-1">Target DP (Rp)</label>
                                <input type="number" name="dp_nominal" value="{{ $booking->dp_nominal }}" class="w-full min-h-[38px] px-3 rounded-xl border border-[#DFC79A] bg-white text-xs font-semibold tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#7A5311] mb-1">Batas Waktu DP</label>
                                <input type="datetime-local" name="batas_dp_at" value="{{ now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i') }}" class="w-full min-h-[38px] px-2.5 rounded-xl border border-[#DFC79A] bg-white text-xs tabular-nums">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-full bg-[#A8763E] hover:bg-[#8E6130] text-white text-xs font-semibold transition cursor-pointer">
                            Set Menunggu Pembayaran
                        </button>
                    </form>
                @endif

                {{-- 2. Konfirmasi DP & Kunci Tanggal --}}
                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Terkonfirmasi))
                    <form action="{{ route('admin.bookings.confirm-dp', $booking) }}" method="POST" enctype="multipart/form-data" class="p-4 rounded-2xl bg-emerald-50/75 border border-emerald-200 space-y-3">
                        @csrf
                        <div class="text-xs font-bold text-emerald-950">Catat DP &amp; Kunci Tanggal</div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Nominal Masuk (Rp) *</label>
                                <input type="number" name="nominal" min="1" value="{{ $booking->dp_nominal > 0 ? $booking->dp_nominal : $booking->total }}" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Tanggal Bayar *</label>
                                <input type="date" name="tanggal_bayar" value="{{ $today }}" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs tabular-nums">
                            </div>
                        </div>

                        <x-admin.bank-select
                            :accounts="$bankAccounts"
                            name="rekening_tujuan"
                            label="Rekening Tujuan Transfer"
                            :compact="true"
                        />

                        <x-admin.file-upload
                            name="bukti"
                            label="Bukti Transfer DP (opsional, terenkripsi)"
                            hint="Foto struk / screenshot transfer (JPG, PNG, WebP)"
                        />

                        <label class="inline-flex items-center gap-2 text-xs text-emerald-950 cursor-pointer">
                            <input type="checkbox" name="issue_code" value="1" checked class="rounded border-emerald-400 text-[#172A22]">
                            <span>Sekaligus terbitkan kode booking resmi</span>
                        </label>
                        <button type="submit" class="w-full py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                            Konfirmasi DP &amp; Kunci Tanggal
                        </button>
                    </form>
                @endif

                {{-- 3. Aksi setelah Tanggal Terkunci (Kode Booking, Pelunasan/Refund/Deposit, Check-in/Selesai) --}}
                @if ($booking->status->locksDates())
                    {{-- Check-in / Selesai Primary CTA --}}
                    @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::CheckIn) || $booking->status->canTransitionTo(\App\Enums\BookingStatus::Selesai))
                        <div class="flex gap-2.5">
                            @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::CheckIn))
                                <form action="{{ route('admin.bookings.checkin', $booking) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                        Tandai Tamu Check-in (14.00)
                                    </button>
                                </form>
                            @endif
                            @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Selesai))
                                <form action="{{ route('admin.bookings.complete', $booking) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                        Tandai Check-out &amp; Selesai
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Catat Pelunasan / Refund / Deposit --}}
                    <form
                        action="{{ route('admin.bookings.payments.store', $booking) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        x-data="{ nominal: '{{ $remaining > 0 ? $remaining : '' }}' }"
                        class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] space-y-3"
                    >
                        @csrf
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs font-bold text-[#16231D]">Catat Pelunasan / Refund / Deposit</div>
                            @if ($remaining > 0)
                                <button
                                    type="button"
                                    @click="nominal = '{{ $remaining }}'"
                                    class="px-2.5 py-0.5 rounded-full bg-[#FAF2E3] border border-[#DFC79A] text-[10px] font-semibold text-[#7A5311] hover:bg-[#F3E2C4] cursor-pointer transition"
                                >
                                    Isi Sisa (Rp {{ number_format($remaining, 0, ',', '.') }})
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Jenis Transaksi *</label>
                                <select name="jenis" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-medium">
                                    <option value="pelunasan">Pelunasan</option>
                                    <option value="dp">Tambahan DP</option>
                                    <option value="refund">Refund Selisih</option>
                                    <option value="deposit_masuk">Deposit Masuk</option>
                                    <option value="deposit_kembali">Deposit Kembali</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Nominal (Rp) *</label>
                                <input type="number" name="nominal" x-model="nominal" min="1" required placeholder="cth. 1500000" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-bold tabular-nums">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Tanggal Bayar *</label>
                                <input type="date" name="tanggal_bayar" value="{{ $today }}" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Catatan Transaksi</label>
                                <input type="text" name="catatan" placeholder="opsional, cth. Transfer lunas" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs">
                            </div>
                        </div>

                        <x-admin.bank-select
                            :accounts="$bankAccounts"
                            name="rekening_tujuan"
                            label="Rekening Tujuan / Sumber"
                            :compact="true"
                        />

                        <x-admin.file-upload
                            name="bukti"
                            label="Bukti Transfer / Kwitansi (opsional)"
                            hint="Unggah bukti bayar (JPG, PNG, WebP maks. 5 MB)"
                        />

                        <button type="submit" class="w-full py-2.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                            Simpan Transaksi
                        </button>
                    </form>

                    {{-- Kode Booking --}}
                    <form action="{{ route('admin.bookings.issue-code', $booking) }}" method="POST" class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] space-y-2">
                        @csrf
                        <label class="block text-xs font-bold text-[#16231D]">{{ $booking->kode_booking ? 'Ubah Kode Booking (Manual)' : 'Terbitkan Kode Booking' }}</label>
                        <div class="flex gap-2">
                            <input type="text" name="kode_booking" value="{{ $booking->kode_booking }}" placeholder="Kosongkan = auto DNG-YYMMDD-XXXX" class="flex-1 min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-mono font-semibold uppercase">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer">{{ $booking->kode_booking ? 'Simpan' : 'Buat Kode' }}</button>
                        </div>
                    </form>
                @endif

                {{-- Reschedule --}}
                @if ($booking->status === \App\Enums\BookingStatus::Terkonfirmasi)
                    <form action="{{ route('admin.bookings.reschedule', $booking) }}" method="POST" class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] space-y-2.5">
                        @csrf
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#16231D]">Reschedule Jadwal (Maks. H-7)</span>
                            @if (!$canReschedule)
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">Lewat H-7</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-semibold text-[#6B705C] mb-1">Check-in Baru</label>
                                <input type="date" name="checkin_date" required @disabled(!$canReschedule) class="w-full min-h-[38px] px-2.5 rounded-xl border border-[#D8CEBC] bg-white text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-[#6B705C] mb-1">Check-out Baru</label>
                                <input type="date" name="checkout_date" required @disabled(!$canReschedule) class="w-full min-h-[38px] px-2.5 rounded-xl border border-[#D8CEBC] bg-white text-xs tabular-nums">
                            </div>
                        </div>
                        <button type="submit" @disabled(!$canReschedule) class="w-full py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#EFE8DA] disabled:opacity-45 text-[#16231D] text-xs font-semibold transition cursor-pointer">
                            Proses Pindah Tanggal
                        </button>
                    </form>
                @endif

                {{-- Batalkan / Kedaluwarsa --}}
                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Dibatalkan))
                    <details class="rounded-2xl bg-rose-50/70 border border-rose-200 overflow-hidden group">
                        <summary class="px-4 py-3 text-xs font-bold text-rose-900 cursor-pointer flex items-center justify-between list-none">
                            <span>Batalkan Booking &amp; Lepas Tanggal</span>
                            <span class="text-[11px] font-semibold text-rose-700 group-open:rotate-180 transition-transform">&darr;</span>
                        </summary>
                        <form action="{{ route('admin.bookings.cancel', $booking) }}" method="POST" class="px-4 pb-4 space-y-2.5 border-t border-rose-200/70 pt-3" onsubmit="return confirm('Batalkan booking ini dan lepas tanggal?')" x-data="{ by: 'tamu' }">
                            @csrf
                            <select name="cancelled_by" x-model="by" class="w-full min-h-[38px] px-3 rounded-xl border border-rose-200 bg-white text-xs">
                                <option value="tamu">Pembatalan oleh Tamu (Est. Refund: Rp {{ number_format($autoRefundGuest, 0, ',', '.') }})</option>
                                <option value="pengelola">Pembatalan oleh Pengelola (Refund 100%: Rp {{ number_format($autoRefundHost, 0, ',', '.') }})</option>
                            </select>
                            <input type="number" name="custom_refund_nominal" min="0" placeholder="Custom refund Rp (kosong = otomatis H-7)" class="w-full min-h-[38px] px-3 rounded-xl border border-rose-200 bg-white text-xs tabular-nums">
                            <input type="text" name="alasan" required placeholder="Alasan pembatalan (wajib)" class="w-full min-h-[38px] px-3 rounded-xl border border-rose-200 bg-white text-xs">
                            <button type="submit" class="w-full py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer">
                                Konfirmasi Pembatalan
                            </button>
                        </form>
                    </details>
                @endif

                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Kedaluwarsa))
                    <form action="{{ route('admin.bookings.expire', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#5C6B63] transition cursor-pointer">
                            Tandai Kedaluwarsa (DP Tidak Masuk)
                        </button>
                    </form>
                @endif

                @if ($booking->status->isTerminal())
                    <div class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] text-xs text-[#4A5043] leading-relaxed">
                        Booking berstatus final (<strong class="text-[#16231D]">{{ $booking->status->label() }}</strong>) &mdash; jadwal sewa telah ditutup. Mutasi deposit kerusakan atau catatan internal masih dapat dikelola dari panel di samping.
                    </div>
                @endif
            </section>

            {{-- Dokumen KTP Terenkripsi --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-[#16231D]">Dokumen KTP Tamu</h2>
                        <p class="text-[11px] text-[#6B705C]">Disimpan terenkripsi privat dengan log audit akses.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">Terenkripsi</span>
                </div>

                <form action="{{ route('admin.documents.store') }}" method="POST" enctype="multipart/form-data" class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] space-y-3">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    @if ($booking->guest_id)
                        <input type="hidden" name="guest_id" value="{{ $booking->guest_id }}">
                    @endif

                    <div>
                        <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Jenis Dokumen</label>
                        <select name="jenis" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-medium">
                            <option value="ktp">KTP Penyewa</option>
                            <option value="lainnya">Dokumen Identitas Lainnya</option>
                        </select>
                    </div>

                    <x-admin.file-upload
                        name="file"
                        label="Unggah Foto KTP / Identitas"
                        hint="Foto KTP jelas (JPG, PNG, WebP maks. 5 MB)"
                        :required="true"
                    />

                    <button type="submit" class="w-full py-2.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                        Unggah &amp; Enkripsi Dokumen
                    </button>
                </form>

                <div class="space-y-2 text-xs">
                    @forelse ($documents as $doc)
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-[#16231D] uppercase">{{ $doc->jenis }} &middot; Terenkripsi</div>
                                <div class="text-[11px] text-[#6B705C] truncate">Diunggah {{ $doc->created_at->format('d M Y H:i') }} oleh {{ $doc->uploader?->name ?: 'Admin' }}</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="openViewer(@js($signedDocUrls[$doc->id]), @js('Dokumen ' . strtoupper($doc->jenis) . ' — ' . $booking->displayGuestName()))"
                                    class="px-3 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-[11px] font-semibold cursor-pointer transition"
                                >
                                    Pratinjau
                                </button>
                                <a href="{{ $signedDocUrls[$doc->id] }}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-full border border-[#D8CEBC] bg-white text-[#4A5043] text-[11px] font-semibold">&nearr;</a>
                                @if (auth()->user()->isOwner())
                                    <form action="{{ route('admin.documents.destroy', $doc) }}" method="POST" onsubmit="return confirm('Hapus dokumen KTP ini permanen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2 py-1 text-rose-600 hover:underline text-[11px] font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#8A8F84] text-center py-2">Belum ada dokumen KTP diunggah.</p>
                    @endforelse
                </div>
            </section>

            {{-- Catatan Internal & Log Booking --}}
            <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
                <form action="{{ route('admin.bookings.note.update', $booking) }}" method="POST" class="space-y-2.5">
                    @csrf @method('PATCH')
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-[#16231D]">Catatan Internal Admin</label>
                        @if (filled($booking->catatan_internal))
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-semibold">Tersimpan</span>
                        @endif
                    </div>

                    @if (filled($booking->catatan_internal))
                        <div class="p-3 rounded-2xl bg-[#FAF2E3]/70 border border-[#EAD49B] text-xs text-[#16231D] leading-relaxed whitespace-pre-line">
                            {{ $booking->catatan_internal }}
                        </div>
                    @endif

                    <textarea name="catatan_internal" rows="2" placeholder="Catatan operasional khusus tim pengelola..." class="w-full px-3.5 py-2.5 rounded-2xl border border-[#D8CEBC] text-xs">{{ $booking->catatan_internal }}</textarea>
                    <button type="submit" class="px-4 py-2 rounded-full border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#EFE8DA] text-[#16231D] text-xs font-semibold transition cursor-pointer">Simpan Catatan</button>
                </form>

                <div class="pt-4 border-t border-[#EFE8DA]">
                    <div class="text-xs font-bold text-[#16231D] mb-2.5">Riwayat Perubahan Booking</div>
                    <div class="space-y-2.5 text-[11px] text-[#4A5043] max-h-64 overflow-y-auto pr-1">
                        @forelse ($logs as $log)
                            @php $fmt = \App\Support\ActivityLogFormatter::format($log); @endphp
                            <div class="p-3 rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $fmt['badge_class'] }}">
                                        {{ $fmt['category_label'] }}
                                    </span>
                                    <span class="text-[10px] text-[#8A8F84] tabular-nums">{{ $log->created_at->format('d M Y H:i') }}</span>
                                </div>
                                <div class="font-semibold text-[#16231D]">{{ $fmt['title'] }}</div>
                                @if ($fmt['summary'])
                                    <div class="text-[11px] text-[#4A5043] leading-snug">{{ $fmt['summary'] }}</div>
                                @endif
                                <div class="text-[10px] text-[#8A8F84]">Oleh {{ $log->user?->name ?: 'Tamu / Sistem' }}</div>
                            </div>
                        @empty
                            <div class="text-[#8A8F84]">Belum ada log perubahan.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Modal Pratinjau Bukti Transfer / Dokumen KTP On-Demand --}}
    <div
        x-show="viewerOpen"
        x-cloak
        @click="closeViewer()"
        class="fixed inset-0 z-[90] bg-[#0B1712]/80 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="relative max-w-3xl w-full bg-white rounded-3xl p-4 shadow-2xl space-y-3" @click.stop>
            <div class="flex items-center justify-between gap-3 pb-2 border-b border-[#ECE4D4]">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-[#16231D] truncate" x-text="viewerTitle"></div>
                    <div class="text-[10px] text-[#6B705C]">Tautan bertanda tangan privat (berlaku 5 menit)</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="viewerUrl" target="_blank" rel="noopener" class="px-3 py-1 rounded-full bg-[#FAF2E3] border border-[#DFC79A] text-[11px] font-semibold text-[#7A5311]">Buka Tab Baru &nearr;</a>
                    <button type="button" @click="closeViewer()" class="w-8 h-8 rounded-full bg-[#F5EFE6] hover:bg-[#172A22] hover:text-white text-base font-bold flex items-center justify-center cursor-pointer transition">&times;</button>
                </div>
            </div>
            <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] overflow-hidden flex items-center justify-center min-h-[240px]">
                <template x-if="viewerUrl">
                    <img :src="viewerUrl" alt="Pratinjau Dokumen" class="w-full max-h-[75vh] object-contain">
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
