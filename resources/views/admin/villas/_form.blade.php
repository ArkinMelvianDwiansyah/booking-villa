@php
    $editing = isset($villa);
    $weekendDays = array_map('intval', (array) old('hari_weekend', $editing ? ($villa->hari_weekend ?? [5, 6]) : [5, 6]));
    $selectedAmenities = array_map('intval', (array) old('amenities', $selectedAmenityIds ?? []));

    $oldFaqRaw = old('faq_raw');
    $faqRows = [];
    if (is_string($oldFaqRaw)) {
        foreach (preg_split("/\r\n|\n|\r/", trim($oldFaqRaw)) as $line) {
            if (! str_contains($line, '|')) continue;
            [$q, $a] = array_map('trim', explode('|', $line, 2));
            if ($q !== '' || $a !== '') {
                $faqRows[] = ['q' => $q, 'a' => $a];
            }
        }
    } elseif ($editing && !empty($villa->faq)) {
        foreach ($villa->faq as $f) {
            $faqRows[] = ['q' => (string) ($f['q'] ?? ''), 'a' => (string) ($f['a'] ?? '')];
        }
    }

    $villaJsConfig = [
        'nama' => (string) old('nama', $villa->nama ?? ''),
        'slug' => (string) old('slug', $villa->slug ?? ''),
        'kapasitas' => (int) old('kapasitas_tamu', $villa->kapasitas_tamu ?? 6),
        'kamar' => (int) old('jumlah_kamar', $villa->jumlah_kamar ?? 2),
        'kamarMandi' => (int) old('jumlah_kamar_mandi', $villa->jumlah_kamar_mandi ?? 1),
        'minMalam' => (int) old('min_malam', $villa->min_malam ?? 1),
        'hargaWeekday' => (int) old('harga_weekday', $villa->harga_weekday ?? 900000),
        'hargaWeekend' => (int) old('harga_weekend', $villa->harga_weekend ?? 1300000),
        'depositNominal' => old('deposit_nominal', $villa->deposit_nominal ?? ''),
        'status' => (string) old('status', $editing ? $villa->status->value : 'aktif'),
        'isFeatured' => (bool) old('is_featured', $villa->is_featured ?? false),
        'weekendDays' => $weekendDays,
        'selectedAmenities' => $selectedAmenities,
        'allAmenityIds' => $amenities->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
        'faqs' => $faqRows,
    ];

    $villaMapConfig = [
        'lat' => old('latitude', $villa->latitude ?? ''),
        'lng' => old('longitude', $villa->longitude ?? ''),
        'address' => old('alamat', $villa->alamat ?? ''),
    ];
@endphp

<div
    x-data="adminVillaForm({{ \Illuminate\Support\Js::from($villaJsConfig) }})"
    class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
