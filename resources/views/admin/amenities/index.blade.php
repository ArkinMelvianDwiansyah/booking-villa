@extends('layouts.admin')

@section('title', 'Master Fasilitas')

@section('content')
<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="font-serif text-2xl font-bold">Master Fasilitas Villa</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kelola ikon dan nama fasilitas yang dapat dipilih pada setiap villa.</p>
    </div>

    <form action="{{ route('admin.amenities.store') }}" method="POST" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        @csrf
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Fasilitas</label>
            <input type="text" name="nama" required placeholder="Mis. Kolam Air Hangat" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Ikon</label>
            <select name="ikon" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm bg-white">
                @foreach (['flame', 'wifi', 'utensils', 'grill', 'tv', 'car', 'mountain', 'sofa', 'sun', 'fire', 'check'] as $ic)
                    <option value="{{ $ic }}">{{ $ic }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="min-h-[40px] px-4 rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">+ Tambah</button>
    </form>

    <div class="bg-white rounded-2xl border border-[#E3DCCE] overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Fasilitas</th>
                    <th class="px-4 py-3">Ikon</th>
                    <th class="px-4 py-3">Urutan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E3DCCE]">
                @foreach ($amenities as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <div class="flex items-center gap-2">
                                <x-amenity-icon :name="$item->ikon" class="w-4 h-4 text-[#A8763E]" />
                                <span>{{ $item->nama }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $item->ikon }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $item->urutan }}</td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('admin.amenities.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus fasilitas ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
