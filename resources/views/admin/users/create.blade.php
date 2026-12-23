@extends('layouts.admin')

@section('title', 'Tambah Pengguna')
@section('page_title', 'Tambah Pengguna Baru')
@section('page_subtitle', "Buat akun baru yang langsung dapat login di aplikasi Flutter LET'S PAY")

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
    <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NIK (16 Digit)</label>
                <input type="text" name="nik" value="{{ old('nik') }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP *</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi *</label>
                <input type="password" name="password" required minlength="6"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">PIN Transaksi (5 Digit) *</label>
                <input type="text" name="pin" value="{{ old('pin', '12345') }}" required maxlength="10"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:border-navy-700 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Rekening (Opsional)</label>
                <input type="text" name="account_number" value="{{ old('account_number') }}" placeholder="Otomatis jika dikosongkan"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:border-navy-700 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo Awal (Rp) *</label>
                <input type="number" name="balance" value="{{ old('balance', 12500000) }}" required min="0"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            </div>
        </div>

        <div class="pt-4 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold">
                Simpan Pengguna
            </button>
            <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
