<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FcmService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShippingService $shipping,
        protected FcmService $fcm,
    ) {}

    public function cities()
    {
        $result = $this->shipping->getCities();

        return response()->json([
            'success' => true,
            'source' => $result['source'],
            'data' => $result['cities'],
        ]);
    }

    public function calculateCost(Request $request)
    {
        $validated = $request->validate([
            'originCityId' => ['required', 'string', 'max:20'],
            'destinationCityId' => ['required', 'string', 'max:20'],
            'weightGrams' => ['required', 'integer', 'min:100', 'max:30000'],
            'courier' => ['required', 'string', 'max:30'],
        ]);

        $result = $this->shipping->calculateCost(
            $validated['originCityId'],
            $validated['destinationCityId'],
            (int) $validated['weightGrams'],
            $validated['courier']
        );

        return response()->json([
            'success' => true,
            'source' => $result['source'],
            'data' => $result['services'],
        ]);
    }

    public function index(Request $request)
    {
        $shipments = $request->user()->shipments()->limit(50)->get();

        return response()->json([
            'success' => true,
            'data' => $shipments->map(fn (Shipment $s) => $s->toFlutterArray())->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'courier' => ['required', 'string', 'max:40'],
            'service' => ['required', 'string', 'max:80'],
            'originCity' => ['required', 'string', 'max:120'],
            'destinationCity' => ['required', 'string', 'max:120'],
            'destinationAddress' => ['required', 'string', 'max:500'],
            'destinationLat' => ['nullable', 'numeric', 'between:-90,90'],
            'destinationLng' => ['nullable', 'numeric', 'between:-180,180'],
            'recipientName' => ['required', 'string', 'max:150'],
            'recipientPhone' => ['required', 'string', 'max:30'],
            'itemDescription' => ['required', 'string', 'max:255'],
            'weightGrams' => ['required', 'integer', 'min:100', 'max:30000'],
            'shippingCost' => ['required', 'numeric', 'min:1000'],
            'estimatedDays' => ['nullable', 'string', 'max:30'],
            'pin' => ['required', 'string', 'min:5', 'max:10'],
        ]);

        $user = $request->user();
        if (!$user->checkPin($validated['pin'])) {
            return response()->json([
                'success' => false,
                'message' => 'PIN transaksi salah.',
            ], 422);
        }

        $cost = (float) $validated['shippingCost'];

        $result = DB::transaction(function () use ($user, $validated, $cost) {
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedUser->balance < $cost) {
                return ['error' => 'Saldo tidak mencukupi untuk membayar ongkos kirim.'];
            }

            $lockedUser->decrement('balance', $cost);

            $trackingNumber = Shipment::generateTrackingNumber($validated['courier']);
            $trxNumber = Transaction::generateTransactionNumber();

            $transaction = Transaction::create([
                'user_id' => $lockedUser->id,
                'transaction_type' => 'Ekspedisi ' . strtoupper($validated['courier']),
                'category' => 'lainnya',
                'provider' => strtoupper($validated['courier']) . ' - ' . $validated['service'],
                'recipient_name' => $validated['recipientName'],
                'account_number' => $trackingNumber,
                'source_account_name' => $lockedUser->name,
                'source_bank' => "LET'S PAY",
                'source_account_number' => $lockedUser->account_number,
                'amount' => $cost,
                'admin_fee' => 0,
                'total_amount' => $cost,
                'receipt_number' => Transaction::generateReceiptNumber(),
                'transaction_number' => $trxNumber,
                'terminal_id' => 'LP-SHIP-01',
                'status' => 'success',
                'direction' => Transaction::DIRECTION_DEBIT,
                'notes' => 'Pengiriman: ' . $validated['itemDescription'],
                'details' => [
                    'courier' => strtoupper($validated['courier']),
                    'service' => $validated['service'],
                    'trackingNumber' => $trackingNumber,
                    'originCity' => $validated['originCity'],
                    'destinationCity' => $validated['destinationCity'],
                ],
                'transacted_at' => now(),
            ]);

            $shipment = Shipment::create([
                'user_id' => $lockedUser->id,
                'transaction_id' => $transaction->id,
                'courier' => strtoupper($validated['courier']),
                'service' => $validated['service'],
                'origin_city' => $validated['originCity'],
                'destination_city' => $validated['destinationCity'],
                'destination_address' => $validated['destinationAddress'],
                'destination_lat' => $validated['destinationLat'] ?? null,
                'destination_lng' => $validated['destinationLng'] ?? null,
                'recipient_name' => $validated['recipientName'],
                'recipient_phone' => $validated['recipientPhone'],
                'item_description' => $validated['itemDescription'],
                'weight_grams' => (int) $validated['weightGrams'],
                'shipping_cost' => $cost,
                'tracking_number' => $trackingNumber,
                'status' => 'diproses',
                'estimated_days' => $validated['estimatedDays'] ?? '2-3 Hari',
                'tracking_history' => [
                    [
                        'status' => 'diproses',
                        'description' => 'Pesanan pengiriman dibuat & menunggu penjemputan kurir ' . strtoupper($validated['courier']),
                        'location' => $validated['originCity'],
                        'timestamp' => now()->toIso8601String(),
                    ],
                ],
            ]);

            AppNotification::create([
                'user_id' => $lockedUser->id,
                'title' => 'Pengiriman Berhasil Dibuat!',
                'description' => "No. Resi {$trackingNumber} ({$shipment->courier} {$shipment->service}) menuju {$shipment->destination_city}.",
                'category' => 'transaksi',
                'transaction_type' => 'lainnya',
                'amount' => $cost,
                'recipient' => $shipment->recipient_name,
                'is_read' => false,
                'sent_at' => now(),
            ]);

            return [
                'shipment' => $shipment,
                'transaction' => $transaction,
                'balance' => (float) $lockedUser->fresh()->balance,
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], 422);
        }

        $this->fcm->sendToUser(
            $user->fresh(),
            'Pengiriman Berhasil Dibuat!',
            'Resi: ' . $result['shipment']->tracking_number,
            ['category' => 'transaksi', 'trackingNumber' => $result['shipment']->tracking_number]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengiriman berhasil dibuat & nomor resi diterbitkan.',
            'balance' => $result['balance'],
            'shipment' => $result['shipment']->toFlutterArray(),
            'transaction' => $result['transaction']->toFlutterArray(),
        ], 201);
    }

    public function track(Request $request, string $trackingNumber)
    {
        $shipment = Shipment::where('tracking_number', $trackingNumber)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor resi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'shipment' => $shipment->toFlutterArray(),
        ]);
    }
}
