<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use HasFactory;

    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id',
        'external_id',
        'title',
        'description',
        'category',
        'transaction_type',
        'amount',
        'recipient',
        'is_read',
        'sent_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function toFlutterArray(): array
    {
        return [
            'id' => $this->external_id ?: ('notif_' . $this->id),
            'dbId' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'transactionType' => $this->transaction_type,
            'amount' => $this->amount !== null ? (float) $this->amount : null,
            'recipient' => $this->recipient,
            'timestamp' => optional($this->sent_at ?? $this->created_at)->toIso8601String(),
            'isRead' => (bool) $this->is_read,
        ];
    }
}
