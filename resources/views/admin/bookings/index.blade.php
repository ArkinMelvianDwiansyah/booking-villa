@extends('layouts.admin')

@section('title', 'Daftar Booking')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="font-serif text-2xl font-bold">Daftar Booking</h1>
        <p class="text-xs text-slate-500 mt-0.5">Cari berdasarkan nama tamu, nomor WA, ID Draft, atau kode booking.</p>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="inline-flex items-center px-4 py-2.5 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">
        + Buat Booking Manual
    </a>
</div>

<form action="{{ route('admin.bookings.index') }}" method="GET" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-center">
    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama / WA / kode..." class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    <select name="status" class="min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm bg-white">
        <option value="">Semua Status Aktif</option>
        @foreach (\App\Enums\BookingStatus::cases() as $st)
            <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
        @endforeach
    </select>
    <select name="payment_status" class="min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm bg-white">
        <option value="">Semua Bayar</option>
        @foreach (\App\Enums\PaymentStatus::cases() as $ps)
            <option value="{{ $ps->value }}" @selected($filters['payment_status'] === $ps->value)>{{ $ps->label() }}</option>
        @endforeach
    </select>
    <select name="villa_id" class="min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm bg-white">
        <option value="">Semua Villa</option>
        @foreach ($villas as $v)
            <option value="{{ $v->id }}" @selected((string) $filters['villa_id'] === (string) $v->id)>{{ $v->nama }}</option>
        @endforeach
    </select>
    <div class="flex gap-2">
        <button type="submit" class="flex-1 min-h-[40px] px-4 rounded-xl bg-slate-800 text-white text-xs font-semibold">Filter</button>
        <a href="{{ route('admin.bookings.index') }}" class="px-3 min-h-[40px] rounded-xl border border-[#E3DCCE] flex items-center text-xs">Reset</a>
    </div>
    <label class="lg:col-span-6 inline-flex items-center gap-2 text-xs text-slate-600">
        <input type="checkbox" name="stale_drafts" value="1" @checked($filters['stale_drafts']) onchange="this.form.submit()">
        <span>Tampilkan juga draft usang (&gt; 7 hari)</span>
    </label>
</form>

<div class="bg-white rounded-2xl border border-[#E3DCCE] shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode / Draft</th>
                    <th class="px-4 py-3">Tamu</th>
                    <th class="px-4 py-3">Villa</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Bayar &amp; Deposit</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E3DCCE]">
                @forelse ($bookings as $b)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold">
                            <div class="text-[#A8763E]">{{ $b->kode_booking ?: $b->draft_token }}</div>
                            @if ($b->kode_booking)
                                <div class="text-[11px] text-slate-400">{{ $b->draft_token }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $b->displayGuestName() }}</div>
                            <div class="text-xs text-slate-500">{{ $b->displayGuestWa() }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $b->villa?->nama }}</td>
                        <td class="px-4 py-3 tabular-nums text-xs">
                            <div class="font-semibold text-[#16231D]">{{ $b->checkin_date->translatedFormat('D, d M') }} &ndash; {{ $b->checkout_date->translatedFormat('D, d M Y') }}</div>
                            <div class="text-slate-500">{{ $b->malam }} malam &middot; {{ $b->jumlah_tamu }} tamu &middot; CI 14.00 / CO 12.00</div>
                        </td>
                        <td class="px-4 py-3 font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($b->total, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs space-y-1 whitespace-nowrap">
                            <div>
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $b->status_pembayaran->badgeClass() }}">
                                    {{ $b->status_pembayaran->label() }}
                                </span>
                            </div>
                            <div class="text-slate-500">Deposit: {{ $b->deposit_status->label() }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.bookings.show', $b) }}" class="inline-flex px-3 py-1.5 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">Tidak ada booking yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-[#E3DCCE]">{{ $bookings->links() }}</div>
</div>
@endsection