>
    {{-- KOLOM KIRI: Sectioned Form Cards --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- 1. Informasi Dasar Villa --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#EFE8DA]">
                <div>
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">1. Informasi Dasar Villa</h2>
                    <p class="text-xs text-[#6B705C]">Nama unit, tautan halaman publik, dan deskripsi suasana hunian.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#F9F6F0] border border-[#E5DEC9] text-[11px] font-semibold text-[#6B705C]">Wajib</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Nama Villa *</label>
                    <input
                        type="text"
                        name="nama"
                        x-model="nama"
                        required
                        placeholder="cth. Villa Edelweiss Dieng"
                        class="w-full min-h-[42px] px-3.5 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] focus:bg-white focus:border-[#172A22] focus:outline-none text-sm font-medium transition"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Slug URL <span class="font-normal text-[#6B705C]">(otomatis bila kosong)</span></label>
                    <input
                        type="text"
                        name="slug"
                        x-model="slug"
                        placeholder="villa-edelweiss-dieng"
                        class="w-full min-h-[42px] px-3.5 rounded-xl border border-[#D8CEBC] bg-white focus:border-[#172A22] focus:outline-none text-sm font-mono transition"
                    >
                    <p class="text-[11px] text-[#6B705C] mt-1 truncate">
                        Preview: <span class="font-mono text-[#172A22]">/villa/<span x-text="computedSlugPreview"></span></span>
                    </p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Deskripsi Lengkap Villa</label>
                <textarea
                    name="deskripsi"
                    rows="4"
                    placeholder="Ceritakan keunggulan pemandangan sunrise, kehangatan ruang keluarga, area parkir, serta kedekatan dengan wisata Dieng..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8CEBC] bg-white focus:border-[#172A22] focus:outline-none text-sm leading-relaxed transition"
                >{{ old('deskripsi', $villa->deskripsi ?? '') }}</textarea>
            </div>
        </section>

        {{-- 2. Kapasitas, Ruang & Jam Operasional --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#EFE8DA]">
                <h2 class="font-serif text-lg font-bold text-[#16231D]">2. Kapasitas, Ruang &amp; Jam Check-in / Check-out</h2>
                <p class="text-xs text-[#6B705C]">Data kapasitas dan minimal malam otomatis menjadi acuan validasi di kalender publik dan Booking Manual.</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Kapasitas Tamu *</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="kapasitas_tamu" x-model.number="kapasitas" min="1" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-bold tabular-nums">
                        <span class="text-xs text-[#6B705C] shrink-0">org</span>
                    </div>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Kamar Tidur *</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="jumlah_kamar" x-model.number="kamar" min="1" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-bold tabular-nums">
                        <span class="text-xs text-[#6B705C] shrink-0">KT</span>
                    </div>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Kamar Mandi *</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="jumlah_kamar_mandi" x-model.number="kamarMandi" min="1" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-bold tabular-nums">
                        <span class="text-xs text-[#6B705C] shrink-0">KM</span>
                    </div>
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Jam Check-in (WIB)</label>
                    <input type="time" name="jam_checkin" value="{{ old('jam_checkin', substr((string) ($villa->jam_checkin ?? '14:00'), 0, 5)) }}" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-semibold tabular-nums">
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Jam Check-out (WIB)</label>
                    <input type="time" name="jam_checkout" value="{{ old('jam_checkout', substr((string) ($villa->jam_checkout ?? '12:00'), 0, 5)) }}" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-semibold tabular-nums">
                </div>
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E8E0D1] p-3.5">
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1.5">Minimal Menginap *</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="min_malam" x-model.number="minMalam" min="1" required class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-sm font-bold tabular-nums">
                        <span class="text-xs text-[#6B705C] shrink-0">mlm</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Tarif Sewa, Hari Weekend & Deposit --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-5">
            <div class="pb-3 border-b border-[#EFE8DA]">
                <h2 class="font-serif text-lg font-bold text-[#16231D]">3. Tarif Sewa, Hari Weekend &amp; Deposit</h2>
                <p class="text-xs text-[#6B705C]">Atur harga dasar harian, pilih hari yang termasuk tarif akhir pekan, serta ketentuan deposit kunci.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] p-4 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-[#4A5043]">Harga Weekday (Rp / malam) *</label>
                        <span class="text-xs font-bold text-[#172A22] tabular-nums" x-text="formatRp(hargaWeekday)"></span>
                    </div>
                    <input type="number" name="harga_weekday" x-model.number="hargaWeekday" min="0" required class="w-full min-h-[42px] px-3.5 rounded-xl border border-[#D8CEBC] bg-white text-sm font-semibold tabular-nums">
                </div>

                <div class="rounded-2xl bg-[#FEF9EC] border border-[#EAD49B] p-4 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-[#7A5311]">Harga Weekend (Rp / malam) *</label>
                        <span class="text-xs font-bold text-[#A8763E] tabular-nums" x-text="formatRp(hargaWeekend)"></span>
                    </div>
                    <input type="number" name="harga_weekend" x-model.number="hargaWeekend" min="0" required class="w-full min-h-[42px] px-3.5 rounded-xl border border-[#DFC79A] bg-white text-sm font-semibold tabular-nums">
                </div>
            </div>

            {{-- Pill Toggle Hari Berlaku Weekend --}}
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-[#4A5043]">Hari Berlaku Tarif Weekend *</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $num => $lbl)
                        <button
                            type="button"
                            @click="toggleWeekendDay({{ $num }})"
                            :class="isWeekendDay({{ $num }}) ? 'bg-[#172A22] text-white border-[#172A22] shadow-xs' : 'bg-[#FAF8F4] text-[#4A5043] border-[#D8CEBC] hover:bg-[#EFE8DA]'"
                            class="px-3.5 py-2 rounded-full border text-xs font-semibold transition cursor-pointer"
                        >
                            {{ $lbl }}
                        </button>
                    @endforeach
                </div>
                <template x-for="d in weekendDays" :key="'wk-' + d">
                    <input type="hidden" name="hari_weekend[]" :value="d">
                </template>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-[#EFE8DA]">
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Prefix Kode Booking *</label>
                    <input type="text" name="kode_prefix" value="{{ old('kode_prefix', $villa->kode_prefix ?? 'DNG') }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm uppercase font-mono font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">No. WA Khusus <span class="font-normal text-[#6B705C]">(ops.)</span></label>
                    <input type="text" name="wa_number" value="{{ old('wa_number', $villa->wa_number ?? '') }}" placeholder="Kosong = WA global" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Deposit Kunci (Rp, ops.)</label>
                    <input type="number" name="deposit_nominal" x-model="depositNominal" min="0" placeholder="cth. 300000" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Catatan Deposit</label>
                    <input type="text" name="deposit_catatan" value="{{ old('deposit_catatan', $villa->deposit_catatan ?? '') }}" placeholder="Dikembalikan saat CO" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
            </div>
        </section>

        {{-- 4. Lokasi & Titik Peta Interaktif --}}
        <section
            class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4"
            x-data="adminMapPicker({{ \Illuminate\Support\Js::from($villaMapConfig) }})"
        >
            <div class="pb-3 border-b border-[#EFE8DA]">
                <h2 class="font-serif text-lg font-bold text-[#16231D]">4. Alamat &amp; Titik Peta Villa</h2>
                <p class="text-xs text-[#6B705C]">Klik langsung pada peta atau cari desa/kawasan untuk mengisi koordinat akurat halaman detail villa.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Alamat Lengkap Villa</label>
                    <input type="text" name="alamat" value="{{ old('alamat', $villa->alamat ?? '') }}" @input="searchQuery = $event.target.value" placeholder="cth. Jl. Telaga Warna No. 12, Dieng Wetan, Kejajar" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Plus Code Maps <span class="font-normal text-[#6B705C]">(ops.)</span></label>
                    <input type="text" name="plus_code" value="{{ old('plus_code', $villa->plus_code ?? '') }}" placeholder="cth. QWW7+6R Dieng" class="w-full min-h-[40px] px-3.5 rounded-xl border border-[#D8CEBC] text-sm font-mono">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="searchQuery" @keydown.enter.prevent="searchLocation()" placeholder="Cari lokasi di peta (cth. Dieng Wetan, Sikunir)..." class="flex-1 min-w-[200px] min-h-[38px] px-3.5 rounded-xl border border-[#D8CEBC] text-xs bg-[#FAF8F4]">
                <button type="button" @click="searchLocation()" :disabled="searching" class="px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold cursor-pointer disabled:opacity-50">
                    <span x-text="searching ? 'Mencari...' : 'Cari di Peta'"></span>
                </button>
                <button type="button" @click="useDiengDefault()" class="px-3.5 py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#4A5043] cursor-pointer">
                    Titik Dieng
                </button>
                <button type="button" x-show="lat !== ''" @click="clearPin()" class="px-3 py-2 rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700 cursor-pointer">
                    Hapus Pin
                </button>
            </div>

            <div x-show="searchError" x-cloak class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs text-amber-900" x-text="searchError"></div>

            <div x-ref="mapCanvas" class="w-full h-64 rounded-2xl border border-[#D8CEBC] z-10 overflow-hidden bg-[#ECE6D9]"></div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Latitude</label>
                    <input type="text" name="latitude" x-model="lat" @change="syncFromInputs()" placeholder="-7.204400" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-mono tabular-nums bg-[#FAF8F4]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#4A5043] mb-1">Longitude</label>
                    <input type="text" name="longitude" x-model="lng" @change="syncFromInputs()" placeholder="109.914500" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] text-xs font-mono tabular-nums bg-[#FAF8F4]">
                </div>
                <div>
                    <template x-if="mapsPreviewUrl">
                        <a :href="mapsPreviewUrl" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center min-h-[38px] px-3 rounded-xl bg-[#FAF2E3] border border-[#DFC79A] text-xs font-semibold text-[#7A5311] hover:bg-[#F3E2C4] transition">
                            Cek di Google Maps &nearr;
                        </a>
                    </template>
                    <template x-if="!mapsPreviewUrl">
                        <div class="text-[11px] text-[#6B705C] py-2">Klik peta untuk mengisi koordinat.</div>
                    </template>
                </div>
            </div>
        </section>

        {{-- 5. Fasilitas Villa (Selectable Cards) --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#EFE8DA]">
                <div>
                    <h2 class="font-serif text-lg font-bold text-[#16231D]">5. Fasilitas Tersedia</h2>
                    <p class="text-xs text-[#6B705C]">Pilih seluruh fasilitas yang dinikmati tamu di unit ini (<strong x-text="selectedAmenities.length"></strong> terpilih).</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="selectAllAmenities()" class="px-3 py-1 rounded-full bg-[#F4F2EC] hover:bg-[#E7E2D4] text-[11px] font-semibold text-[#16231D] cursor-pointer transition">Pilih Semua</button>
                    <button type="button" @click="clearAmenities()" class="px-3 py-1 rounded-full border border-[#E3DCCE] hover:bg-[#FAF8F4] text-[11px] font-semibold text-[#6B705C] cursor-pointer transition">Reset</button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                @foreach ($amenities as $amenity)
                    <button
                        type="button"
                        @click="toggleAmenity({{ $amenity->id }})"
                        :class="isAmenitySelected({{ $amenity->id }}) ? 'bg-[#172A22]/8 border-[#172A22] text-[#16231D] shadow-2xs' : 'bg-[#FAF8F4] border-[#E5DEC9] text-[#5C6B63] hover:border-[#CBBFA8]'"
                        class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl border text-left text-xs font-semibold transition cursor-pointer"
                    >
                        <span
                            :class="isAmenitySelected({{ $amenity->id }}) ? 'bg-[#172A22] border-[#172A22] text-white' : 'bg-white border-[#D4CBB8] text-transparent'"
                            class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 text-[10px] transition"
                        >&#10003;</span>
                        <span class="truncate">{{ $amenity->nama }}</span>
                    </button>
                @endforeach
            </div>
            <template x-for="aid in selectedAmenities" :key="'am-' + aid">
                <input type="hidden" name="amenities[]" :value="aid">
            </template>
        </section>

        {{-- 6. Aturan Villa & Repeater FAQ --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 sm:p-6 shadow-xs space-y-5">
            <div class="pb-3 border-b border-[#EFE8DA]">
                <h2 class="font-serif text-lg font-bold text-[#16231D]">6. Aturan Menginap &amp; FAQ Tamu</h2>
                <p class="text-xs text-[#6B705C]">Bantu calon tamu memahami aturan unit dan jawaban pertanyaan yang paling sering ditanyakan.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Aturan Villa</label>
                <textarea name="aturan" rows="3" placeholder="cth. Tidak merokok di dalam kamar, jam tenang mulai pukul 22.00 WIB, dilarang membawa hewan peliharaan..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8CEBC] text-sm">{{ old('aturan', $villa->aturan ?? '') }}</textarea>
            </div>

            <div class="space-y-3 pt-2 border-t border-[#EFE8DA]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-bold text-[#16231D]">Pertanyaan Umum (FAQ)</label>
                        <p class="text-[11px] text-[#6B705C]">Tambahkan baris pertanyaan dan jawaban tanpa perlu menulis format tanda pemisah manual.</p>
                    </div>
                    <button type="button" @click="addFaqRow()" class="px-3.5 py-1.5 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold cursor-pointer transition">
                        + Tambah FAQ
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(item, idx) in faqs" :key="idx">
                        <div class="rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                            <div class="sm:col-span-5">
                                <input type="text" x-model="item.q" placeholder="Pertanyaan (cth. Apakah tersedia air hangat?)" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs font-medium">
                            </div>
                            <div class="sm:col-span-6">
                                <input type="text" x-model="item.a" placeholder="Jawaban (cth. Ya, water heater aktif 24 jam di semua kamar mandi.)" class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-white text-xs">
                            </div>
                            <div class="sm:col-span-1 flex justify-end">
                                <button type="button" @click="removeFaqRow(idx)" class="h-[38px] px-2.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-[11px] font-semibold transition cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
                <input type="hidden" name="faq_raw" :value="serializedFaq">
            </div>
        </section>
    </div>

    {{-- KOLOM KANAN STICKY: Live Pratinjau Kartu + Publikasi & Tombol Simpan --}}
    <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
        {{-- Pratinjau Ringkas Unit --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] overflow-hidden shadow-xs">
            <div class="bg-[#152720] text-[#F9F6F0] p-5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-[#E9C48C]">Pratinjau Kartu Villa</span>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                        :class="status === 'aktif' ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30' : 'bg-white/10 text-[#D7E0DA]'"
                        x-text="statusBadgeLabel"
                    ></span>
                </div>
                <h3 class="font-serif text-lg font-bold leading-snug truncate" x-text="nama.trim() || 'Nama Villa Baru'"></h3>
                <p class="text-xs text-[#B9C8BF]">
                    Maks. <strong x-text="kapasitas"></strong> tamu &bull; <strong x-text="kamar"></strong> KT &bull; <strong x-text="kamarMandi"></strong> KM &bull; Min. <strong x-text="minMalam"></strong> malam
                </p>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[#6B705C]">Tarif Weekday</span>
                    <span class="font-bold text-[#16231D] tabular-nums" x-text="formatRp(hargaWeekday) + '/malam'"></span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-[#6B705C]">Tarif Weekend</span>
                    <span class="font-bold text-[#A8763E] tabular-nums" x-text="formatRp(hargaWeekend) + '/malam'"></span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-[#6B705C]">Fasilitas Dipilih</span>
                    <span class="font-semibold text-[#16231D]" x-text="selectedAmenities.length + ' fasilitas'"></span>
                </div>
                <div class="flex items-center justify-between" x-show="Number(depositNominal) > 0">
                    <span class="text-[#6B705C]">Deposit Kunci</span>
                    <span class="font-semibold text-[#16231D] tabular-nums" x-text="formatRp(depositNominal)"></span>
                </div>
            </div>
        </section>

        {{-- Pengaturan Publikasi & Submit --}}
        <section class="rounded-3xl bg-white border border-[#E3DCCE] p-5 shadow-xs space-y-4">
            <h3 class="font-serif text-base font-bold text-[#16231D]">Publikasi &amp; Tampilan</h3>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Status Publikasi</label>
                <select name="status" x-model="status" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm bg-white font-medium">
                    <option value="aktif">Aktif (Tampil &amp; Bisa Dipesan)</option>
                    <option value="draft">Draft (Belum Tampil Publik)</option>
                    <option value="arsip">Arsip (Disembunyikan)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#4A5043] mb-1.5">Urutan Tampil di Katalog</label>
                <input type="number" name="urutan" min="0" value="{{ old('urutan', $villa->urutan ?? 0) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8CEBC] text-sm tabular-nums">
            </div>

            <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" x-model="isFeatured" class="mt-0.5 rounded border-[#CBBFA8] text-[#172A22]">
                <span class="text-xs text-[#16231D] leading-snug">
                    <strong>Villa Unggulan Beranda</strong><br>
                    <span class="text-[11px] text-[#6B705C]">Prioritaskan tampil pada bagian pilihan utama halaman depan.</span>
                </span>
            </label>

            <div class="pt-2">
                <button type="submit" class="w-full px-5 py-3 min-h-[44px] rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    {{ $submitLabel ?? 'Simpan Villa' }}
                </button>
                @if (!$editing)
                    <p class="text-[11px] text-center text-[#6B705C] mt-2">
                        Setelah disimpan, Anda otomatis diarahkan ke halaman unggah foto galeri villa.
                    </p>
                @endif
            </div>
        </section>
    </aside>
</div>
