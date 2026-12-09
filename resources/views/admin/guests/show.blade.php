@extends('layouts.admin')

@section('title', 'Profil Tamu: ' . $guest->nama)

@section('content')
<div class="max-w-5xl space-y-6">
    <div>
        <a href="{{ route('admin.guests.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Kembali ke Data Tamu</a>
        <h1 class="font-serif text-2xl font-bold mt-1">{{ $guest->nama }}</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <form action="{{ route('admin.guests.update', $guest) }}" method="POST" class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3">
            @csrf @method('PUT')
            <h2 class="font-serif text-lg font-bold">Profil Tamu</h2>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Nama *</label>
                <input type="text" name="nama" value="{{ old('nama', $guest->nama) }}" required class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Nomor WhatsApp *</label>
                <input type="text" name="wa_number" value="{{ old('wa_number', $guest->wa_number) }}" required class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $guest->email) }}" class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Kota Asal</label>
                    <input type="text" name="kota" value="{{ old('kota', $guest->kota) }}" class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Catatan</label>
                <textarea name="catatan" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('catatan', $guest->catatan) }}</textarea>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Simpan Profil</button>
        </form>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 shadow-sm space-y-3">
            <h2 class="font-serif text-lg font-bold">Dokumen KTP (Enkripsi Privat 🔒)</h2>
            <form action="{{ route('admin.documents.store') }}" method="POST" enctype="multipart/form-data" class="p-3 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-2">
                @csrf
                <input type="hidden" name="guest_id" value="{{ $guest->id }}">
                <div class="grid grid-cols-2 gap-2">
                    <select name="jenis" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                        <option value="ktp">KTP</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    <input type="file" name="file" accept="image/*" required class="text-xs">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Unggah Dokumen</button>
            </form>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($guest->documents as $doc)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold uppercase">{{ $doc->jenis }} &middot; {{ number_format($doc->file_size / 1024, 0) }} KB</div>
                            <div class="text-slate-500">{{ $doc->created_at->format('d M Y H:i') }} oleh {{ $doc->uploader?->name ?: 'Admin' }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ $signedDocUrls[$doc->id] }}" target="_blank" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold">Lihat</a>
                            @if (auth()->user()->isOwner())
                                <form action="{{ route('admin.documents.destroy', $doc) }}" method="POST" onsubmit="return confirm('Hapus dokumen KTP permanen?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada dokumen tersimpan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="bg-white rounded-2xl border border-[#E3DCCE] shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[#E3DCCE] flex items-center justify-between">
            <div>
                <h2 class="font-serif text-lg font-bold">Riwayat Booking ({{ $guest->bookings->count() }})</h2>
                <p class="text-xs text-slate-500 mt-0.5">Detail jadwal check-in (14.00 WIB), check-out (12.00 WIB), nominal pembayaran, dan status sewa.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#F9F6F0] text-[11px] uppercase tracking-wider text-[#5C6B63] border-b border-[#E3DCCE]">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Villa</th>
                        <th class="px-4 py-3">Jadwal Menginap</th>
                        <th class="px-4 py-3">Total &amp; Bayar</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($guest->bookings as $b)
                        @php
                            $paid = $b->totalPaidRental();
                            $rem = $b->remainingBalance();
                        @endphp
                        <tr class="hover:bg-[#FAF8F4]/80">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="font-bold text-[#A8763E] hover:underline block">
                                    {{ $b->kode_booking ?: $b->draft_token }}
                                </a>
                                <div class="font-semibold text-[#16231D]">{{ $b->villa?->nama ?: '-' }}</div>
                                <div class="text-[11px] text-[#68706C]">{{ $b->malam }} malam &middot; {{ $b->jumlah_tamu }} tamu</div>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                <div><span class="text-[#68706C]">CI:</span> <strong>{{ $b->checkin_date->translatedFormat('D, d M Y') }}</strong> (14.00 WIB)</div>
                                <div><span class="text-[#68706C]">CO:</span> <strong>{{ $b->checkout_date->translatedFormat('D, d M Y') }}</strong> (12.00 WIB)</div>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                <div class="font-bold text-[#16231D]">Rp {{ number_format($b->total, 0, ',', '.') }}</div>
                                <div class="text-emerald-700">Dibayar: Rp {{ number_format($paid, 0, ',', '.') }}</div>
                                @if ($rem > 0)
                                    <div class="text-amber-800">Sisa: Rp {{ number_format($rem, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1">
                                <div>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $b->status->badgeClass() }}">
                                        {{ $b->status->label() }}
                                    </span>
                                </div>
                                <div>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $b->status_pembayaran->badgeClass() }}">
                                        {{ $b->status_pembayaran->label() }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="inline-flex px-3 py-1.5 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white font-semibold">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat booking.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
