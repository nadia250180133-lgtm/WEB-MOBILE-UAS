@extends('layouts.admin')

@section('title', 'Edit Pengguna')
@section('page_title', 'Edit Pengguna: ' . $user->name)
@section('page_subtitle', 'Perbarui informasi akun, PIN, saldo, atau status aktif pengguna')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NIK</label>
                <input type="text" name="nik" value="{{ old('nik', $user->nik) }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP *</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Rekening *</label>
                <input type="text" name="account_number" value="{{ old('account_number', $user->account_number) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">PIN Transaksi *</label>
                <input type="text" name="pin" value="{{ old('pin', $user->pin) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Saldo (Rp) *</label>
                <input type="number" name="balance" value="{{ old('balance', $user->balance) }}" required min="0"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak diubah"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
        </div>

        <div class="pt-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300">
                Akun Aktif (diizinkan login di aplikasi Flutter)
            </label>
        </div>

        <div class="pt-4 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold">
                Simpan Perubahan
            </button>
            <a href="{{ route('admin.users.show', $user) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
