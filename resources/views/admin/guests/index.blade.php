@extends('layouts.admin')

@section('title', 'Data Tamu & Dokumen')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div data-tour="guests-header" class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-[0.18em] text-[#A8763E] font-semibold">Direktori Penyewa</p>
            <h1 class="font-serif text-2xl md:text-3xl font-semibold text-[#16231D] mt-0.5">Data Tamu &amp; Dokumen</h1>
            <p class="text-xs text-[#5C6B63] mt-0.5">Ringkasan lengkap profil penyewa, jadwal check-in/check-out, pembayaran, status sewa, dan verifikasi KTP.</p>
        </div>
        <form action="{{ route('admin.guests.index') }}" method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / WA / kota..." class="min-h-[40px] px-3.5 rounded-xl border border-[#D8D0C0] bg-white text-xs sm:text-sm focus:border-[#1E4638] focus:outline-none">
            <button type="submit" class="px-4 min-h-[40px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold transition cursor-pointer">Cari</button>
            @if ($search !== '')
                <a href="{{ route('admin.guests.index') }}" class="px-3 min-h-[40px] rounded-xl border border-[#D8D0C0] bg-white flex items-center text-xs font-medium text-[#5C6B63] hover:text-[#16231D]">Reset</a>
            @endif
        </form>
    </div>

    {{-- Ringkasan Tamu --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Total Tamu Terdaftar</div>
            <div class="text-2xl font-bold text-[#16231D] mt-1 tabular-nums">{{ $summary['total_guests'] }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Tamu unik berdasarkan nomor WA</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">KTP Terverifikasi</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ $summary['verified_ktp'] }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Dokumen tersimpan terenkripsi</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Belum Unggah KTP</div>
            <div class="text-2xl font-bold text-amber-700 mt-1 tabular-nums">{{ $summary['missing_ktp'] }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Minta KTP sebelum check-in</div>
        </div>
    </div>

    {{-- Tabel Data Tamu Detail --}}
    <div class="bg-white rounded-2xl border border-[#E3DCCE] resort-card-shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#F9F6F0] text-[11px] tracking-wider text-[#5C6B63] uppercase border-b border-[#E3DCCE]">
                    <tr>
                        <th class="px-4 py-3.5">Tamu &amp; Kontak</th>
                        <th class="px-4 py-3.5">Sewa &amp; Jadwal Check-in / Out</th>
                        <th class="px-4 py-3.5">Pembayaran</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">KTP</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($guests as $guest)
                        @php
                            $latest = $guest->bookings->first();
                            $paid = $latest ? $latest->totalPaidRental() : 0;
                            $remaining = $latest ? $latest->remainingBalance() : 0;
                        @endphp
                        <tr class="hover:bg-[#FAF8F4]/80 transition align-top">
                            {{-- Tamu & Kontak --}}
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-sm text-[#16231D]">{{ $guest->nama }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-[#5C6B63]">
                                    <a href="https://wa.me/{{ $guest->wa_number }}" target="_blank" rel="noopener" class="font-mono text-[#1E4638] hover:underline">
                                        {{ $guest->wa_number }}
                                    </a>
                                    @if ($guest->kota)
                                        <span>&middot;</span>
                                        <span>{{ $guest->kota }}</span>
                                    @endif
                                </div>
                                @if ($guest->email)
                                    <div class="text-[11px] text-[#838E88] mt-0.5">{{ $guest->email }}</div>
                                @endif
                            </td>

                            {{-- Sewa & Jadwal Check-in / Out --}}
                            <td class="px-4 py-3.5">
                                @if ($latest)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('admin.bookings.show', $latest) }}" class="font-bold text-[#A8763E] hover:underline">
                                            {{ $latest->kode_booking ?: $latest->draft_token }}
                                        </a>
                                        <span class="text-[#16231D] font-semibold">&middot; {{ $latest->villa?->nama ?: '-' }}</span>
                                        @if ($guest->bookings_count > 1)
                                            <span class="px-1.5 py-0.5 rounded-full bg-[#EFECE4] text-[10px] font-semibold text-[#3F4643]">
                                                +{{ $guest->bookings_count - 1 }} order lain
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-1 space-y-0.5 text-[11px] text-[#3F4643] tabular-nums">
                                        <div>
                                            <span class="text-[#68706C]">Check-in:</span>
                                            <strong>{{ $latest->checkin_date->translatedFormat('D, d M Y') }}</strong>
                                            <span class="text-[#68706C]">(14.00 WIB)</span>
                                        </div>
                                        <div>
                                            <span class="text-[#68706C]">Check-out:</span>
                                            <strong>{{ $latest->checkout_date->translatedFormat('D, d M Y') }}</strong>
                                            <span class="text-[#68706C]">(12.00 WIB)</span>
                                        </div>
                                        <div class="text-[#68706C]">
                                            {{ $latest->malam }} malam &middot; {{ $latest->jumlah_tamu }} tamu &middot; Sumber: <span class="uppercase">{{ $latest->sumber }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-[#838E88]">Belum ada riwayat sewa</span>
                                @endif
                            </td>

                            {{-- Pembayaran --}}
                            <td class="px-4 py-3.5 tabular-nums whitespace-nowrap">
                                @if ($latest)
                                    <div class="font-bold text-[13px] text-[#16231D]">
                                        Rp {{ number_format($latest->total, 0, ',', '.') }}
                                    </div>
                                    <div class="text-[11px] text-emerald-700 mt-0.5">
                                        Dibayar: Rp {{ number_format($paid, 0, ',', '.') }}
                                    </div>
                                    @if ($remaining > 0)
                                        <div class="text-[11px] text-amber-800 font-medium">
                                            Sisa: Rp {{ number_format($remaining, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <div class="text-[11px] text-emerald-700 font-semibold">
                                            Lunas penuh
                                        </div>
                                    @endif
                                    <div class="mt-1">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $latest->status_pembayaran->badgeClass() }}">
                                            {{ $latest->status_pembayaran->label() }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-[#838E88]">-</span>
                                @endif
                            </td>

                            {{-- Status Booking Berwarna --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($latest)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $latest->status->badgeClass() }}">
                                        {{ $latest->status->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600">
                                        Baru
                                    </span>
                                @endif
                            </td>

                            {{-- Status KTP --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($guest->ktp_documents_count > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-semibold">
                                        &#10004; {{ $guest->ktp_documents_count }} file
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-medium">
                                        Belum ada
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex flex-col items-end gap-1.5">
                                    <a href="{{ route('admin.guests.show', $guest) }}" class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold transition">
                                        Profil &amp; KTP
                                    </a>
                                    @if ($latest)
                                        <a href="{{ route('admin.bookings.show', $latest) }}" class="text-[11px] font-semibold text-[#A8763E] hover:underline">
                                            Kelola Order &rarr;
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[#5C6B63]">Belum ada data tamu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-[#E3DCCE] bg-[#FAF8F4]/50">{{ $guests->links() }}</div>
    </div>
</div>
@endsection
