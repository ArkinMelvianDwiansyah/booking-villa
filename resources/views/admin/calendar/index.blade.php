@extends('layouts.admin')

@section('title', 'Kalender Operasional Villa')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="font-serif text-2xl font-bold">Kalender Operasional Villa</h1>
        <p class="text-xs text-slate-500 mt-0.5">Klik tanggal untuk lihat booking, blok tanggal, atau atur override harga.</p>
    </div>

    <form action="{{ route('admin.calendar.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
        <select name="villa_id" onchange="this.form.submit()" class="min-h-[40px] px-3 rounded-xl border border-slate-300 bg-white text-sm">
            @foreach ($villas as $v)
                <option value="{{ $v->id }}" @selected($selectedVilla?->id === $v->id)>{{ $v->nama }}</option>
            @endforeach
        </select>
        <input type="hidden" name="month" value="{{ $monthStart->format('Y-m') }}">
    </form>
</div>

@if (!$selectedVilla)
    <div class="bg-white rounded-2xl border border-[#E3DCCE] p-8 text-center text-sm text-slate-500">Belum ada data villa.</div>
@else
<div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 md:p-6 shadow-sm" x-data="{ selectedDate: '{{ $monthStart->toDateString() }}' }">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <a href="{{ route('admin.calendar.index', ['villa_id' => $selectedVilla->id, 'month' => $prevMonth]) }}" class="px-3 py-2 rounded-xl border border-[#E3DCCE] text-xs sm:text-sm whitespace-nowrap hover:bg-slate-50">&larr; Sebelumnya</a>
        <h2 class="font-serif text-base sm:text-lg font-bold text-center">{{ $monthStart->translatedFormat('F Y') }}</h2>
        <a href="{{ route('admin.calendar.index', ['villa_id' => $selectedVilla->id, 'month' => $nextMonth]) }}" class="px-3 py-2 rounded-xl border border-[#E3DCCE] text-xs sm:text-sm whitespace-nowrap hover:bg-slate-50">Berikutnya &rarr;</a>
    </div>

    <div class="overflow-x-auto -mx-2 px-2 pb-1">
        <div class="min-w-[600px]">
            <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-slate-500 mb-2">
                <span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span><span>MIN</span>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
        @for ($i = 0; $i < $leadingBlanks; $i++)
            <div class="min-h-[76px] rounded-xl bg-slate-50/50"></div>
        @endfor

        @foreach ($days as $day)
            @php
                $locked = $day['locked_night'];
                $block = $day['block'];
                $pending = $day['pending_bookings'];
                $bgClass = 'bg-white border-[#E3DCCE]';
                if ($locked) {
                    $bgClass = 'bg-emerald-50 border-emerald-300';
                } elseif ($block) {
                    $bgClass = 'bg-slate-200 border-slate-300';
                } elseif ($pending->isNotEmpty()) {
                    $bgClass = 'bg-amber-50 border-amber-300';
                }
            @endphp
            <div @click="selectedDate = '{{ $day['date'] }}'" class="min-h-[76px] p-1.5 rounded-xl border text-xs flex flex-col justify-between cursor-pointer hover:ring-2 hover:ring-[#172A22] {{ $bgClass }}">
                <div class="flex items-center justify-between">
                    <span class="font-bold tabular-nums">{{ $day['day'] }}</span>
                    <span class="text-[10px] text-slate-500 tabular-nums">{{ number_format($day['price'] / 1000, 0) }}rb</span>
                </div>

                @if ($locked)
                    <a href="{{ route('admin.bookings.show', $locked->booking_id) }}" class="mt-1 px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-semibold truncate">
                        {{ $locked->booking?->displayGuestName() ?: 'Booked' }}
                    </a>
                @elseif ($block)
                    <span class="mt-1 px-1.5 py-0.5 rounded bg-slate-600 text-white text-[10px] truncate">
                        Blok: {{ $block->alasan }}
                    </span>
                @elseif ($pending->isNotEmpty())
                    <a href="{{ route('admin.bookings.show', $pending->first()) }}" class="mt-1 px-1.5 py-0.5 rounded bg-amber-500 text-white text-[10px] font-semibold truncate">
                        {{ $pending->count() }} menunggu
                    </a>
                @endif
            </div>
        @endforeach
            </div>
        </div>
    </div>

    <div class="mt-4 pt-3 border-t border-[#E3DCCE] flex flex-wrap gap-4 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-500 inline-block"></span> Terkonfirmasi / Check-in</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-500 inline-block"></span> Draft / Menunggu Bayar</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-500 inline-block"></span> Diblok Admin</span>
    </div>

    {{-- Panel Cepat Blok Tanggal & Override Harga --}}
    <div class="mt-6 pt-5 border-t border-[#E3DCCE] grid grid-cols-1 md:grid-cols-2 gap-6">
        <form action="{{ route('admin.villas.blocks.store', $selectedVilla) }}" method="POST" class="p-4 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-3">
            @csrf
            <h3 class="font-semibold text-sm">Blok Tanggal Manual ({{ $selectedVilla->nama }})</h3>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" x-model="selectedDate" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" x-model="selectedDate" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="alasan" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                    <option value="perawatan">Perawatan</option>
                    <option value="pemilik">Pemakaian Pemilik</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <input type="text" name="catatan" placeholder="Catatan singkat" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan Blok Tanggal</button>
        </form>

        <form action="{{ route('admin.villas.overrides.store', $selectedVilla) }}" method="POST" class="p-4 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-3">
            @csrf
            <h3 class="font-semibold text-sm">Tambah Override Harga Periode</h3>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" x-model="selectedDate" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" x-model="selectedDate" required class="w-full min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <input type="number" name="harga" required min="0" placeholder="Harga/mlm" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                <input type="number" name="min_malam" min="1" max="30" placeholder="Min mlm (ops)" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                <input type="text" name="catatan" placeholder="Keterangan" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Simpan Override Harga</button>
        </form>
    </div>
</div>
@endif
@endsection
