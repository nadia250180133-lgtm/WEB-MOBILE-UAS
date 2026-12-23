@extends('layouts.admin')

@section('title', 'Detail Pengguna')
@section('page_title', $user->name)
@section('page_subtitle', 'Detail profil, manajemen saldo (Top Up / Potong), dan riwayat transaksi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Profile Info -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <div class="flex items-center gap-4 mb-5">
            <div class="w-14 h-14 rounded-2xl bg-navy-900 text-white flex items-center justify-center font-extrabold text-xl">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h2 class="font-bold text-lg text-navy-900">{{ $user->name }}</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
        </div>

        <dl class="space-y-3 text-sm">
            <div class="flex justify-between">
                <dt class="text-slate-500">Email</dt>
                <dd class="font-medium text-slate-800">{{ $user->email }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">No. HP</dt>
                <dd class="font-medium text-slate-800">{{ $user->phone ?: '-' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">NIK</dt>
                <dd class="font-mono text-xs text-slate-800">{{ $user->nik ?: '-' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">No. Rekening</dt>
                <dd class="font-mono font-semibold text-navy-900">{{ $user->account_number }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-slate-500">PIN Transaksi</dt>
                <dd class="font-mono font-semibold text-slate-800">{{ $user->pin }}</dd>
            </div>
            <div class="flex justify-between pt-3 border-t border-slate-100">
                <dt class="text-slate-500">Total Transaksi</dt>
                <dd class="font-bold text-navy-900">Rp {{ number_format($totalSpent, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="mt-5 flex gap-2">
            <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 text-center py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold">
                Edit Profil
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex-1 text-center py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold">
                Kembali
            </a>
        </div>
    </div>

    <!-- Balance Card + Top Up Form -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <div class="p-5 rounded-2xl bg-gradient-to-r from-navy-900 to-navy-700 text-white mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-blue-200">Saldo Tersedia Saat Ini (Live Sync Flutter)</div>
                <div class="text-3xl font-extrabold mt-1">Rp {{ number_format($user->balance, 0, ',', '.') }}</div>
            </div>
            <div class="text-xs text-blue-100 font-mono bg-white/10 px-4 py-2 rounded-xl">
                Rek: {{ $user->account_number }}
            </div>
        </div>

        <h3 class="font-bold text-navy-900 text-sm mb-3">Kelola Saldo Pengguna (Top Up / Potong Saldo)</h3>
        <form action="{{ route('admin.users.adjust-balance', $user) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Aksi</label>
                <select name="type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
                    <option value="topup">Tambah Saldo (Top Up)</option>
                    <option value="deduct">Kurangi Saldo</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" min="1000" step="1000" required placeholder="500000"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Bonus / Top Up Manual"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                    Proses Perubahan Saldo &amp; Kirim Notifikasi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- User Transactions -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
        <h3 class="font-bold text-navy-900">Riwayat Transaksi {{ $user->name }}</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">No. Transaksi</th>
                    <th class="px-5 py-3">Layanan &amp; Penerima</th>
                    <th class="px-5 py-3 text-right">Total</th>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $trx)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-mono text-xs">
                            <a href="{{ route('admin.transactions.show', $trx) }}" class="text-navy-700 font-semibold hover:underline">
                                {{ $trx->transaction_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-slate-800">{{ $trx->transaction_type }}</div>
                            <div class="text-xs text-slate-400">{{ $trx->provider }} &rarr; {{ $trx->recipient_name }} ({{ $trx->account_number }})</div>
                        </td>
                        <td class="px-5 py-3.5 text-right font-bold text-navy-900">
                            Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-500">
                            {{ optional($trx->transacted_at)->format('d M Y H:i') }}
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                {{ ucfirst($trx->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-400 text-xs">Pengguna belum memiliki transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
