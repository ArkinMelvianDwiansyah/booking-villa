@extends('layouts.public')

@section('title', 'Syarat Booking & Kebijakan Privasi — ' . ($site['name'] ?? 'Villa Dieng Pilihan'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-14 md:pt-14 md:pb-20 space-y-10">
    {{-- Editorial Header --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end pb-8 border-b border-[#E7E5DE]">
        <div class="lg:col-span-8">
            <h1 class="text-3xl sm:text-5xl font-bold tracking-tight leading-[1.08] text-[#141917]">
                Syarat Booking &amp; Kebijakan Privasi
            </h1>
        </div>
        <div class="lg:col-span-4 lg:text-right">
            <p class="text-xs sm:text-sm text-[#68706C]">
                Berlaku untuk seluruh unit {{ $site['name'] ?? 'Villa Dieng Pilihan' }}.<br>
                Seluruh batas waktu mengikuti <strong class="text-[#141917]">WIB (Asia/Jakarta)</strong>.
            </p>
        </div>
    </section>

    {{-- 4 Quick-Reference Summary Cards --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-[22px] bg-[#F4F3EF] space-y-1.5">
            <div class="text-xs font-bold text-[#1E4638]">01 &middot; Jam Menginap</div>
            <div class="text-base font-bold text-[#141917]">CI 14.00 · CO 12.00 WIB</div>
            <p class="text-xs text-[#68706C] leading-relaxed">Check-in dimulai pukul 14.00 WIB dan check-out paling lambat pukul 12.00 WIB keesokan hari.</p>
        </div>
        <div class="p-5 rounded-[22px] bg-[#F4F3EF] space-y-1.5">
            <div class="text-xs font-bold text-[#1E4638]">02 &middot; Kunci Tanggal</div>
            <div class="text-base font-bold text-[#141917]">Resmi Setelah DP</div>
            <p class="text-xs text-[#68706C] leading-relaxed">Draft WhatsApp belum mengunci kalender. Tanggal dikunci dan kode booking terbit setelah DP diterima.</p>
        </div>
        <div class="p-5 rounded-[22px] bg-[#F4F3EF] space-y-1.5">
            <div class="text-xs font-bold text-[#1E4638]">03 &middot; Perubahan Jadwal</div>
            <div class="text-base font-bold text-[#141917]">Fleksibel Hingga H-7</div>
            <p class="text-xs text-[#68706C] leading-relaxed">Pengajuan pindah tanggal (reschedule) dan pembatalan berhak atas refund dilakukan maksimal H-7.</p>
        </div>
        <div class="p-5 rounded-[22px] bg-[#F4F3EF] space-y-1.5">
            <div class="text-xs font-bold text-[#1E4638]">04 &middot; Keamanan Data</div>
            <div class="text-base font-bold text-[#141917]">KTP Terenkripsi Privat</div>
            <p class="text-xs text-[#68706C] leading-relaxed">Dokumen identitas hanya digunakan untuk registrasi tamu sesuai aturan lokal dan disimpan terenkripsi.</p>
        </div>
    </section>

    {{-- 2-Column Editorial Document Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        {{-- Sticky Left Navigation & Help Card --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">
            <div class="p-5 rounded-[24px] border border-[#E7E5DE] bg-white space-y-3">
                <div class="text-xs font-bold text-[#68706C]">Daftar Bagian</div>
                <nav class="space-y-1 text-sm font-semibold">
                    <a href="#syarat-booking" class="block px-3.5 py-2.5 rounded-xl hover:bg-[#F4F3EF] text-[#141917] transition">
                        1. Syarat &amp; Ketentuan Booking
                    </a>
                    <a href="#kebijakan-privasi" class="block px-3.5 py-2.5 rounded-xl hover:bg-[#F4F3EF] text-[#141917] transition">
                        2. Kebijakan Privasi &amp; Data KTP
                    </a>
                </nav>
            </div>

            <div class="p-5 rounded-[24px] bg-[#142F25] text-white space-y-3">
                <h2 class="text-base font-bold text-white">Ada pertanyaan khusus?</h2>
                <p class="text-xs text-white/80 leading-relaxed">
                    Jika Anda butuh klarifikasi soal kapasitas tambahan, jam kedatangan malam hari, atau pengembalian deposit kerusakan, hubungi pengelola langsung.
                </p>
                <a href="{{ $generalWaUrl }}" target="_blank" rel="noopener" onclick="window.villaTrack?.waGeneral('PolicyPage')" class="inline-flex items-center justify-center w-full px-4 py-2.5 min-h-[44px] rounded-full bg-white hover:bg-[#F4F3EF] text-[#141917] text-xs font-semibold transition">
                    Tanya via WhatsApp
                </a>
            </div>
        </aside>

        {{-- Right Detailed Clauses --}}
        <div class="lg:col-span-8 space-y-8 min-w-0">
            <article id="syarat-booking" class="scroll-mt-24 bg-white rounded-[24px] border border-[#E7E5DE] p-6 sm:p-8">
                <div class="space-y-4 text-sm sm:text-[15px] leading-relaxed text-[#141917] max-w-[68ch] [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-[#141917] [&_h2]:mt-2 [&_h2]:mb-3 [&_h3]:text-base [&_h3]:font-bold [&_h3]:mt-5 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_li]:text-[#35403B]">
                    {!! $bookingHtml !!}
                </div>
            </article>

            <article id="kebijakan-privasi" class="scroll-mt-24 bg-white rounded-[24px] border border-[#E7E5DE] p-6 sm:p-8">
                <div class="space-y-4 text-sm sm:text-[15px] leading-relaxed text-[#141917] max-w-[68ch] [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-[#141917] [&_h2]:mt-2 [&_h2]:mb-3 [&_h3]:text-base [&_h3]:font-bold [&_h3]:mt-5 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_li]:text-[#35403B]">
                    {!! $privacyHtml !!}
                </div>
            </article>
        </div>
    </div>
</div>
@endsection
