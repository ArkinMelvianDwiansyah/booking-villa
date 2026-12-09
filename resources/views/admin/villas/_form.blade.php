@php
    $editing = isset($villa);
    $weekendDays = old('hari_weekend', $editing ? ($villa->hari_weekend ?? [5, 6]) : [5, 6]);
    $selectedAmenities = old('amenities', $selectedAmenityIds ?? []);
    $faqText = old('faq_raw');
    if ($faqText === null && $editing && !empty($villa->faq)) {
        $faqText = collect($villa->faq)->map(fn ($f) => ($f['q'] ?? '') . '|' . ($f['a'] ?? ''))->implode("\n");
    }
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Villa *</label>
        <input type="text" name="nama" value="{{ old('nama', $villa->nama ?? '') }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Slug URL (otomatis jika kosong)</label>
        <input type="text" name="slug" value="{{ old('slug', $villa->slug ?? '') }}" placeholder="villa-edelweiss-dieng" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
</div>

<div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Deskripsi</label>
    <textarea name="deskripsi" rows="3" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ old('deskripsi', $villa->deskripsi ?? '') }}</textarea>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div class="md:col-span-2">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Alamat Lengkap</label>
        <input type="text" name="alamat" value="{{ old('alamat', $villa->alamat ?? '') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Plus Code Maps</label>
        <input type="text" name="plus_code" value="{{ old('plus_code', $villa->plus_code ?? '') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Lat</label>
            <input type="text" name="latitude" value="{{ old('latitude', $villa->latitude ?? '') }}" class="w-full min-h-[40px] px-2 rounded-xl border border-slate-300 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Lng</label>
            <input type="text" name="longitude" value="{{ old('longitude', $villa->longitude ?? '') }}" class="w-full min-h-[40px] px-2 rounded-xl border border-slate-300 text-xs">
        </div>
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-6 gap-3">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Kapasitas Tamu *</label>
        <input type="number" name="kapasitas_tamu" min="1" value="{{ old('kapasitas_tamu', $villa->kapasitas_tamu ?? 6) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Kamar Tidur *</label>
        <input type="number" name="jumlah_kamar" min="1" value="{{ old('jumlah_kamar', $villa->jumlah_kamar ?? 2) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Kamar Mandi *</label>
        <input type="number" name="jumlah_kamar_mandi" min="1" value="{{ old('jumlah_kamar_mandi', $villa->jumlah_kamar_mandi ?? 1) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Jam Check-in</label>
        <input type="time" name="jam_checkin" value="{{ old('jam_checkin', substr((string) ($villa->jam_checkin ?? '14:00'), 0, 5)) }}" required class="w-full min-h-[40px] px-2 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Jam Check-out</label>
        <input type="time" name="jam_checkout" value="{{ old('jam_checkout', substr((string) ($villa->jam_checkout ?? '12:00'), 0, 5)) }}" required class="w-full min-h-[40px] px-2 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Min. Malam *</label>
        <input type="number" name="min_malam" min="1" value="{{ old('min_malam', $villa->min_malam ?? 1) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Harga Weekday (Rp) *</label>
        <input type="number" name="harga_weekday" min="0" value="{{ old('harga_weekday', $villa->harga_weekday ?? 900000) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Harga Weekend (Rp) *</label>
        <input type="number" name="harga_weekend" min="0" value="{{ old('harga_weekend', $villa->harga_weekend ?? 1300000) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Hari Berlaku Weekend *</label>
        <div class="flex flex-wrap gap-2 pt-1.5 text-xs">
            @foreach ([1=>'Sen',2=>'Sel',3=>'Rab',4=>'Kam',5=>'Jum',6=>'Sab',7=>'Min'] as $num => $lbl)
                <label class="inline-flex items-center gap-1">
                    <input type="checkbox" name="hari_weekend[]" value="{{ $num }}" @checked(in_array($num, array_map('intval', $weekendDays), true))>
                    <span>{{ $lbl }}</span>
                </label>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Prefix Kode Booking *</label>
        <input type="text" name="kode_prefix" value="{{ old('kode_prefix', $villa->kode_prefix ?? 'DNG') }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm uppercase">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">No. WA Khusus (opsional)</label>
        <input type="text" name="wa_number" value="{{ old('wa_number', $villa->wa_number ?? '') }}" placeholder="Kosong = pakai WA global" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Deposit Kerusakan (Rp, ops.)</label>
        <input type="number" name="deposit_nominal" min="0" value="{{ old('deposit_nominal', $villa->deposit_nominal ?? '') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Deposit</label>
        <input type="text" name="deposit_catatan" value="{{ old('deposit_catatan', $villa->deposit_catatan ?? '') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Aturan Villa</label>
        <textarea name="aturan" rows="3" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ old('aturan', $villa->aturan ?? '') }}</textarea>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">FAQ (format per baris: Pertanyaan|Jawaban)</label>
        <textarea name="faq_raw" rows="3" placeholder="Ada air hangat?|Ya, water heater 24 jam." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ $faqText }}</textarea>
    </div>
</div>

<div>
    <label class="block text-xs font-semibold text-slate-500 mb-2">Fasilitas</label>
    <div class="flex flex-wrap gap-2">
        @foreach ($amenities as $amenity)
            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#E3DCCE] bg-slate-50 text-xs cursor-pointer">
                <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $selectedAmenities))>
                <span>{{ $amenity->nama }}</span>
            </label>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center pt-2 border-t border-slate-100">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Status Publikasi</label>
        <select name="status" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="draft" @selected(old('status', $editing ? $villa->status->value : 'draft') === 'draft')>Draft (Belum Tampil)</option>
            <option value="aktif" @selected(old('status', $editing ? $villa->status->value : '') === 'aktif')>Aktif (Tampil &amp; Bisa Dipesan)</option>
            <option value="arsip" @selected(old('status', $editing ? $villa->status->value : '') === 'arsip')>Arsip</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Urutan Tampil</label>
        <input type="number" name="urutan" min="0" value="{{ old('urutan', $villa->urutan ?? 0) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
    </div>
    <label class="inline-flex items-center gap-2 text-sm pt-5">
        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $villa->is_featured ?? false))>
        <span>Tampilkan sebagai Villa Unggulan di Beranda</span>
    </label>
</div>
