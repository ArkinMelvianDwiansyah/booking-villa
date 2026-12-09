@extends('layouts.admin')

@section('title', 'Detail Booking ' . ($booking->kode_booking ?: $booking->draft_token))

@section('content')
<div class="max-w-6xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Kembali ke Daftar Booking</a>
            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                <h1 class="font-serif text-2xl font-bold">{{ $booking->kode_booking ?: $booking->draft_token }}</h1>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-800 text-white">{{ $booking->status->label() }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-900">Bayar: {{ $booking->status_pembayaran->label() }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Deposit: {{ $booking->deposit_status->label() }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                ID Draft: <span class="font-mono">{{ $booking->draft_token }}</span> &middot; Sumber: {{ strtoupper($booking->sumber) }} &middot; Dibuat {{ $booking->created_at->format('d M Y H:i') }} WIB
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($booking->displayGuestWa())
                <a href="{{ $guestWaUrl }}" target="_blank" rel="noopener" class="px-4 py-2.5 min-h-[42px] rounded-xl bg-[#16A34A] text-white text-xs font-semibold flex items-center">
                    Chat Tamu via WA &nearr;
                </a>
            @endif
            @if (auth()->user()->isOwner() && !$booking->status->locksDates())
                <form action="{{ route('admin.bookings.destroy', $booking) }}" method="POST" onsubmit="return confirm('Hapus booking ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3.5 py-2.5 min-h-[42px] rounded-xl border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50">
                        Hapus (Owner)
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Peringatan Tumpang Tindih / Kapasitas --}}
    @if ($overlappingCount > 0 && !$booking->status->locksDates())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800">
            <strong>Peringatan Tumpang Tindih:</strong> Terdapat <strong>{{ $overlappingCount }}</strong> booking draft/menunggu pembayaran lain untuk villa dan rentang tanggal yang bersinggungan. Pastikan tanggal masih kosong sebelum memberi instruksi DP.
        </div>
    @endif

    @if ($booking->villa && $booking->jumlah_tamu > $booking->villa->kapasitas_tamu)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-sm text-amber-900">
            <strong>Tamu Melebihi Kapasitas Standar:</strong> {{ $booking->jumlah_tamu }} tamu (standar villa {{ $booking->villa->kapasitas_tamu }} tamu). Catat kesepakatan tarif tambahan di kolom <em>Biaya Tambahan</em>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri (7 cols) --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Info Villa, Jadwal & Tamu --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <div class="text-xs text-slate-500">Villa &amp; Jadwal</div>
                        <div class="font-bold text-base mt-0.5">{{ $booking->villa?->nama }}</div>
                        <div class="tabular-nums mt-1">{{ $booking->checkin_date->translatedFormat('d M Y') }} ({{ str_replace(':', '.', substr((string) ($booking->villa?->jam_checkin ?? '14:00:00'), 0, 5)) }} WIB) &ndash; {{ $booking->checkout_date->translatedFormat('d M Y') }} ({{ str_replace(':', '.', substr((string) ($booking->villa?->jam_checkout ?? '12:00:00'), 0, 5)) }} WIB)</div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $booking->malam }} malam &middot; {{ $booking->jumlah_tamu }} tamu</div>
                        @if ($booking->batas_pelunasan_at)
                            <div class="text-xs text-slate-500 mt-1">Batas Pelunasan: <strong>{{ $booking->batas_pelunasan_at->format('d M Y') }}</strong></div>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Data Tamu</div>
                        <div class="font-bold text-base mt-0.5">
                            @if ($booking->guest)
                                <a href="{{ route('admin.guests.show', $booking->guest) }}" class="text-[#A8763E] hover:underline">{{ $booking->displayGuestName() }}</a>
                            @else
                                {{ $booking->displayGuestName() }}
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 mt-1">WA: {{ $booking->displayGuestWa() }}</div>
                        @if ($booking->catatan_tamu)
                            <div class="mt-2 p-2.5 rounded-lg bg-slate-50 border border-[#E3DCCE] text-xs">
                                <strong>Catatan Tamu:</strong> {{ $booking->catatan_tamu }}
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Keuangan Sewa (Biaya Tambahan + Biaya Admin) --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-4">
                <h2 class="font-serif text-lg font-bold">Keuangan Sewa</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm tabular-nums bg-slate-50 p-4 rounded-xl border border-[#E3DCCE]">
                    <div>
                        <div class="text-xs text-slate-500">Sewa ({{ $booking->malam }} mlm)</div>
                        <div class="font-semibold">Rp {{ number_format($booking->harga_sewa_snapshot, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Biaya Tambahan</div>
                        <div class="font-semibold">Rp {{ number_format($booking->biaya_tambahan, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Biaya Admin</div>
                        <div class="font-semibold">Rp {{ number_format($booking->biaya_admin, 0, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Total Tagihan</div>
                        <div class="font-bold text-base">Rp {{ number_format($booking->total, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-span-2">
                        <div class="text-xs text-slate-500">Total Sewa Terbayar</div>
                        <div class="font-bold text-emerald-700">Rp {{ number_format($paidRental, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-span-2">
                        <div class="text-xs text-slate-500">Sisa Pelunasan</div>
                        <div class="font-bold text-[#A8763E]">Rp {{ number_format($remaining, 0, ',', '.') }}</div>
                    </div>
                </div>

                @if (!$booking->status->isTerminal())
                    <form action="{{ route('admin.bookings.fees.update', $booking) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end pt-2">
                        @csrf @method('PATCH')
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">Biaya Tambahan (Rp)</label>
                            <input type="number" name="biaya_tambahan" min="0" value="{{ $booking->biaya_tambahan }}" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">Ket. Extra Bed / Tamu</label>
                            <input type="text" name="catatan_biaya_tambahan" value="{{ $booking->catatan_biaya_tambahan }}" class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">Biaya Admin (Rp)</label>
                            <input type="number" name="biaya_admin" min="0" value="{{ $booking->biaya_admin }}" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 text-xs">
                        </div>
                        <button type="submit" class="min-h-[38px] px-4 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan Biaya</button>
                    </form>
                @endif
            </section>

            {{-- Jaminan Kerusakan (Terpisah dari Omzet) --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-lg font-bold">Jaminan Kerusakan (Deposit)</h2>
                    <span class="text-[11px] text-slate-500">*Terpisah dari total sewa &amp; omzet</span>
                </div>
                <form action="{{ route('admin.bookings.deposit.update', $booking) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Nominal Deposit (Rp)</label>
                        <input type="number" name="deposit_nominal" min="0" value="{{ $booking->deposit_nominal }}" class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Status Deposit</label>
                        <select name="deposit_status" class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                            @foreach (\App\Enums\DepositStatus::cases() as $ds)
                                <option value="{{ $ds->value }}" @selected($booking->deposit_status === $ds)>{{ $ds->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Catatan (potongan/dll)</label>
                        <input type="text" name="deposit_catatan" value="{{ $booking->deposit_catatan }}" class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 text-xs">
                    </div>
                    <button type="submit" class="min-h-[38px] px-4 rounded-lg border border-slate-300 hover:bg-slate-50 text-xs font-semibold">Update Deposit</button>
                </form>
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
                class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3"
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
                    <h2 class="font-serif text-lg font-bold">Kirim / Salin Pesan WA ke Tamu</h2>
                    <select x-model="code" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-medium">
                        <option value="b1">B1 · Tanggal tersedia &amp; instruksi DP</option>
                        <option value="b2">B2 · Tanggal tidak tersedia</option>
                        <option value="b3">B3 · DP diterima + Kode Booking</option>
                        <option value="b4">B4 · Pengingat pelunasan H-7</option>
                        <option value="b5">B5 · Pelunasan diterima</option>
                        <option value="b6">B6 · Info check-in &amp; minta foto KTP (H-1)</option>
                        <option value="b7">B7 · Reschedule disetujui</option>
                        <option value="b8">B8 · Reschedule ditolak (lewat H-7)</option>
                        <option value="b9">B9 · Pembatalan sampai H-7 (refund)</option>
                        <option value="b10">B10 · Pembatalan lewat H-7 (hangus)</option>
                        <option value="b11">B11 · DP tidak diterima sampai batas waktu</option>
                        <option value="b12">B12 · Pembatalan oleh pengelola</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2" x-show="['b2','b7','b12'].includes(code)" x-cloak>
                    <input x-show="code === 'b2'" type="text" x-model="alternatif" @input.debounce.300ms="loadTemplate()" placeholder="Alternatif kosong (B2)" class="min-h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs">
                    <input x-show="code === 'b7'" type="text" x-model="catatanSelisih" @input.debounce.300ms="loadTemplate()" placeholder="Catatan selisih harga (B7)" class="min-h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs">
                    <input x-show="code === 'b12'" type="text" x-model="alasan" @input.debounce.300ms="loadTemplate()" placeholder="Alasan pembatalan (B12)" class="min-h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs">
                </div>

                <textarea x-model="message" rows="6" class="w-full p-3 rounded-xl border border-slate-300 bg-slate-50 text-xs leading-relaxed"></textarea>
                <div class="flex flex-wrap gap-2">
                    <a :href="waHref" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl bg-[#16A34A] text-white text-xs font-semibold">Buka WhatsApp &nearr;</a>
                    <button type="button" @click="copyText()" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold hover:bg-slate-50">Salin Teks</button>
                </div>
            </section>

            {{-- Riwayat Pembayaran --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3">
                <h2 class="font-serif text-lg font-bold">Riwayat Pembayaran &amp; Mutasi</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($booking->payments as $p)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ $p->jenis->label() }} &middot; Rp {{ number_format($p->nominal, 0, ',', '.') }}</div>
                                <div class="text-slate-500">{{ $p->tanggal_bayar->format('d M Y') }} @if($p->rekening_tujuan) &middot; {{ $p->rekening_tujuan }} @endif @if($p->catatan) &middot; {{ $p->catatan }} @endif</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-slate-400">{{ $p->recorder?->name }}</span>
                                @if (isset($signedProofUrls[$p->id]))
                                    <a href="{{ $signedProofUrls[$p->id] }}" target="_blank" class="text-[#A8763E] font-semibold hover:underline">Lihat Bukti 🔒</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada catatan pembayaran.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Kolom Kanan: Panel Aksi Operasional & KTP (5 cols) --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Aksi Status & Penguncian Tanggal --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-4">
                <h2 class="font-serif text-lg font-bold">Aksi Booking</h2>

                @if ($booking->status === \App\Enums\BookingStatus::Draft)
                    <form action="{{ route('admin.bookings.waiting', $booking) }}" method="POST" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-2.5">
                        @csrf
                        <div class="text-xs font-bold text-amber-900">1. Tetapkan Menunggu Pembayaran DP</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-0.5">Target DP (Rp)</label>
                                <input type="number" name="dp_nominal" value="{{ $booking->dp_nominal }}" class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-0.5">Batas Waktu DP</label>
                                <input type="datetime-local" name="batas_dp_at" value="{{ now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i') }}" class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-amber-600 text-white text-xs font-semibold">Set Menunggu Pembayaran</button>
                    </form>
                @endif

                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Terkonfirmasi))
                    <form action="{{ route('admin.bookings.confirm-dp', $booking) }}" method="POST" enctype="multipart/form-data" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2.5">
                        @csrf
                        <div class="text-xs font-bold text-emerald-900">Catat DP &amp; Kunci Tanggal</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-0.5">Nominal Masuk (Rp) *</label>
                                <input type="number" name="nominal" min="1" value="{{ $booking->dp_nominal > 0 ? $booking->dp_nominal : $booking->total }}" required class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] text-slate-600 mb-0.5">Tanggal Bayar *</label>
                                <input type="date" name="tanggal_bayar" value="{{ $today }}" required class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            </div>
                        </div>
                        <input type="text" name="rekening_tujuan" placeholder="Rekening tujuan (mis. BCA)" value="{{ $bankAccounts[0]['bank'] ?? '' }}" class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        <div>
                            <label class="block text-[11px] text-slate-600 mb-0.5">Bukti Transfer (opsional, terenkripsi)</label>
                            <input type="file" name="bukti" accept="image/*" class="w-full text-xs">
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-xs">
                            <input type="checkbox" name="issue_code" value="1" checked>
                            <span>Sekaligus terbitkan kode booking</span>
                        </label>
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold">Konfirmasi DP &amp; Kunci Tanggal</button>
                    </form>
                @endif

                @if ($booking->status->locksDates())
                    {{-- Kode Booking --}}
                    <form action="{{ route('admin.bookings.issue-code', $booking) }}" method="POST" class="p-3.5 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-2">
                        @csrf
                        <div class="text-xs font-bold">{{ $booking->kode_booking ? 'Ubah Kode Booking (Manual)' : 'Terbitkan Kode Booking' }}</div>
                        <div class="flex gap-2">
                            <input type="text" name="kode_booking" value="{{ $booking->kode_booking }}" placeholder="Kosongkan = auto DNG-YYMMDD-XXXX" class="flex-1 min-h-[36px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs uppercase">
                            <button type="submit" class="px-3 py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">{{ $booking->kode_booking ? 'Simpan' : 'Buat Kode' }}</button>
                        </div>
                    </form>

                    {{-- Catat Pelunasan / Transaksi Lain --}}
                    <form action="{{ route('admin.bookings.payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="p-3.5 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-2.5">
                        @csrf
                        <div class="text-xs font-bold">Catat Pelunasan / Refund / Deposit</div>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="jenis" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                                <option value="pelunasan">Pelunasan</option>
                                <option value="dp">Tambahan DP</option>
                                <option value="refund">Refund Selisih</option>
                                <option value="deposit_masuk">Deposit Masuk</option>
                                <option value="deposit_kembali">Deposit Kembali</option>
                            </select>
                            <input type="number" name="nominal" min="1" value="{{ $remaining > 0 ? $remaining : '' }}" required placeholder="Nominal (Rp)" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="tanggal_bayar" value="{{ $today }}" required class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            <input type="text" name="rekening_tujuan" placeholder="Rekening" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        </div>
                        <input type="text" name="catatan" placeholder="Catatan transaksi" class="w-full min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        <input type="file" name="bukti" accept="image/*" class="w-full text-xs">
                        <button type="submit" class="w-full py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan Transaksi</button>
                    </form>

                    {{-- Check-in / Selesai --}}
                    <div class="flex gap-2">
                        @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::CheckIn))
                            <form action="{{ route('admin.bookings.checkin', $booking) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 text-white text-xs font-semibold">Tandai Check-in</button>
                            </form>
                        @endif
                        @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Selesai))
                            <form action="{{ route('admin.bookings.complete', $booking) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 text-white text-xs font-semibold">Tandai Selesai</button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- Reschedule --}}
                @if ($booking->status === \App\Enums\BookingStatus::Terkonfirmasi)
                    <form action="{{ route('admin.bookings.reschedule', $booking) }}" method="POST" class="p-3.5 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-2">
                        @csrf
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold">Reschedule (Maks. H-7)</span>
                            @if (!$canReschedule)
                                <span class="text-[11px] font-semibold text-red-600">Lewat H-7</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="checkin_date" required @disabled(!$canReschedule) class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            <input type="date" name="checkout_date" required @disabled(!$canReschedule) class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        </div>
                        <button type="submit" @disabled(!$canReschedule) class="w-full py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-50 text-xs font-semibold">Proses Pindah Tanggal</button>
                    </form>
                @endif

                {{-- Batalkan / Kedaluwarsa --}}
                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Dibatalkan))
                    <form action="{{ route('admin.bookings.cancel', $booking) }}" method="POST" class="p-3.5 rounded-xl bg-red-50 border border-red-200 space-y-2" onsubmit="return confirm('Batalkan booking ini dan lepas tanggal?')" x-data="{ by: 'tamu' }">
                        @csrf
                        <div class="text-xs font-bold text-red-900">Batalkan Booking</div>
                        <select name="cancelled_by" x-model="by" class="w-full min-h-[36px] px-2 rounded-lg border border-red-200 bg-white text-xs">
                            <option value="tamu">Pembatalan oleh Tamu (Est. Refund: Rp {{ number_format($autoRefundGuest, 0, ',', '.') }})</option>
                            <option value="pengelola">Pembatalan oleh Pengelola (Refund 100%: Rp {{ number_format($autoRefundHost, 0, ',', '.') }})</option>
                        </select>
                        <input type="number" name="custom_refund_nominal" min="0" placeholder="Custom refund Rp (kosong = otomatis H-7)" class="w-full min-h-[36px] px-2 rounded-lg border border-red-200 bg-white text-xs">
                        <input type="text" name="alasan" required placeholder="Alasan pembatalan (wajib)" class="w-full min-h-[36px] px-2 rounded-lg border border-red-200 bg-white text-xs">
                        <button type="submit" class="w-full py-2 rounded-lg bg-red-600 text-white text-xs font-semibold">Batalkan Booking</button>
                    </form>
                @endif

                @if ($booking->status->canTransitionTo(\App\Enums\BookingStatus::Kedaluwarsa))
                    <form action="{{ route('admin.bookings.expire', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Tandai Kedaluwarsa (DP Tidak Masuk)
                        </button>
                    </form>
                @endif

                @if ($booking->status->isTerminal())
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-[#E3DCCE] text-xs text-slate-600">
                        Booking berstatus final (<strong>{{ $booking->status->label() }}</strong>) &mdash; jadwal sewa telah selesai/ditutup. Mutasi deposit kerusakan atau catatan internal masih dapat dikelola dari panel di samping.
                    </div>
                @endif
            </section>

            {{-- Dokumen KTP Terenkripsi --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3">
                <h2 class="font-serif text-lg font-bold">Dokumen KTP Tamu 🔒</h2>
                <form action="{{ route('admin.documents.store') }}" method="POST" enctype="multipart/form-data" class="p-3 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-2">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    @if ($booking->guest_id)
                        <input type="hidden" name="guest_id" value="{{ $booking->guest_id }}">
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <select name="jenis" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                            <option value="ktp">KTP Penyewa</option>
                            <option value="lainnya">Dokumen Lainnya</option>
                        </select>
                        <input type="file" name="file" accept="image/*" required class="text-xs">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Unggah &amp; Enkripsi KTP</button>
                </form>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($documents as $doc)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold uppercase">{{ $doc->jenis }} &middot; 🔒 Terenkripsi</div>
                                <div class="text-slate-500">Diunggah {{ $doc->created_at->format('d M Y H:i') }} oleh {{ $doc->uploader?->name ?: 'Admin' }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ $signedDocUrls[$doc->id] }}" target="_blank" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold">Lihat</a>
                                @if (auth()->user()->isOwner())
                                    <form action="{{ route('admin.documents.destroy', $doc) }}" method="POST" onsubmit="return confirm('Hapus dokumen KTP ini permanen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada dokumen KTP diunggah.</p>
                    @endforelse
                </div>
            </section>

            {{-- Catatan Internal & Log Booking --}}
            <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-4">
                <form action="{{ route('admin.bookings.note.update', $booking) }}" method="POST" class="space-y-2">
                    @csrf @method('PATCH')
                    <label class="block text-xs font-bold">Catatan Internal Admin</label>
                    <textarea name="catatan_internal" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">{{ $booking->catatan_internal }}</textarea>
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold">Simpan Catatan</button>
                </form>

                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold mb-2.5">Riwayat Perubahan Booking</div>
                    <div class="space-y-2.5 text-[11px] text-slate-600 max-h-64 overflow-y-auto pr-1">
                        @forelse ($logs as $log)
                            @php $fmt = \App\Support\ActivityLogFormatter::format($log); @endphp
                            <div class="p-2.5 rounded-xl bg-[#FAF8F4] border border-[#E7E2D6] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $fmt['badge_class'] }}">
                                        {{ $fmt['category_label'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 tabular-nums">{{ $log->created_at->format('d M Y H:i') }}</span>
                                </div>
                                <div class="font-semibold text-[#16231D]">{{ $fmt['title'] }}</div>
                                @if ($fmt['summary'])
                                    <div class="text-[11px] text-slate-600 leading-snug">{{ $fmt['summary'] }}</div>
                                @endif
                                <div class="text-[10px] text-slate-400">Oleh {{ $log->user?->name ?: 'Tamu / Sistem' }}</div>
                            </div>
                        @empty
                            <div class="text-slate-400">Belum ada log perubahan.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
