@extends('layouts.admin')

@section('title', 'Profil Tamu: ' . $guest->nama)

@section('content')
<div
    class="max-w-6xl mx-auto space-y-6"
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
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('admin.guests.index') }}" class="text-xs font-semibold text-[#6B705C] hover:text-[#16231D] transition">&larr; Kembali ke Data Tamu</a>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#16231D] mt-1">{{ $guest->nama }}</h1>
            <p class="text-xs text-[#6B705C] mt-0.5 font-mono">{{ $guest->wa_number }} @if($guest->kota)&middot; {{ $guest->kota }}@endif</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        {{-- Profil Tamu --}}
        <form action="{{ route('admin.guests.update', $guest) }}" method="POST" class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
            @csrf @method('PUT')
            <div>
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Profil Tamu</h2>
                <p class="text-xs text-[#6B705C]">Perbarui identitas dan catatan preferensi tamu.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Nama Lengkap *</label>
                <input type="text" name="nama" value="{{ old('nama', $guest->nama) }}" required class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Nomor WhatsApp *</label>
                <input type="text" name="wa_number" value="{{ old('wa_number', $guest->wa_number) }}" required class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm font-mono tabular-nums">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $guest->email) }}" placeholder="tamu@email.com" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Kota Asal</label>
                    <input type="text" name="kota" value="{{ old('kota', $guest->kota) }}" placeholder="cth. Jakarta" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Catatan Tamu</label>
                <textarea name="catatan" rows="2" placeholder="Preferensi unit / riwayat tamu..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8CEBC] text-sm">{{ old('catatan', $guest->catatan) }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                Simpan Profil
            </button>
        </form>

        {{-- Dokumen KTP Enkripsi Privat + Pratinjau Langsung --}}
        <section class="bg-white rounded-3xl border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">Dokumen KTP Tamu</h2>
                    <p class="text-xs text-[#6B705C]">Disimpan terenkripsi privat dengan pratinjau sebelum &amp; sesudah unggah.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">Terenkripsi</span>
            </div>

            <form action="{{ route('admin.documents.store') }}" method="POST" enctype="multipart/form-data" class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] space-y-3">
                @csrf
                <input type="hidden" name="guest_id" value="{{ $guest->id }}">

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
                @forelse ($guest->documents as $doc)
                    <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-[#16231D] uppercase">{{ $doc->jenis }} &middot; {{ number_format($doc->file_size / 1024, 0) }} KB</div>
                            <div class="text-[11px] text-[#6B705C] truncate">{{ $doc->created_at->format('d M Y H:i') }} oleh {{ $doc->uploader?->name ?: 'Admin' }}</div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="openViewer(@js($signedDocUrls[$doc->id]), @js('Dokumen ' . strtoupper($doc->jenis) . ' — ' . $guest->nama))"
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
                    <p class="text-xs text-[#8A8F84] text-center py-2">Belum ada dokumen tersimpan.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Riwayat Booking --}}
    <section class="bg-white rounded-3xl border border-[#E3DCCE] shadow-xs overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-[#EFE8DA] flex items-center justify-between">
            <div>
                <h2 class="font-serif text-lg font-bold text-[#16231D]">Riwayat Booking ({{ $guest->bookings->count() }})</h2>
                <p class="text-xs text-[#6B705C] mt-0.5">Detail jadwal check-in (14.00 WIB), check-out (12.00 WIB), nominal pembayaran, dan status sewa.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#FAF8F4] text-[11px] uppercase tracking-wider text-[#5C6B63] border-b border-[#E8E0D1]">
                    <tr>
                        <th class="px-5 py-3.5">Kode &amp; Villa</th>
                        <th class="px-4 py-3.5">Jadwal Menginap</th>
                        <th class="px-4 py-3.5">Total &amp; Bayar</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFE8DA]">
                    @forelse ($guest->bookings as $b)
                        @php
                            $paid = $b->totalPaidRental();
                            $rem = $b->remainingBalance();
                        @endphp
                        <tr class="hover:bg-[#FAF8F4]/80 transition">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="font-bold text-[#A8763E] hover:underline font-mono block">
                                    {{ $b->kode_booking ?: $b->draft_token }}
                                </a>
                                <div class="font-semibold text-[#16231D] mt-0.5">{{ $b->villa?->nama ?: '-' }}</div>
                                <div class="text-[11px] text-[#6B705C]">{{ $b->malam }} malam &middot; {{ $b->jumlah_tamu }} tamu</div>
                            </td>
                            <td class="px-4 py-3.5 tabular-nums whitespace-nowrap">
                                <div><span class="text-[#6B705C]">CI:</span> <strong>{{ $b->checkin_date->translatedFormat('D, d M Y') }}</strong> (14.00 WIB)</div>
                                <div><span class="text-[#6B705C]">CO:</span> <strong>{{ $b->checkout_date->translatedFormat('D, d M Y') }}</strong> (12.00 WIB)</div>
                            </td>
                            <td class="px-4 py-3.5 tabular-nums whitespace-nowrap">
                                <div class="font-bold text-[#16231D]">Rp {{ number_format($b->total, 0, ',', '.') }}</div>
                                <div class="text-emerald-700 font-medium">Dibayar: Rp {{ number_format($paid, 0, ',', '.') }}</div>
                                @if ($rem > 0)
                                    <div class="text-[#A8763E] font-medium">Sisa: Rp {{ number_format($rem, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 space-y-1 whitespace-nowrap">
                                <div>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $b->status->badgeClass() }}">
                                        {{ $b->status->label() }}
                                    </span>
                                </div>
                                <div>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $b->status_pembayaran->badgeClass() }}">
                                        {{ $b->status_pembayaran->label() }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="inline-flex px-3.5 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white font-semibold transition">
                                    Kelola &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-[#8A8F84]">Belum ada riwayat booking.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Pratinjau Dokumen KTP --}}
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
                    <div class="text-[10px] text-[#6B705C]">Dokumen pribadi tamu (tautan aman 5 menit)</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="viewerUrl" target="_blank" rel="noopener" class="px-3 py-1 rounded-full bg-[#FAF2E3] border border-[#DFC79A] text-[11px] font-semibold text-[#7A5311]">Buka Tab Baru &nearr;</a>
                    <button type="button" @click="closeViewer()" class="w-8 h-8 rounded-full bg-[#F5EFE6] hover:bg-[#172A22] hover:text-white text-base font-bold flex items-center justify-center cursor-pointer transition">&times;</button>
                </div>
            </div>
            <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] overflow-hidden flex items-center justify-center min-h-[240px]">
                <template x-if="viewerUrl">
                    <img :src="viewerUrl" alt="Pratinjau KTP Tamu" class="w-full max-h-[75vh] object-contain">
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
