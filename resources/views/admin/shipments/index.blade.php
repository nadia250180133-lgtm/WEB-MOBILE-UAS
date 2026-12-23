@extends('layouts.admin')

@section('title', 'Pengiriman & Resi')
@section('page_title', 'Manajemen Pengiriman & Ekspedisi')
@section('page_subtitle', 'Pantau resi pengiriman, ongkos kirim, dan perbarui status pelacakan kurir')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari resi, penerima, kota, kurir..."
                   class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-navy-700">
            <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-navy-700">
                <option value="">Semua Status</option>
                @foreach(['diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'dalam_pengantaran' => 'Dalam Pengantaran', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $label)
                    <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-navy-700 text-white text-sm font-semibold hover:bg-navy-800 transition">
                Filter
            </button>
        </form>
        <div class="text-xs text-slate-500 font-medium">
            Total: {{ $shipments->total() }} pengiriman
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">No. Resi</th>
                    <th class="px-5 py-3.5">Pengirim / User</th>
                    <th class="px-5 py-3.5">Kurir & Layanan</th>
                    <th class="px-5 py-3.5">Rute</th>
                    <th class="px-5 py-3.5">Ongkir</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-4 font-mono font-semibold text-navy-900">{{ $shipment->tracking_number }}</td>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-800">{{ $shipment->user->name ?? '-' }}</div>
                            <div class="text-xs text-slate-500">Penerima: {{ $shipment->recipient_name }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-semibold text-slate-800">{{ $shipment->courier }}</span>
                            <span class="text-xs text-slate-500">({{ $shipment->service }})</span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-600">
                            {{ $shipment->origin_city }} &rarr; <strong>{{ $shipment->destination_city }}</strong>
                        </td>
                        <td class="px-5 py-4 font-semibold text-slate-800">
                            Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-4">
                            @php
                                $badge = match($shipment->status) {
                                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                    'dikirim', 'dalam_pengantaran' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                };
                            @endphp
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge }}">
                                {{ strtoupper(str_replace('_', ' ', $shipment->status)) }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.shipments.show', $shipment) }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-navy-700 hover:text-white text-xs font-semibold transition">
                                Detail & Lacak
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data pengiriman ekspedisi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
