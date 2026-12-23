@extends('layouts.admin')

@section('title', 'Transaksi')
@section('page_title', 'Riwayat Transaksi')
@section('page_subtitle', 'Semua transaksi pembayaran dari aplikasi Flutter tersimpan otomatis di sini')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-500">Total Transaksi (Hasil Filter)</div>
            <div class="text-2xl font-extrabold text-navy-900">{{ number_format($summaryCount) }}</div>
        </div>
        <a href="{{ route('admin.transactions.export') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
            Export CSV
        </a>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
        <div class="text-xs text-slate-500">Total Volume Sukses (Hasil Filter)</div>
        <div class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($summaryVolume, 0, ',', '.') }}</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 mb-6">
    <form method="GET" action="{{ route('admin.transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no trx, resi, penerima, provider..."
               class="sm:col-span-2 px-4 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
        <select name="category" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            <option value="">Semua Kategori</option>
            @foreach($categories as $key => $label)
                <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            <option value="">Semua Status</option>
            <option value="success" @selected(request('status') === 'success')>Success</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="failed" @selected(request('status') === 'failed')>Failed</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold">Filter</button>
            @if(request()->hasAny(['search', 'category', 'status', 'date']))
                <a href="{{ route('admin.transactions.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3.5">No. Transaksi &amp; Waktu</th>
                    <th class="px-5 py-3.5">Pengirim</th>
                    <th class="px-5 py-3.5">Layanan &amp; Tujuan</th>
                    <th class="px-5 py-3.5 text-right">Total</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $trx)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <div class="font-mono text-xs font-bold text-navy-900">{{ $trx->transaction_number }}</div>
                            <div class="text-xs text-slate-400">{{ optional($trx->transacted_at)->format('d M Y H:i') }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800">{{ $trx->source_account_name }}</div>
                            <div class="text-xs text-slate-400 font-mono">{{ $trx->source_account_number }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-slate-800">{{ $trx->transaction_type }}</div>
                            <div class="text-xs text-slate-400">{{ $trx->provider }} &bull; {{ $trx->recipient_name }} ({{ $trx->account_number }})</div>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="font-bold text-navy-900">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</div>
                            @if($trx->admin_fee > 0)
                                <div class="text-[11px] text-slate-400">Fee: Rp {{ number_format($trx->admin_fee, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            @php
                                $badge = match($trx->status) {
                                    'success' => 'bg-emerald-50 text-emerald-700',
                                    'pending' => 'bg-amber-50 text-amber-700',
                                    default => 'bg-red-50 text-red-700',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge }}">{{ ucfirst($trx->status) }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.transactions.show', $trx) }}" class="text-xs font-semibold text-navy-700 hover:underline">Struk</a>
                            <form action="{{ route('admin.transactions.destroy', $trx) }}" method="POST" class="inline" onsubmit="return confirm('Hapus transaksi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">Belum ada transaksi ditemukan.</td>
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
