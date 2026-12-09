@extends('layouts.admin')

@section('title', 'Log Aktivitas & Audit KTP')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-[0.18em] text-[#A8763E] font-semibold">Audit Trail &amp; Keamanan</p>
            <h1 class="font-serif text-2xl md:text-3xl font-semibold text-[#16231D] mt-0.5">Log Aktivitas Global &amp; Audit KTP</h1>
            <p class="text-xs text-[#5C6B63] mt-1">Riwayat lengkap perubahan villa, fasilitas, booking, transaksi, follow-up WhatsApp, dan akses dokumen KTP.</p>
        </div>
        @if ($aksi !== '' || $kategori !== '' || $q !== '' || $tanggal !== '')
            <a href="{{ route('admin.activity-logs.index') }}" class="inline-flex items-center px-4 py-2 min-h-[38px] rounded-full border border-[#D8D0C0] bg-white hover:bg-[#F9F6F0] text-xs font-semibold text-[#16231D] transition">
                Reset Filter
            </a>
        @endif
    </div>

    {{-- Ringkasan Counter Log --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Total Aktivitas</div>
            <div class="text-2xl font-bold text-[#16231D] mt-1 tabular-nums">{{ number_format($summary['total'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Seluruh catatan audit</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Aktivitas Hari Ini</div>
            <div class="text-2xl font-bold text-[#1E4638] mt-1 tabular-nums">{{ number_format($summary['today'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Tanggal {{ now('Asia/Jakarta')->translatedFormat('d M Y') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Audit Dokumen KTP</div>
            <div class="text-2xl font-bold text-rose-700 mt-1 tabular-nums">{{ number_format($summary['ktp_audit'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Unggah, buka &amp; hapus KTP</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow">
            <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Follow-Up WA Tamu</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ number_format($summary['followups'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-[#5C6B63] mt-0.5">Template pesan B1–B12 dibuat</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 resort-card-shadow grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-3">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5C6B63] mb-1">Cari Kata Kunci</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="User, villa, kode, aksi..." class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
        </div>
        <div class="lg:col-span-3">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5C6B63] mb-1">Kategori</label>
            <select name="kategori" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}" @selected($kategori === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5C6B63] mb-1">Kode Aksi</label>
            <input type="text" name="aksi" value="{{ $aksi }}" placeholder="mis. view_ktp" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs font-mono focus:bg-white focus:border-[#1E4638] focus:outline-none">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#5C6B63] mb-1">Tanggal</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}" class="w-full min-h-[40px] px-3 rounded-xl border border-[#D8D0C0] bg-[#FAF8F4] text-xs focus:bg-white focus:border-[#1E4638] focus:outline-none">
        </div>
        <div class="lg:col-span-2">
            <button type="submit" class="w-full min-h-[40px] px-4 rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold transition cursor-pointer whitespace-nowrap">
                Terapkan Filter
            </button>
        </div>
    </form>

    {{-- Chip Filter Cepat --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#5C6B63] mr-1">Filter Cepat:</span>
        <a href="{{ route('admin.activity-logs.index') }}" class="px-3 py-1.5 rounded-full border transition {{ $kategori === '' && $aksi === '' ? 'bg-[#172A22] text-white border-[#172A22]' : 'bg-white text-[#3F4643] border-[#E3DCCE] hover:bg-[#F9F6F0]' }}">Semua</a>
        @foreach (['booking' => 'Booking', 'payment' => 'Pembayaran', 'followup' => 'Follow-Up WA', 'villa' => 'Villa & Foto', 'amenity' => 'Fasilitas', 'document' => 'Audit KTP', 'guest' => 'Data Tamu'] as $quickKey => $quickLabel)
            <a href="{{ route('admin.activity-logs.index', ['kategori' => $quickKey]) }}" class="px-3 py-1.5 rounded-full border transition {{ $kategori === $quickKey ? 'bg-[#172A22] text-white border-[#172A22]' : 'bg-white text-[#3F4643] border-[#E3DCCE] hover:bg-[#F9F6F0]' }}">{{ $quickLabel }}</a>
        @endforeach
    </div>

    {{-- Tabel Log Terstruktur --}}
    <div class="bg-white rounded-2xl border border-[#E3DCCE] resort-card-shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#F9F6F0] text-[11px] tracking-wider text-[#5C6B63] uppercase border-b border-[#E3DCCE]">
                    <tr>
                        <th class="px-4 py-3.5 whitespace-nowrap">Waktu &amp; IP</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Pengguna</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Kategori &amp; Aktivitas</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Objek Terkait</th>
                        <th class="px-4 py-3.5">Ringkasan &amp; Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($logs as $log)
                        @php $fmt = $formattedLogs[$log->id]; @endphp
                        <tr class="hover:bg-[#FAF8F4]/90 transition align-top" x-data="{ open: false }">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-[#16231D] tabular-nums">{{ $log->created_at->format('d M Y · H:i:s') }}</div>
                                <div class="text-[11px] text-[#5C6B63]">{{ $log->created_at->diffForHumans() }}</div>
                                <div class="font-mono text-[10px] text-[#838E88] mt-0.5">IP {{ $log->ip_address ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-[#16231D]">{{ $log->user?->name ?: 'Tamu / Sistem' }}</div>
                                @if ($log->user?->role)
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#EFECE4] text-[#3F4643]">
                                        {{ $log->user->role->value }}
                                    </span>
                                @else
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600">
                                        Otomatis
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $fmt['badge_class'] }}">
                                        {{ $fmt['category_label'] }}
                                    </span>
                                </div>
                                <div class="font-semibold text-[#16231D] text-[13px] leading-snug">{{ $fmt['title'] }}</div>
                                <div class="font-mono text-[10px] text-[#838E88] mt-0.5">{{ $log->aksi }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($fmt['entity_url'])
                                    <a href="{{ $fmt['entity_url'] }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FAF8F4] hover:bg-[#EAF2EE] border border-[#E3DCCE] text-[#1E4638] font-semibold transition">
                                        <span>{{ $fmt['entity_label'] }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 font-medium">
                                        {{ $fmt['entity_label'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if (count($fmt['details']) > 0)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach (array_slice($fmt['details'], 0, 3) as $item)
                                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-[#FAF8F4] border border-[#E7E2D6] text-[11px] text-[#2A332E]">
                                                <span class="text-[#68706C] font-medium">{{ $item['label'] }}:</span>
                                                @if ($item['before'] !== null)
                                                    <span class="line-through text-rose-600/80">{{ $item['before'] }}</span>
                                                    <span class="text-[#A8763E]">&rarr;</span>
                                                @endif
                                                <span class="font-semibold text-[#16231D]">{{ $item['value'] }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                    @if (count($fmt['details']) > 3)
                                        <button type="button" @click="open = !open" class="mt-1.5 text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">
                                            <span x-show="!open">+ Lihat {{ count($fmt['details']) - 3 }} detail lainnya</span>
                                            <span x-show="open" x-cloak>Tutup detail</span>
                                        </button>
                                        <div x-show="open" x-cloak class="mt-2 pt-2 border-t border-dashed border-[#E3DCCE] flex flex-wrap gap-1.5">
                                            @foreach (array_slice($fmt['details'], 3) as $item)
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-[#E7E2D6] text-[11px] text-[#2A332E]">
                                                    <span class="text-[#68706C] font-medium">{{ $item['label'] }}:</span>
                                                    @if ($item['before'] !== null)
                                                        <span class="line-through text-rose-600/80">{{ $item['before'] }}</span>
                                                        <span class="text-[#A8763E]">&rarr;</span>
                                                    @endif
                                                    <span class="font-semibold text-[#16231D]">{{ $item['value'] }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <span class="text-[#5C6B63]">{{ $fmt['summary'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-[#5C6B63]">
                                Tidak ada catatan log yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-[#E3DCCE] bg-[#FAF8F4]/50">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
