@extends('layouts.admin')

@section('title', 'Kelola ' . $villa->nama)

@section('content')
<div class="max-w-6xl space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.villas.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Kembali ke Daftar Villa</a>
            <h1 class="font-serif text-2xl font-bold mt-1">{{ $villa->nama }}</h1>
        </div>
        @if (auth()->user()->isOwner())
            <form action="{{ route('admin.villas.destroy', $villa) }}" method="POST" onsubmit="return confirm('Hapus villa ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-red-200 text-red-600 text-xs font-semibold hover:bg-red-50">
                    Hapus Villa (Owner)
                </button>
            </form>
        @endif
    </div>

    {{-- Form Info Utama Villa --}}
    <form action="{{ route('admin.villas.update', $villa) }}" method="POST" class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
        @csrf @method('PUT')
        <h2 class="font-serif text-lg font-bold">Informasi Dasar &amp; Tarif</h2>
        @include('admin.villas._form')
        <div class="pt-4 border-t border-[#E3DCCE] flex justify-end">
            <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">
                Simpan Perubahan Villa
            </button>
        </div>
    </form>

    {{-- Galeri Foto WebP --}}
    <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
        <h2 class="font-serif text-lg font-bold">Galeri Foto (Otomatis Konversi WebP)</h2>

        <form action="{{ route('admin.villas.photos.store', $villa) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 p-4 rounded-xl bg-slate-50 border border-[#E3DCCE]">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Unggah Banyak Foto (JPG/PNG/WebP)</label>
                <input type="file" name="photos[]" multiple accept="image/*" required class="w-full text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Alt Text</label>
                <input type="text" name="alt_text" placeholder="{{ $villa->nama }}" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
            </div>
            <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">Unggah Foto</button>
        </form>

        @if ($villa->photos->isNotEmpty())
            <form action="{{ route('admin.villas.photos.reorder', $villa) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach ($villa->photos as $photo)
                        <div class="rounded-xl border border-[#E3DCCE] overflow-hidden bg-slate-50 flex flex-col">
                            <img src="{{ asset('storage/' . $photo->thumb_path) }}" alt="{{ $photo->alt_text }}" class="aspect-[4/3] w-full object-cover">
                            <div class="p-2.5 space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-slate-500">Urut:</label>
                                    <input type="number" name="orders[{{ $photo->id }}]" value="{{ $photo->urutan }}" class="w-16 px-2 py-1 rounded border border-slate-300 bg-white text-xs">
                                </div>
                                <div class="flex items-center justify-between gap-1">
                                    @if ($photo->is_cover)
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-semibold">★ Foto Utama</span>
                                    @else
                                        <button type="submit" formaction="{{ route('admin.villas.photos.cover', [$villa, $photo]) }}" class="text-[#A8763E] hover:underline font-semibold">Jadikan Utama</button>
                                    @endif
                                    <button type="submit" formaction="{{ route('admin.villas.photos.destroy', [$villa, $photo]) }}" formmethod="POST" onclick="return confirm('Hapus foto ini?')" name="_method" value="DELETE" class="text-red-600 hover:underline">Hapus</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold hover:bg-slate-50">Simpan Urutan Foto</button>
            </form>
        @endif
    </section>

    {{-- Override Harga & Blok Tanggal --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Override Harga &amp; Min. Malam Periode</h2>
            <form action="{{ route('admin.villas.overrides.store', $villa) }}" method="POST" class="space-y-3 p-4 rounded-xl bg-slate-50 border border-[#E3DCCE]">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="tanggal_mulai" required class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                    <input type="date" name="tanggal_selesai" required class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" name="harga" required min="0" placeholder="Harga/malam" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                    <input type="number" name="min_malam" min="1" placeholder="Min malam" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                    <input type="text" name="catatan" placeholder="Libur / Nataru" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">+ Tambah Override</button>
            </form>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($villa->priceOverrides as $ov)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ $ov->tanggal_mulai->format('d M Y') }} – {{ $ov->tanggal_selesai->format('d M Y') }}</div>
                            <div class="text-slate-500">Rp {{ number_format($ov->harga, 0, ',', '.') }}/mlm @if($ov->min_malam) &middot; Min. {{ $ov->min_malam }} mlm @endif &middot; {{ $ov->catatan }}</div>
                        </div>
                        <form action="{{ route('admin.villas.overrides.destroy', [$villa, $ov]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada override harga.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
            <h2 class="font-serif text-lg font-bold">Blok Tanggal Manual</h2>
            <form action="{{ route('admin.villas.blocks.store', $villa) }}" method="POST" class="space-y-3 p-4 rounded-xl bg-slate-50 border border-[#E3DCCE]">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="tanggal_mulai" required class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                    <input type="date" name="tanggal_selesai" required class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="alasan" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                        <option value="perawatan">Perawatan</option>
                        <option value="pemilik">Pemakaian Pemilik</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    <input type="text" name="catatan" placeholder="Catatan blok" class="min-h-[38px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold">+ Blok Tanggal</button>
            </form>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($villa->dateBlocks as $bl)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ $bl->tanggal_mulai->format('d M Y') }} – {{ $bl->tanggal_selesai->format('d M Y') }}</div>
                            <div class="text-slate-500">Alasan: {{ $bl->alasan }} &middot; {{ $bl->catatan }}</div>
                        </div>
                        <form action="{{ route('admin.villas.blocks.destroy', [$villa, $bl]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Lepas</button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada blok tanggal manual.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Ulasan Tamu (Input Manual Admin) --}}
    <section class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
        <h2 class="font-serif text-lg font-bold">Ulasan Tamu (Input Manual Admin)</h2>

        <form action="{{ route('admin.villas.reviews.store', $villa) }}" method="POST" class="p-4 rounded-xl bg-slate-50 border border-[#E3DCCE] space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                <input type="text" name="nama_tamu" required placeholder="Nama Tamu" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                <select name="rating" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                    <option value="5">5 Bintang ★★★★★</option>
                    <option value="4">4 Bintang ★★★★</option>
                    <option value="3">3 Bintang ★★★</option>
                    <option value="2">2 Bintang ★★</option>
                    <option value="1">1 Bintang ★</option>
                </select>
                <input type="text" name="sumber" value="Google" placeholder="Sumber (Google/WA)" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                <input type="date" name="tanggal_menginap" class="min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
            </div>
            <textarea name="komentar" rows="2" required placeholder="Isi komentar tamu..." class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs"></textarea>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-4 text-xs">
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_published" value="1" checked> Publikasikan</label>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1"> Tampilkan di Beranda</label>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">+ Tambah Ulasan</button>
            </div>
        </form>

        <div class="divide-y divide-slate-100 text-xs">
            @forelse ($villa->reviews as $rev)
                <div class="py-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="font-semibold">{{ $rev->nama_tamu }} &middot; <span class="text-amber-500">{{ str_repeat('★', $rev->rating) }}</span> &middot; {{ $rev->sumber }}</div>
                        <p class="text-slate-600 mt-1">"{{ $rev->komentar }}"</p>
                        <div class="mt-1 flex gap-2">
                            <span class="px-2 py-0.5 rounded {{ $rev->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $rev->is_published ? 'Tampil' : 'Disembunyikan' }}</span>
                            @if ($rev->is_featured)
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">Testimoni Beranda</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <form action="{{ route('admin.villas.reviews.toggle', [$villa, $rev]) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-[#A8763E] hover:underline">{{ $rev->is_published ? 'Sembunyikan' : 'Tampilkan' }}</button>
                        </form>
                        <form action="{{ route('admin.villas.reviews.destroy', [$villa, $rev]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-slate-400">Belum ada ulasan tamu.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
