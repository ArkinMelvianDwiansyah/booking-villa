@extends('layouts.admin')

@section('title', 'Kelola Villa')

@section('content')
<div data-tour="villas-header" class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="font-serif text-2xl font-bold">Daftar Villa</h1>
        <p class="text-xs text-slate-500 mt-0.5">Setiap villa disewakan utuh dan memiliki kalender harga masing-masing.</p>
    </div>
    <a href="{{ route('admin.villas.create') }}" class="inline-flex items-center px-4 py-2.5 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">
        + Tambah Villa
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-5">
    @foreach ($villas as $villa)
        <div class="bg-white rounded-2xl border border-[#E3DCCE] overflow-hidden shadow-sm flex flex-col">
            <div class="aspect-[4/3] w-full overflow-hidden bg-slate-100 relative shrink-0">
                @if ($villa->coverPhoto)
                    <img src="{{ asset('storage/' . $villa->coverPhoto->thumb_path) }}" alt="{{ $villa->nama }}" class="absolute inset-0 w-full h-full object-cover">
                @endif
                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-xs font-semibold {{ $villa->status->value === 'aktif' ? 'bg-emerald-600 text-white' : 'bg-slate-700 text-white' }}">
                    {{ $villa->status->label() }}
                </span>
            </div>
            <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                <div>
                    <h2 class="font-serif text-lg font-bold">{{ $villa->nama }}</h2>
                    <div class="text-xs text-slate-500 mt-1">
                        Kapasitas {{ $villa->kapasitas_tamu }} tamu &middot; {{ $villa->photos_count }} foto &middot; {{ $villa->published_reviews_count }} ulasan
                    </div>
                    <div class="text-sm font-semibold mt-2 tabular-nums">
                        Weekday Rp {{ number_format($villa->harga_weekday, 0, ',', '.') }} / Weekend Rp {{ number_format($villa->harga_weekend, 0, ',', '.') }}
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <a href="{{ route('admin.villas.edit', $villa) }}" class="flex-1 text-center px-3 py-2 rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">
                        Kelola Villa, Foto &amp; Harga
                    </a>
                    @if ($villa->status->value === 'aktif')
                        <a href="{{ route('villas.show', $villa->slug) }}" target="_blank" class="px-3 py-2 rounded-xl border border-[#E3DCCE] text-xs font-semibold">Publik &nearr;</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
