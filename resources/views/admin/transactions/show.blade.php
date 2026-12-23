@extends('layouts.admin')

@section('title', 'Detail Transaksi')
@section('page_title', 'Struk Transaksi ' . $transaction->transaction_number)
@section('page_subtitle', 'Detail lengkap transaksi dan pembaruan status')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="bg-navy-900 text-white px-6 py-6 flex items-center justify-between">
        <div>
            <div class="text-xs text-blue-200 uppercase tracking-wider">{{ $transaction->transaction_type }}</div>
            <div class="text-3xl font-extrabold mt-1">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</div>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-white/15 uppercase">{{ $transaction->status }}</span>
    </div>

    <div class="p-6 space-y-3 text-sm">
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Nomor Transaksi</span>
            <span class="font-mono font-semibold">{{ $transaction->transaction_number }}</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Nomor Resi</span>
            <span class="font-mono font-semibold">{{ $transaction->receipt_number }}</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Waktu Transaksi</span>
            <span class="font-medium">{{ optional($transaction->transacted_at)->format('d M Y, H:i:s') }}</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Sumber Dana</span>
            <span class="font-medium">{{ $transaction->source_account_name }} ({{ $transaction->source_bank }} - {{ $transaction->source_account_number }})</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Penyedia Layanan</span>
            <span class="font-medium">{{ $transaction->provider }}</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Penerima / Tujuan</span>
            <span class="font-medium">{{ $transaction->recipient_name }} ({{ $transaction->account_number }})</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Nominal Pokok</span>
            <span class="font-semibold">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between py-2 border-b border-slate-100">
            <span class="text-slate-500">Biaya Admin</span>
            <span class="font-semibold">Rp {{ number_format($transaction->admin_fee, 0, ',', '.') }}</span>
        </div>
        @if($transaction->notes)
            <div class="flex justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500">Catatan</span>
                <span class="font-medium">{{ $transaction->notes }}</span>
            </div>
        @endif

        <form action="{{ route('admin.transactions.status', $transaction) }}" method="POST" class="pt-4 flex flex-wrap items-center gap-3">
            @csrf
            @method('PATCH')
            <label class="text-xs font-semibold text-slate-600">Ubah Status:</label>
            <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none">
                <option value="success" @selected($transaction->status === 'success')>Success</option>
                <option value="pending" @selected($transaction->status === 'pending')>Pending</option>
                <option value="failed" @selected($transaction->status === 'failed')>Failed</option>
            </select>
            <button type="submit" class="px-5 py-2 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-xs font-semibold">
                Simpan Status
            </button>
            <a href="{{ route('admin.transactions.index') }}" class="ml-auto text-xs font-semibold text-slate-500 hover:underline">
                &larr; Kembali
            </a>
        </form>
    </div>
</div>
@endsection
