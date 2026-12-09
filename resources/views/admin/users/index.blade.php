@extends('layouts.admin')

@section('title', 'Pengguna Admin (Khusus Owner)')

@section('content')
<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="font-serif text-2xl font-bold">Pengguna Dashboard (Owner &amp; Admin)</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kelola akun, peran, status aktif, dan reset password.</p>
    </div>

    <form action="{{ route('admin.users.store') }}" method="POST" class="bg-white rounded-2xl border border-[#E3DCCE] p-5 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs text-slate-500 mb-1">Nama *</label>
            <input type="text" name="name" required class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-xs">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Email *</label>
            <input type="email" name="email" required class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-xs">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Password Min. 8 *</label>
            <input type="password" name="password" required minlength="8" class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 text-xs">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Peran</label>
            <select name="role" class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                <option value="admin">Admin</option>
                <option value="owner">Owner</option>
            </select>
        </div>
        <button type="submit" class="min-h-[38px] px-4 rounded-lg bg-[#172A22] hover:bg-[#223B30] text-white text-xs font-semibold">+ Tambah Akun</button>
    </form>

    <div class="bg-white rounded-2xl border border-[#E3DCCE] shadow-sm divide-y divide-[#E3DCCE]">
        @foreach ($users as $u)
            <form action="{{ route('admin.users.update', $u) }}" method="POST" class="p-4 grid grid-cols-1 md:grid-cols-6 gap-3 items-center text-xs">
                @csrf @method('PUT')
                <div class="md:col-span-2">
                    <input type="text" name="name" value="{{ $u->name }}" required class="w-full min-h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs font-semibold">
                    <div class="text-slate-500 mt-0.5">{{ $u->email }}</div>
                </div>
                <select name="role" class="min-h-[36px] px-2 rounded-lg border border-slate-300 bg-white text-xs">
                    <option value="admin" @selected($u->role === \App\Enums\UserRole::Admin)>Admin</option>
                    <option value="owner" @selected($u->role === \App\Enums\UserRole::Owner)>Owner</option>
                </select>
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="is_active" value="1" @checked($u->is_active)>
                    <span>Aktif</span>
                </label>
                <input type="password" name="new_password" minlength="8" placeholder="Password baru (ops.)" class="min-h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs">
                <button type="submit" class="px-3 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan</button>
            </form>
        @endforeach
    </div>
</div>
@endsection
