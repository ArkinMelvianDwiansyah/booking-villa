@extends('layouts.admin')

@section('title', 'Tambah Villa Baru')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8763E]">Katalog Properti</p>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#16231D]">Tambah Villa Baru</h1>
            <p class="text-xs text-[#6B705C] mt-0.5">Lengkapi identitas unit, kapasitas, tarif weekday/weekend, titik peta, fasilitas, dan FAQ tamu.</p>
        </div>
        <a href="{{ route('admin.villas.index') }}" class="px-4 py-2 rounded-full border border-[#D8CEBC] bg-white hover:bg-[#FAF6EE] text-xs font-semibold text-[#4A5043] transition">
            &larr; Kembali ke Daftar Villa
        </a>
    </div>

    <form action="{{ route('admin.villas.store') }}" method="POST">
        @csrf
        @include('admin.villas._form', ['submitLabel' => 'Simpan Villa & Lanjut Unggah Foto'])
    </form>
</div>
@endsection
