<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $notifications = AppNotification::where(function ($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        })
            ->orderByDesc('sent_at')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $notifications->map(fn (AppNotification $n) => $n->toFlutterArray())->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:transaksi,promo,sholat'],
            'transactionType' => ['nullable', 'string', 'max:40'],
            'amount' => ['nullable', 'numeric'],
            'recipient' => ['nullable', 'string', 'max:150'],
        ]);

        $notification = AppNotification::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'external_id' => $validated['id'],
            ],
            [
                'title' => $validated['title'],
                'description' => $validated['description'],
                'category' => $validated['category'],
                'transaction_type' => $validated['transactionType'] ?? null,
                'amount' => $validated['amount'] ?? null,
                'recipient' => $validated['recipient'] ?? null,
                'is_read' => false,
                'sent_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $notification->toFlutterArray(),
        ], 201);
    }

    public function markAsRead(Request $request, string $id)
    {
        $userId = $request->user()->id;

        $notification = AppNotification::where(function ($q) use ($id) {
            $q->where('external_id', $id);
            if (is_numeric($id)) {
                $q->orWhere('id', (int) $id);
            }
        })
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            })
            ->first();

        if ($notification) {
            $notification->update(['is_read' => true]);
        }

        return response()->json(['success' => true]);
    }
}
