@extends('layouts.admin')

@section('title', 'Panduan & Tur Penggunaan Aplikasi')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    {{-- Hero Panduan --}}
    <section class="rounded-3xl bg-[#172A22] text-[#F9F6F0] p-6 sm:p-8 shadow-md relative overflow-hidden">
        <div class="max-w-3xl space-y-3 relative z-10">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-[#E9C48C] text-[11px] font-semibold uppercase tracking-[0.16em]">
                Pusat Bantuan Admin &amp; Owner
            </span>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold leading-tight">
                Panduan Lengkap Operasional {{ $siteBrandName ?? 'Villa Dieng' }}
            </h1>
            <p class="text-sm text-[#D7E0DA] leading-relaxed">
                Pelajari alur pemesanan villa utuh dari tamu masuk via website/WhatsApp, penguncian tanggal DP, pengelolaan kalender blok perawatan, verifikasi KTP, hingga check-out tamu pukul 12.00 WIB.
            </p>
            <div class="pt-2 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    @click="startTour(0)"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#A8763E] hover:bg-[#BA864C] text-white text-xs sm:text-sm font-semibold transition cursor-pointer shadow-sm"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Mulai Tur Cepat Interaktif (7 Langkah)</span>
                </button>
                <a href="{{ route('admin.bookings.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold transition">
                    Coba Booking Manual &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- 4 Tahap Siklus Pesanan --}}
    <section class="rounded-3xl bg-white border border-[#E3DCCE] p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-xl font-bold text-[#16231D]">Alur Siklus Booking Villa (Dari Order hingga Check-out)</h2>
                <p class="text-xs text-[#6B705C]">Standar waktu Dieng: Check-in dimulai pukul <strong>14.00 WIB</strong>, Check-out hari berikutnya maksimal pukul <strong>12.00 WIB</strong>.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#F9F6F0] border border-[#E5DEC9] text-[11px] font-semibold text-[#4A5043]">
                1 Malam = Check-in tgl X, Check-out tgl X+1
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-[#FAF8F4] border border-[#E5DEC9] p-4 space-y-2">
                <div class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-800 text-[11px] font-bold">Tahap 1 &bull; Draft</div>
                <h3 class="font-bold text-sm text-[#16231D]">Permintaan Masuk</h3>
                <p class="text-xs text-[#4A5043] leading-relaxed">
                    Tamu mengisi kalkulator tanggal di website lalu diarahkan ke WhatsApp admin membawa kode draft (cth. <code class="font-mono bg-white px-1 rounded">DRF-XXXXXX</code>), atau admin mencatat via Booking Manual.
                </p>
            </div>
            <div class="rounded-2xl bg-[#FEF9EC] border border-[#EAD49B] p-4 space-y-2">
                <div class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-900 text-[11px] font-bold">Tahap 2 &bull; Konfirmasi DP</div>
                <h3 class="font-bold text-sm text-[#16231D]">Kunci Tanggal Kalender</h3>
                <p class="text-xs text-[#4A5043] leading-relaxed">
                    Setelah bukti transfer DP diterima, buka detail booking lalu klik <strong>Konfirmasi DP &amp; Kunci Malam</strong>. Tanggal langsung terkunci dan kode booking resmi diterbitkan.
                </p>
            </div>
            <div class="rounded-2xl bg-emerald-50/70 border border-emerald-200 p-4 space-y-2">
                <div class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-200 text-emerald-900 text-[11px] font-bold">Tahap 3 &bull; Pelunasan &amp; KTP</div>
                <h3 class="font-bold text-sm text-[#16231D]">H-7 Pelunasan &amp; Check-in</h3>
                <p class="text-xs text-[#4A5043] leading-relaxed">
                    Kirim pengingat pelunasan (Template WA B4/B5), catat pembayaran lunas di tab Pembayaran, unggah foto KTP tamu di tab Tamu, lalu tandai <strong>Check-in (14.00 WIB)</strong> saat tamu tiba.
                </p>
            </div>
            <div class="rounded-2xl bg-[#F4F7F5] border border-[#CFE0D7] p-4 space-y-2">
                <div class="inline-flex px-2.5 py-0.5 rounded-full bg-[#172A22] text-white text-[11px] font-bold">Tahap 4 &bull; Selesai</div>
                <h3 class="font-bold text-sm text-[#16231D]">Check-out &amp; Deposit</h3>
                <p class="text-xs text-[#4A5043] leading-relaxed">
                    Saat tamu check-out pukul 12.00 WIB dan kondisi unit diperiksa aman, klik <strong>Selesaikan Booking</strong>, kembalikan deposit kunci (jika ada), lalu minta ulasan tamu.
                </p>
            </div>
        </div>
    </section>

    {{-- Panduan Fitur Utama --}}
    <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <article class="rounded-3xl bg-white border border-[#E3DCCE] p-6 shadow-xs flex flex-col justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-lg font-bold text-[#16231D]">1. Membuat Booking Manual Bebas Bentrok</h3>
                    <button type="button" @click="startTour(1)" class="text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">Lihat di Tur &rarr;</button>
                </div>
                <ol class="list-decimal list-inside space-y-1.5 text-xs text-[#4A5043] leading-relaxed">
                    <li>Buka menu <strong>Booking &rarr; + Booking Manual</strong>.</li>
                    <li>Pilih unit villa untuk melihat kapasitas tamu maksimal, jam check-in/out, serta tarif weekday dan weekend.</li>
                    <li>Klik tanggal check-in dan check-out langsung pada <strong>Kalender 2 Bulan</strong>. Tanggal bertanda <span class="font-semibold">BLOK</span> (perawatan) atau <span class="font-semibold">ISI</span> otomatis terkunci.</li>
                    <li>Pastikan jumlah tamu tidak melebihi kapasitas standar (atau centang persetujuan extra bed bila disepakati).</li>
                    <li>Klik <strong>DP Standar</strong> atau <strong>Lunas 100%</strong>, lalu tekan <strong>Simpan Booking Manual</strong>.</li>
                </ol>
            </div>
            <div>
                <a href="{{ route('admin.bookings.create') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition">
                    Buka Booking Manual &rarr;
                </a>
            </div>
        </article>

        <article class="rounded-3xl bg-white border border-[#E3DCCE] p-6 shadow-xs flex flex-col justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-lg font-bold text-[#16231D]">2. Blokir Tanggal &amp; Tarif Musiman di Kalender</h3>
                    <button type="button" @click="startTour(2)" class="text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">Lihat di Tur &rarr;</button>
                </div>
                <ol class="list-decimal list-inside space-y-1.5 text-xs text-[#4A5043] leading-relaxed">
                    <li>Buka menu <strong>Kalender Villa</strong> lalu pilih unit villa di pojok kanan atas.</li>
                    <li>Klik tanggal awal di kalender, lalu klik tanggal akhir (misalnya tanggal 22 &rarr; 23 untuk 2 hari perawatan).</li>
                    <li>Pilih panel <strong>Blok Tanggal Manual</strong> untuk menutup jadwal dari pemesanan tamu, atau <strong>Tambah Override Harga</strong> untuk menetapkan tarif khusus Natal/Tahun Baru/Libur Panjang.</li>
                    <li>Semua blokir dan harga khusus langsung aktif seketika di halaman publik dan form Booking Manual.</li>
                </ol>
            </div>
            <div>
                <a href="{{ route('admin.calendar.index') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition">
                    Buka Kalender Villa &rarr;
                </a>
            </div>
        </article>

        <article class="rounded-3xl bg-white border border-[#E3DCCE] p-6 shadow-xs flex flex-col justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-lg font-bold text-[#16231D]">3. Kelola Tamu, KTP &amp; Kirim Pesan WhatsApp</h3>
                    <button type="button" @click="startTour(4)" class="text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">Lihat di Tur &rarr;</button>
                </div>
                <ol class="list-decimal list-inside space-y-1.5 text-xs text-[#4A5043] leading-relaxed">
                    <li>Menu <strong>Tamu &amp; KTP</strong> menampilkan riwayat kunjungan tamu, rentang check-in/out, total pembayaran, dan badge status berwarna (Hijau sukses, Kuning menunggu, Abu-abu draft, Merah batal).</li>
                    <li>Dokumen KTP disimpan di penyimpanan privat terenkripsi dan otomatis mencatat log audit setiap kali dilihat pengelola.</li>
                    <li>Gunakan tombol template WhatsApp (B1 s.d. B12) di halaman detail booking untuk mengirim balasan profesional tanpa salah ketik nominal.</li>
                </ol>
            </div>
            <div>
                <a href="{{ route('admin.guests.index') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition">
                    Buka Tamu &amp; KTP &rarr;
                </a>
            </div>
        </article>

        <article class="rounded-3xl bg-white border border-[#E3DCCE] p-6 shadow-xs flex flex-col justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-lg font-bold text-[#16231D]">4. Kustomisasi Brand, Rekening, Peta &amp; Sosmed</h3>
                    <button type="button" @click="startTour(5)" class="text-[11px] font-semibold text-[#A8763E] hover:underline cursor-pointer">Lihat di Tur &rarr;</button>
                </div>
                <ol class="list-decimal list-inside space-y-1.5 text-xs text-[#4A5043] leading-relaxed">
                    <li>Khusus Owner di menu <strong>Pengaturan Situs</strong>: unggah Logo Hitam (latar terang), Logo Putih (latar gelap), dan Favicon.</li>
                    <li>Gunakan tombol <strong>+ Tambah Rekening</strong> untuk menambahkan beberapa bank transfer sekaligus (BCA, BRI, Mandiri, QRIS).</li>
                    <li>Klik titik lokasi pada peta interaktif untuk menyinkronkan tombol Google Maps di halaman Kontak.</li>
                    <li>Isi URL Instagram, Facebook, X, TikTok, dan YouTube agar ikonnya otomatis muncul di footer situs publik.</li>
                </ol>
            </div>
            <div>
                @if ($isOwner)
                    <a href="{{ route('admin.settings.edit') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition">
                        Buka Pengaturan Situs &rarr;
                    </a>
                @else
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full bg-[#F5EFE6] text-[11px] font-semibold text-[#6B705C]">
                        Akses Pengaturan Situs khusus akun Owner
                    </span>
                @endif
            </div>
        </article>
    </section>

    {{-- Checklist Harian & Tips Tampilan --}}
    <section class="rounded-3xl bg-[#FAF8F4] border border-[#E3DCCE] p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
        <div class="lg:col-span-8 space-y-2">
            <h2 class="font-serif text-lg font-bold text-[#16231D]">Checklist Rutinitas Harian Pengelola</h2>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[#4A5043]">
                <li class="flex items-start gap-2"><span class="font-bold text-[#172A22]">&#10003;</span> <span>Pagi (08.00&ndash;11.30 WIB): Cek tamu check-out hari ini &amp; konfirmasi kebersihan unit.</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-[#172A22]">&#10003;</span> <span>Siang (12.00&ndash;14.00 WIB): Proses check-out pukul 12.00 &amp; siapkan unit check-in pukul 14.00.</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-[#172A22]">&#10003;</span> <span>Sore: Follow-up draft order DP &amp; pengingat pelunasan tamu H-7 check-in.</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-[#172A22]">&#10003;</span> <span>Tips Layar: Klik <strong>Sembunyikan Sidebar</strong> di kiri atas bila ingin melihat tabel/kalender lebih lebar.</span></li>
            </ul>
        </div>
        <div class="lg:col-span-4 flex lg:justify-end">
            <button type="button" @click="startTour(0)" class="w-full lg:w-auto px-5 py-3 rounded-full bg-[#172A22] hover:bg-[#234034] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                Putar Ulang Tur Cepat
            </button>
        </div>
    </section>
</div>
@endsection
