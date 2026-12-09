@extends('layouts.admin')

@section('title', 'Tambah Villa Baru')

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="font-serif text-2xl font-bold">Tambah Villa Baru</h1>
        <a href="{{ route('admin.villas.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Kembali</a>
    </div>

    <form action="{{ route('admin.villas.store') }}" method="POST" class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4">
        @csrf
        @include('admin.villas._form')
        <div class="pt-4 border-t border-[#E3DCCE] flex justify-end">
            <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">
                Simpan Villa &amp; Lanjut Unggah Foto
            </button>
        </div>
    </form>
</div>
@endsection
