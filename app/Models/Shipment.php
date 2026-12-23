<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'transaction_id',
        'courier',
        'service',
        'origin_city',
        'destination_city',
        'destination_address',
        'destination_lat',
        'destination_lng',
        'recipient_name',
        'recipient_phone',
        'item_description',
        'weight_grams',
        'shipping_cost',
        'tracking_number',
        'status',
        'estimated_days',
        'tracking_history',
    ];

    protected $casts = [
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'weight_grams' => 'integer',
        'shipping_cost' => 'float',
        'tracking_history' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public static function generateTrackingNumber(string $courier): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $courier), 0, 3));
        if ($prefix === '') {
            $prefix = 'LPX';
        }
        return $prefix . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
    }

    public function toFlutterArray(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'transactionId' => $this->transaction_id,
            'courier' => $this->courier,
            'service' => $this->service,
            'originCity' => $this->origin_city,
            'destinationCity' => $this->destination_city,
            'destinationAddress' => $this->destination_address,
            'destinationLat' => $this->destination_lat,
            'destinationLng' => $this->destination_lng,
            'recipientName' => $this->recipient_name,
            'recipientPhone' => $this->recipient_phone,
            'itemDescription' => $this->item_description,
            'weightGrams' => (int) $this->weight_grams,
            'shippingCost' => (float) $this->shipping_cost,
            'trackingNumber' => $this->tracking_number,
            'status' => $this->status,
            'estimatedDays' => $this->estimated_days,
            'trackingHistory' => $this->tracking_history ?? [],
            'createdAt' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
