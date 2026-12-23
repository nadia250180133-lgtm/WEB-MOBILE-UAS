<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Shipment;
use App\Services\FcmService;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::with('user')->orderByDesc('created_at');

        if ($request->filled('search')) {
            $q = trim($request->string('search'));
            $query->where(function ($sub) use ($q) {
                $sub->where('tracking_number', 'like', "%{$q}%")
                    ->orWhere('recipient_name', 'like', "%{$q}%")
                    ->orWhere('destination_city', 'like', "%{$q}%")
                    ->orWhere('courier', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $shipments = $query->paginate(15)->withQueryString();

        return view('admin.shipments.index', compact('shipments'));
    }

    public function show(Shipment $shipment)
    {
        $shipment->load(['user', 'transaction']);
        return view('admin.shipments.show', compact('shipment'));
    }

    public function updateStatus(Request $request, Shipment $shipment, FcmService $fcm)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diproses,dikirim,dalam_pengantaran,selesai,dibatalkan'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $history = $shipment->tracking_history ?? [];
        $history[] = [
            'status' => $validated['status'],
            'location' => $validated['location'] ?: $shipment->destination_city,
            'description' => $validated['description'] ?: ('Status pengiriman diperbarui menjadi ' . strtoupper(str_replace('_', ' ', $validated['status']))),
            'timestamp' => now()->toIso8601String(),
        ];

        $shipment->update([
            'status' => $validated['status'],
            'tracking_history' => $history,
        ]);

        if ($shipment->user) {
            AppNotification::create([
                'user_id' => $shipment->user->id,
                'title' => 'Update Pengiriman ' . $shipment->tracking_number,
                'description' => end($history)['description'],
                'category' => 'transaksi',
                'transaction_type' => 'lainnya',
                'is_read' => false,
                'sent_at' => now(),
            ]);

            $fcm->sendToUser(
                $shipment->user,
                'Update Resi ' . $shipment->tracking_number,
                end($history)['description'],
                ['category' => 'transaksi', 'trackingNumber' => $shipment->tracking_number]
            );
        }

        return back()->with('success', 'Status pengiriman & riwayat lacak berhasil diperbarui.');
    }
}
