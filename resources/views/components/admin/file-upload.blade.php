@props([
    'name' => 'bukti',
    'label' => 'Bukti Transfer',
    'hint' => 'JPG, PNG, atau WebP (maks. 5 MB)',
    'accept' => 'image/jpeg,image/png,image/webp',
    'required' => false,
    'maxMb' => 5,
])

<div
    x-data="adminFileUpload({ maxMb: {{ (int) $maxMb }} })"
    @keydown.escape.window="zoomOpen = false"
    class="space-y-2"
>
    @if ($label)
        <label class="block text-[11px] font-semibold text-[#4A5043]">
            {{ $label }} @if ($required)<span class="text-rose-600">*</span>@endif
        </label>
    @endif

    <input
        x-ref="fileInput"
        type="file"
        name="{{ $name }}"
        accept="{{ $accept }}"
        @if ($required) required @endif
        @change="onFileChange($event)"
        class="sr-only"
    >

    {{-- Zona Unggah Rapi saat Belum Ada File --}}
    <div
        x-show="!fileName"
        @click="triggerPick()"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop($event)"
        :class="dragging ? 'border-[#172A22] bg-[#172A22]/5' : 'border-[#D4CBB8] bg-[#FAF8F4] hover:border-[#A8763E] hover:bg-[#FAF5EB]'"
        class="rounded-2xl border-2 border-dashed p-3.5 transition cursor-pointer flex items-center gap-3"
    >
        <div class="w-10 h-10 rounded-xl bg-white border border-[#E3DCCE] flex items-center justify-center text-[#172A22] shrink-0 shadow-2xs">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold text-[#16231D]">Pilih atau seret file ke sini</div>
            <div class="text-[11px] text-[#6B705C] truncate">{{ $hint }}</div>
        </div>
        <span class="px-3 py-1.5 rounded-full bg-white border border-[#D8CEBC] text-[11px] font-semibold text-[#16231D] shrink-0">
            Pilih File
        </span>
    </div>

    {{-- Kartu Pratinjau File Terpilih --}}
    <div
        x-show="fileName"
        x-cloak
        class="rounded-2xl border border-[#D8CEBC] bg-white p-3 space-y-2.5 shadow-2xs"
    >
        <template x-if="isImage && previewUrl">
            <div class="relative group rounded-xl overflow-hidden bg-[#F5F2EA] border border-[#EAE3D5]">
                <img
                    :src="previewUrl"
                    alt="Pratinjau file"
                    @click="zoomOpen = true"
                    class="w-full h-36 object-contain bg-[#FAF8F4] cursor-zoom-in"
                >
                <button
                    type="button"
                    @click="zoomOpen = true"
                    class="absolute bottom-2 right-2 px-2.5 py-1 rounded-full bg-[#152720]/85 hover:bg-[#152720] text-white text-[10px] font-semibold backdrop-blur-xs cursor-pointer transition"
                >
                    Perbesar
                </button>
            </div>
        </template>

        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-xs font-semibold text-[#16231D] truncate" x-text="fileName"></div>
                <div class="text-[11px] text-[#6B705C]" x-text="fileSize"></div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" @click="triggerPick()" class="px-2.5 py-1 rounded-lg border border-[#D8CEBC] bg-[#FAF8F4] hover:bg-[#EFE8DA] text-[11px] font-semibold text-[#16231D] cursor-pointer transition">
                    Ganti
                </button>
                <button type="button" @click="clearFile()" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-[11px] font-semibold cursor-pointer transition">
                    Hapus
                </button>
            </div>
        </div>
    </div>

    <p x-show="errorMsg" x-cloak class="text-[11px] font-medium text-rose-600" x-text="errorMsg"></p>

    {{-- Modal Zoom Pratinjau Gambar --}}
    <div
        x-show="zoomOpen"
        x-cloak
        @click="zoomOpen = false"
        class="fixed inset-0 z-[90] bg-[#0B1712]/80 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="relative max-w-3xl w-full bg-white rounded-3xl p-3 shadow-2xl" @click.stop>
            <div class="flex items-center justify-between px-2 pb-2 mb-2 border-b border-[#ECE4D4]">
                <span class="text-xs font-semibold text-[#16231D] truncate" x-text="fileName"></span>
                <button type="button" @click="zoomOpen = false" class="w-7 h-7 rounded-full bg-[#F5EFE6] hover:bg-[#172A22] hover:text-white text-sm font-bold flex items-center justify-center cursor-pointer transition">&times;</button>
            </div>
            <img :src="previewUrl" alt="Pratinjau penuh" class="w-full max-h-[78vh] object-contain rounded-2xl bg-[#FAF8F4]">
        </div>
    </div>
</div>
