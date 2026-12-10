@extends('layouts.admin')

@section('title', 'Daftar Booking')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8763E]">Manajemen Pemesanan</p>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#16231D] mt-0.5">Daftar Booking</h1>
            <p class="text-xs text-[#5C6B63] mt-0.5">Cari dan kelola seluruh pesanan tamu berdasarkan nama, nomor WA, ID Draft, atau kode booking.</p>
        </div>
        <a href="{{ route('admin.bookings.create') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 min-h-[44px] rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs sm:text-sm font-semibold transition shadow-xs">
            <span>+ Buat Booking Manual</span>
        </a>
    </div>

    {{-- Filter Cepat Berdasarkan Status --}}
    <div class="flex flex-wrap items-center gap-2">
        @php
            $statusTabs = [
                '' => 'Semua Aktif',
                'draft' => 'Draft',
                'menunggu_pembayaran' => 'Menunggu DP',
                'terkonfirmasi' => 'Terkonfirmasi',
                'check_in' => 'Check-in',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
            ];
        @endphp
        @foreach ($statusTabs as $val => $lbl)
            @php
                $isActive = (string) $filters['status'] === (string) $val;
                $tabParams = array_filter([
                    'q' => $filters['q'],
                    'status' => $val,
                    'payment_status' => $filters['payment_status'],
                    'villa_id' => $filters['villa_id'],
                    'stale_drafts' => $filters['stale_drafts'] ? '1' : null,
                ], fn ($v) => $v !== '' && $v !== null);
            @endphp
            <a
                href="{{ route('admin.bookings.index', $tabParams) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $isActive ? 'bg-[#172A22] text-white border-[#172A22] shadow-2xs' : 'bg-white text-[#4A5043] border-[#DFD6C4] hover:bg-[#FAF6EE]' }}"
            >
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    {{-- Form Filter Lanjutan --}}
    <form action="{{ route('admin.bookings.index') }}" method="GET" class="bg-white rounded-3xl border border-[#E3DCCE] p-4 sm:p-5 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama tamu, nomor WA, atau kode booking..." class="lg:col-span-4 min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] focus:bg-white focus:border-[#172A22] focus:outline-none text-xs sm:text-sm">
        <select name="status" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs sm:text-sm bg-white">
            <option value="">Semua Status Aktif</option>
            @foreach (\App\Enums\BookingStatus::cases() as $st)
                <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs sm:text-sm bg-white">
            <option value="">Semua Status Bayar</option>
            @foreach (\App\Enums\PaymentStatus::cases() as $ps)
                <option value="{{ $ps->value }}" @selected($filters['payment_status'] === $ps->value)>{{ $ps->label() }}</option>
            @endforeach
        </select>
        <select name="villa_id" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-xs sm:text-sm bg-white">
            <option value="">Semua Villa</option>
            @foreach ($villas as $v)
                <option value="{{ $v->id }}" @selected((string) $filters['villa_id'] === (string) $v->id)>{{ $v->nama }}</option>
            @endforeach
        </select>
        <div class="lg:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 min-h-[40px] px-4 rounded-xl bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer">Filter</button>
            <a href="{{ route('admin.bookings.index') }}" class="px-3 min-h-[40px] rounded-xl border border-[#D8CEBC] hover:bg-[#FAF6EE] flex items-center text-xs font-semibold text-[#5C6B63]">Reset</a>
        </div>
        <label class="lg:col-span-12 inline-flex items-center gap-2 text-xs text-[#5C6B63] cursor-pointer">
            <input type="checkbox" name="stale_drafts" value="1" @checked($filters['stale_drafts']) onchange="this.form.submit()" class="rounded border-[#CBBFA8] text-[#172A22]">
            <span>Tampilkan juga draft usang (&gt; 7 hari)</span>
        </label>
    </form>

    {{-- Tabel Daftar Booking --}}
    <div class="bg-white rounded-3xl border border-[#E3DCCE] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF8F4] border-b border-[#E8E0D1] text-[11px] text-[#5C6B63] uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Kode / Draft</th>
                        <th class="px-4 py-3.5">Tamu</th>
                        <th class="px-4 py-3.5">Villa</th>
                        <th class="px-4 py-3.5">Jadwal Menginap</th>
                        <th class="px-4 py-3.5">Total Tagihan</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Bayar &amp; Deposit</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFE8DA]">
                    @forelse ($bookings as $b)
                        <tr class="hover:bg-[#FAF8F4]/80 transition">
                            <td class="px-5 py-3.5 font-semibold whitespace-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="text-[#A8763E] hover:underline font-mono text-xs sm:text-sm">
                                    {{ $b->kode_booking ?: $b->draft_token }}
                                </a>
                                @if ($b->kode_booking)
                                    <div class="text-[10px] text-[#8A8F84] font-mono">{{ $b->draft_token }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-[#16231D]">{{ $b->displayGuestName() }}</div>
                                <div class="text-xs text-[#6B705C] font-mono">{{ $b->displayGuestWa() }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-medium text-[#16231D]">{{ $b->villa?->nama }}</td>
                            <td class="px-4 py-3.5 tabular-nums text-xs whitespace-nowrap">
                                <div class="font-semibold text-[#16231D]">{{ $b->checkin_date->translatedFormat('D, d M') }} &ndash; {{ $b->checkout_date->translatedFormat('D, d M Y') }}</div>
                                <div class="text-[#6B705C]">{{ $b->malam }} malam &middot; {{ $b->jumlah_tamu }} tamu &middot; CI 14.00 / CO 12.00</div>
                            </td>
                            <td class="px-4 py-3.5 font-bold text-[#16231D] tabular-nums whitespace-nowrap">Rp {{ number_format($b->total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $b->status->badgeClass() }}">
                                    {{ $b->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs space-y-1 whitespace-nowrap">
                                <div>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $b->status_pembayaran->badgeClass() }}">
                                        {{ $b->status_pembayaran->label() }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-[#6B705C]">Deposit: {{ $b->deposit_status->label() }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition">
                                    Kelola &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-xs sm:text-sm text-[#6B705C]">
                                Tidak ada booking yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="p-4 border-t border-[#EFE8DA]">{{ $bookings->links() }}</div>
        @endif
    </div>
</div>
@endsection
