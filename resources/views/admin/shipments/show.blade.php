@extends('layouts.admin')

@section('title', 'Detail Pengiriman ' . $shipment->tracking_number)
@section('page_title', 'Detail Resi: ' . $shipment->tracking_number)
@section('page_subtitle', 'Kelola status pelacakan dan informasi alamat tujuan pengiriman')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <h2 class="text-base font-bold text-navy-900 mb-4">Informasi Pengiriman</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-xs text-slate-400">No. Resi</div>
                    <div class="font-mono font-bold text-navy-900">{{ $shipment->tracking_number }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-400">Kurir / Layanan</div>
                    <div class="font-semibold">{{ $shipment->courier }} - {{ $shipment->service }} ({{ $shipment->estimated_days ?? '-' }})</div>
                </div>
                <div>
                    <div class="text-xs text-slate-400">Kota Asal</div>
                    <div class="font-medium">{{ $shipment->origin_city }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-400">Kota Tujuan</div>
                    <div class="font-medium">{{ $shipment->destination_city }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-400">Penerima</div>
                    <div class="font-medium">{{ $shipment->recipient_name }} ({{ $shipment->recipient_phone }})</div>
                </div>
                <div>
                    <div class="text-xs text-slate-400">Barang & Berat</div>
                    <div class="font-medium">{{ $shipment->item_description }} ({{ $shipment->weight_grams }} gr)</div>
                </div>
                <div class="sm:col-span-2">
                    <div class="text-xs text-slate-400">Alamat Lengkap</div>
                    <div class="font-medium">{{ $shipment->destination_address }}</div>
                    @if($shipment->destination_lat && $shipment->destination_lng)
                        <div class="text-xs text-blue-600 mt-1">
                            Koordinat Maps: {{ $shipment->destination_lat }}, {{ $shipment->destination_lng }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <h2 class="text-base font-bold text-navy-900 mb-4">Riwayat Pelacakan</h2>
            <div class="space-y-4">
                @forelse(array_reverse($shipment->tracking_history ?? []) as $item)
                    <div class="flex gap-3 items-start border-l-2 border-navy-700 pl-4 py-1">
                        <div>
                            <div class="text-xs font-bold text-navy-900 uppercase">{{ str_replace('_', ' ', $item['status'] ?? '') }} — {{ $item['location'] ?? '-' }}</div>
                            <div class="text-sm text-slate-700">{{ $item['description'] ?? '-' }}</div>
                            <div class="text-xs text-slate-400 mt-0.5">{{ $item['timestamp'] ?? '' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-slate-400">Belum ada riwayat pelacakan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm h-fit">
        <h2 class="text-base font-bold text-navy-900 mb-4">Perbarui Status Pengiriman</h2>
        <form action="{{ route('admin.shipments.status', $shipment) }}" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach(['diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'dalam_pengantaran' => 'Dalam Pengantaran', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $label)
                        <option value="{{ $k }}" {{ $shipment->status === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Saat Ini</label>
                <input type="text" name="location" placeholder="Contoh: Hub Jakarta Selatan"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan Tracking</label>
                <textarea name="description" rows="3" placeholder="Contoh: Paket sedang dibawa kurir menuju alamat tujuan"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold transition">
                Simpan & Kirim Notifikasi
            </button>
        </form>
    </div>
</div>
@endsection
