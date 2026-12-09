@extends('layouts.admin')

@section('title', 'Buat Booking Manual')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-serif text-2xl font-bold">Buat Booking Manual</h1>
            <p class="text-xs text-slate-500 mt-0.5">Untuk pemesanan langsung melalui telepon atau chat WhatsApp.</p>
        </div>
        <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Kembali</a>
    </div>

    <form
        action="{{ route('admin.bookings.store') }}"
        method="POST"
        class="bg-white rounded-2xl border border-[#E3DCCE] p-6 shadow-sm space-y-4"
        x-data="{
            confirmDp: false,
            checkin: @js(old('checkin_date', $today)),
            checkout: @js(old('checkout_date', '')),
            init() {
                this.$watch('checkin', () => this.syncCheckout());
                this.syncCheckout();
            },
            minCheckout() {
                if (!this.checkin) return '{{ $today }}';
                const [y, m, day] = this.checkin.split('-').map(Number);
                const d = new Date(Date.UTC(y, m - 1, day + 1));
                return d.toISOString().slice(0, 10);
            },
            syncCheckout() {
                if (this.checkin && (!this.checkout || this.checkout <= this.checkin)) {
                    this.checkout = this.minCheckout();
                }
            }
        }"
    >
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Villa *</label>
                <select name="villa_id" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 bg-white text-sm">
                    @foreach ($villas as $v)
                        <option value="{{ $v->id }}" @selected(old('villa_id') == $v->id)>{{ $v->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Sumber Booking *</label>
                <select name="sumber" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 bg-white text-sm">
                    <option value="wa">Chat WhatsApp Langsung</option>
                    <option value="manual">Telepon / Manual</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Check-in (14.00 WIB) *</label>
                <input type="date" name="checkin_date" x-model="checkin" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Check-out (12.00 WIB) *</label>
                <input type="date" name="checkout_date" x-model="checkout" :min="minCheckout()" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Jumlah Tamu *</label>
                <input type="number" name="jumlah_tamu" min="1" value="{{ old('jumlah_tamu', 4) }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Tamu *</label>
                <input type="text" name="nama" value="{{ old('nama') }}" required class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">No. WhatsApp *</label>
                <input type="text" name="wa_number" value="{{ old('wa_number') }}" required placeholder="0812xxxxxxxx" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Biaya Tambahan (Rp)</label>
                <input type="number" name="biaya_tambahan" min="0" value="{{ old('biaya_tambahan', 0) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Ket. Biaya Tambahan</label>
                <input type="text" name="catatan_biaya_tambahan" value="{{ old('catatan_biaya_tambahan') }}" placeholder="Extra bed / tamu ekstra" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Biaya Admin (Rp)</label>
                <input type="number" name="biaya_admin" min="0" value="{{ old('biaya_admin', $defaultAdminFee) }}" class="w-full min-h-[40px] px-3 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Tamu</label>
                <textarea name="catatan_tamu" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ old('catatan_tamu') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Internal Admin</label>
                <textarea name="catatan_internal" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">{{ old('catatan_internal') }}</textarea>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-amber-900">
                <input type="checkbox" name="confirm_dp" value="1" x-model="confirmDp">
                <span>DP sudah dibayar — langsung kunci tanggal sekarang</span>
            </label>
            <div x-show="confirmDp" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Nominal DP / Bayar Masuk (Rp)</label>
                    <input type="number" name="dp_paid_nominal" min="1" placeholder="Isi nominal transfer masuk" class="w-full min-h-[38px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                </div>
                <label class="inline-flex items-center gap-2 text-xs pt-5">
                    <input type="checkbox" name="issue_code" value="1" checked>
                    <span>Sekaligus terbitkan kode booking</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl bg-[#172A22] hover:bg-[#223B30] text-white text-sm font-semibold">
                Simpan Booking
            </button>
        </div>
    </form>
</div>
@endsection
