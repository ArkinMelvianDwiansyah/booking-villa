@extends('layouts.admin')

@section('title', 'Ringkasan Operasional')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <p class="text-[11px] uppercase tracking-[0.18em] text-[#A8763E] font-semibold">Operasional Harian</p>
        <h1 class="font-serif text-2xl md:text-3xl font-semibold text-[#16231D] mt-0.5">Ringkasan Operasional</h1>
        <p class="text-xs text-[#5C6B63] mt-0.5">Pantau booking masuk, performa seluruh unit villa, jadwal check-in (14.00 WIB), dan tindakan mendesak harian.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.villas.create') }}" class="inline-flex items-center px-4 py-2.5 min-h-[44px] rounded-full border border-[#D8D0C0] bg-white hover:bg-[#F9F6F0] text-[#16231D] text-xs font-semibold transition">
            + Tambah Villa
        </a>
        <a href="{{ route('admin.bookings.create') }}" class="inline-flex items-center px-5 py-2.5 min-h-[44px] rounded-full bg-[#172A22] hover:bg-[#223B30] text-[#F9F6F0] text-xs uppercase tracking-[0.12em] font-semibold transition shadow-sm">
            + Buat Booking Manual
        </a>
    </div>
</div>

{{-- Row 1: 4 Kartu Metrik Operasional Utama --}}
<div data-tour="dashboard-metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="bg-white rounded-2xl border border-[#E3DCCE] p-5 resort-card-shadow">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Menunggu Pembayaran</div>
        <div class="text-2xl md:text-3xl font-bold text-[#16231D] mt-1.5 tabular-nums">{{ $metrics['waiting_count'] }}</div>
        <div class="text-[11px] text-[#5C6B63] mt-1">Ditambah {{ $metrics['draft_count'] }} draft baru</div>
    </div>
    <div class="bg-white rounded-2xl border border-[#E3DCCE] p-5 resort-card-shadow">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Check-in Hari Ini / 7 Hari</div>
        <div class="text-2xl md:text-3xl font-bold text-[#16231D] mt-1.5 tabular-nums">{{ $metrics['checkins_today'] }} <span class="text-sm font-normal text-[#5C6B63]">/ {{ $metrics['checkins_week'] }}</span></div>
        <div class="text-[11px] text-[#5C6B63] mt-1">{{ $metrics['confirmed_count'] }} terkonfirmasi &middot; {{ $metrics['checkin_count'] }} menginap</div>
    </div>
    <div class="bg-white rounded-2xl border border-[#E3DCCE] p-5 resort-card-shadow">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Okupansi Bulan Ini</div>
        <div class="text-2xl md:text-3xl font-bold text-[#16231D] mt-1.5 tabular-nums">{{ $metrics['occupancy_percent'] }}%</div>
        <div class="text-[11px] text-[#5C6B63] mt-1 tabular-nums">{{ $metrics['occupied_nights_month'] }} / {{ $metrics['capacity_nights_month'] }} malam terisi</div>
    </div>
    <div class="bg-[#172A22] text-white rounded-2xl border border-[#172A22] p-5 resort-card-shadow">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#D6B48A]">Omzet Sewa Bulan Ini</div>
        <div class="text-xl md:text-2xl font-bold mt-1.5 tabular-nums">Rp {{ number_format($metrics['monthly_revenue'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-[#B8C4BC] mt-1 tabular-nums">Total semua periode: <strong class="text-white">Rp {{ number_format($metrics['total_confirmed_revenue'], 0, ',', '.') }}</strong></div>
    </div>
</div>

{{-- Row 2: 4 Kartu Inventori, Distribusi Booking, Tamu & Kas Masuk --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="{{ route('admin.villas.index') }}" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 hover:border-[#1E4638]/40 transition">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Inventori Villa</div>
        <div class="text-xl md:text-2xl font-bold text-[#1E4638] mt-1 tabular-nums">{{ $metrics['active_villas'] }} <span class="text-xs font-normal text-[#5C6B63]">aktif / {{ $metrics['total_villas'] }} unit</span></div>
        <div class="text-[11px] text-[#5C6B63] mt-1 tabular-nums">{{ $metrics['total_photos'] }} foto WebP &middot; {{ $metrics['total_amenities'] }} fasilitas</div>
    </a>
    <a href="{{ route('admin.bookings.index') }}" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 hover:border-[#1E4638]/40 transition">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Total Order Booking</div>
        <div class="text-xl md:text-2xl font-bold text-[#16231D] mt-1 tabular-nums">{{ $metrics['total_bookings'] }} <span class="text-xs font-normal text-[#5C6B63]">order tercatat</span></div>
        <div class="text-[11px] text-[#5C6B63] mt-1">{{ $metrics['completed_count'] }} selesai &middot; {{ $metrics['confirmed_count'] }} aktif &middot; {{ $metrics['cancelled_count'] }} batal</div>
    </a>
    <a href="{{ route('admin.guests.index') }}" class="bg-white rounded-2xl border border-[#E3DCCE] p-4 hover:border-[#1E4638]/40 transition">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Data Tamu &amp; KTP</div>
        <div class="text-xl md:text-2xl font-bold text-[#16231D] mt-1 tabular-nums">{{ $metrics['total_guests'] }} <span class="text-xs font-normal text-[#5C6B63]">tamu</span></div>
        <div class="text-[11px] text-[#5C6B63] mt-1">{{ $metrics['guests_with_ktp'] }} tamu verifikasi KTP ({{ $metrics['total_ktp_docs'] }} file)</div>
    </a>
    <div class="bg-white rounded-2xl border border-[#E3DCCE] p-4">
        <div class="text-[11px] uppercase tracking-wider font-semibold text-[#5C6B63]">Dana Sewa Diterima</div>
        <div class="text-xl md:text-2xl font-bold text-emerald-700 mt-1 tabular-nums">Rp {{ number_format($metrics['total_payments_received'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-[#5C6B63] mt-1">DP &amp; pelunasan bersih &middot; {{ $metrics['followup_count'] }}x FU WA</div>
    </div>
</div>

{{-- Panel Perlu Tindakan --}}
<section class="bg-white rounded-2xl border border-[#E3DCCE] p-5 md:p-6 resort-card-shadow mb-6">
    <div class="flex items-center justify-between gap-2 mb-4">
        <h2 class="font-serif text-lg font-semibold text-[#16231D]">Perlu Tindakan ({{ $actions['total_action_count'] }})</h2>
    </div>

    @if ($actions['total_action_count'] === 0)
        <p class="text-sm text-[#5C6B63]">Semua beres — tidak ada antrian tindakan mendesak saat ini.</p>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            @if ($actions['fresh_drafts']->isNotEmpty())
                <div class="p-4 rounded-xl bg-amber-50/80 border border-amber-200">
                    <div class="font-semibold text-amber-950 mb-2">Draft Baru Belum Diproses ({{ $actions['fresh_drafts']->count() }})</div>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($actions['fresh_drafts']->take(5) as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="underline font-semibold text-[#172A22]">{{ $b->draft_token }}</a>
                                &middot; {{ $b->villa?->nama }} ({{ $b->checkin_date->format('d M') }}) &mdash; {{ $b->displayGuestName() }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($actions['overlapping_waiting']->isNotEmpty())
                <div class="p-4 rounded-xl bg-red-50/80 border border-red-200">
                    <div class="font-semibold text-red-950 mb-2">Potensi Tumpang Tindih Menunggu DP ({{ $actions['overlapping_waiting']->count() }})</div>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($actions['overlapping_waiting']->take(5) as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="underline font-semibold text-red-900">{{ $b->draft_token }}</a>
                                &middot; {{ $b->villa?->nama }} ({{ $b->checkin_date->format('d M') }}–{{ $b->checkout_date->format('d M') }})
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($actions['overdue_dp']->isNotEmpty())
                <div class="p-4 rounded-xl bg-orange-50/80 border border-orange-200">
                    <div class="font-semibold text-orange-950 mb-2">DP Lewat Batas Waktu ({{ $actions['overdue_dp']->count() }})</div>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($actions['overdue_dp']->take(5) as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="underline font-semibold text-orange-900">{{ $b->draft_token }}</a>
                                &middot; {{ $b->displayGuestName() }} (batas {{ $b->batas_dp_at?->format('d M H:i') }})
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($actions['unpaid_near_deadline']->isNotEmpty())
                <div class="p-4 rounded-xl bg-rose-50/80 border border-rose-200">
                    <div class="font-semibold text-rose-950 mb-2">Pelunasan H-7 Jatuh Tempo / Lewat ({{ $actions['unpaid_near_deadline']->count() }})</div>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($actions['unpaid_near_deadline']->take(5) as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="underline font-semibold text-rose-900">{{ $b->kode_booking ?: $b->draft_token }}</a>
                                &middot; {{ $b->displayGuestName() }} (Sisa Rp {{ number_format($b->remainingBalance(), 0, ',', '.') }})
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($actions['missing_ktp_checkins']->isNotEmpty())
                <div class="p-4 rounded-xl bg-[#EFECE4] border border-[#D6B48A]">
                    <div class="font-semibold text-[#16231D] mb-2">Check-in Hari Ini / H-1 Belum Ada KTP ({{ $actions['missing_ktp_checkins']->count() }})</div>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($actions['missing_ktp_checkins']->take(5) as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="underline font-semibold text-[#172A22]">{{ $b->kode_booking ?: $b->draft_token }}</a>
                                &middot; {{ $b->villa?->nama }} (Check-in {{ $b->checkin_date->format('d M') }})
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</section>

{{-- Row 3: Performa per Villa & Log Aktivitas Terbaru --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    {{-- Performa Unit Villa --}}
    <section class="lg:col-span-7 bg-white rounded-2xl border border-[#E3DCCE] resort-card-shadow overflow-hidden flex flex-col">
        <div class="p-5 border-b border-[#E3DCCE] flex items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-lg font-semibold text-[#16231D]">Performa &amp; Kontribusi per Villa</h2>
                <p class="text-[11px] text-[#5C6B63]">Urutan berdasarkan omzet booking terkonfirmasi &amp; selesai ({{ $villaPerformance->count() }} unit).</p>
            </div>
            <a href="{{ route('admin.villas.index') }}" class="text-xs font-semibold text-[#A8763E] hover:underline shrink-0">Kelola Villa &rarr;</a>
        </div>
        <div class="p-5 space-y-3.5 max-h-[380px] overflow-y-auto">
            @php $maxRev = max(1, (int) $villaPerformance->max('revenue')); @endphp
            @forelse ($villaPerformance as $vp)
                @php $pct = $vp['revenue'] > 0 ? max(6, (int) round(($vp['revenue'] / $maxRev) * 100)) : 0; @endphp
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0 flex items-center gap-2">
                            <a href="{{ route('admin.villas.edit', $vp['id']) }}" class="font-semibold text-[#16231D] hover:text-[#1E4638] truncate">{{ $vp['nama'] }}</a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium {{ $vp['status'] === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $vp['photos_count'] }} foto
                            </span>
                        </div>
                        <div class="text-right shrink-0 tabular-nums">
                            <span class="font-bold text-[#16231D]">Rp {{ number_format($vp['revenue'], 0, ',', '.') }}</span>
                            <span class="text-[11px] text-[#5C6B63] ml-1">({{ $vp['bookings_count'] }} order &middot; {{ $vp['nights_count'] }} mlm)</span>
                        </div>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#EFECE4] overflow-hidden">
                        <div class="h-full rounded-full bg-[#1E4638] transition-all" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#5C6B63]">Belum ada data unit villa.</p>
            @endforelse
        </div>
    </section>

    {{-- Aktivitas Operasional Terbaru --}}
    <section class="lg:col-span-5 bg-white rounded-2xl border border-[#E3DCCE] resort-card-shadow overflow-hidden flex flex-col">
        <div class="p-5 border-b border-[#E3DCCE] flex items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-lg font-semibold text-[#16231D]">Aktivitas Terbaru</h2>
                <p class="text-[11px] text-[#5C6B63]">Catatan operasional terakhir secara real-time.</p>
            </div>
            @if (auth()->user()?->isOwner())
                <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-semibold text-[#A8763E] hover:underline shrink-0">Log Lengkap &rarr;</a>
            @endif
        </div>
        <div class="divide-y divide-[#EFECE4] max-h-[380px] overflow-y-auto">
            @forelse ($recentLogs as $log)
                @php $fmt = $formattedRecentLogs[$log->id]; @endphp
                <div class="px-5 py-3 hover:bg-[#FAF8F4]/70 transition">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $fmt['badge_class'] }}">
                            {{ $fmt['category_label'] }}
                        </span>
                        <span class="text-[10px] text-[#68706C] tabular-nums">{{ $log->created_at->format('d M H:i') }}</span>
                    </div>
                    <div class="text-xs font-semibold text-[#16231D]">{{ $fmt['title'] }}</div>
                    <div class="text-[11px] text-[#5C6B63] mt-0.5 line-clamp-1">{{ $fmt['summary'] }}</div>
                    <div class="text-[10px] text-[#838E88] mt-1">Oleh {{ $log->user?->name ?: 'Tamu / Sistem' }} &middot; {{ $fmt['entity_label'] }}</div>
                </div>
            @empty
                <div class="p-5 text-xs text-[#5C6B63]">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </section>
</div>

{{-- Booking Terbaru --}}
<section class="bg-white rounded-2xl border border-[#E3DCCE] resort-card-shadow overflow-hidden">
    <div class="p-5 border-b border-[#E3DCCE] flex items-center justify-between">
        <div>
            <h2 class="font-serif text-lg font-semibold text-[#16231D]">Booking Terbaru</h2>
            <p class="text-[11px] text-[#5C6B63]">10 transaksi booking terakhir dari website, WhatsApp, maupun input manual.</p>
        </div>
        <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-[#A8763E] hover:underline">Lihat Semua &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F6F0] text-[11px] tracking-wider text-[#5C6B63] uppercase">
                <tr>
                    <th class="px-5 py-3">Kode / Draft</th>
                    <th class="px-5 py-3">Tamu</th>
                    <th class="px-5 py-3">Villa</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Total Sewa</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Bayar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E3DCCE]">
                @forelse ($recentBookings as $b)
                    <tr class="hover:bg-[#F9F6F0]/70 transition">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold text-[#A8763E] hover:underline block">
                                {{ $b->kode_booking ?: $b->draft_token }}
                            </a>
                            <span class="text-[10px] uppercase tracking-wider text-[#68706C]">{{ $b->sumber }}</span>
                        </td>
                        <td class="px-5 py-3.5 font-medium text-[#16231D]">{{ $b->displayGuestName() }}</td>
                        <td class="px-5 py-3.5 text-[#3F4643]">{{ $b->villa?->nama }}</td>
                        <td class="px-5 py-3.5 tabular-nums text-xs">
                            <div>{{ $b->checkin_date->format('d M') }}–{{ $b->checkout_date->format('d M Y') }}</div>
                            <div class="text-[#68706C]">{{ $b->malam }} malam &middot; {{ $b->jumlah_tamu }} tamu</div>
                        </td>
                        <td class="px-5 py-3.5 tabular-nums font-semibold text-[#16231D]">
                            Rp {{ number_format($b->total, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $b->status->badgeClass() }}">
                                {{ $b->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $b->status_pembayaran->badgeClass() }}">
                                {{ $b->status_pembayaran->label() }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-[#5C6B63]">Belum ada booking tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
