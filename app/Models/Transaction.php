<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'transaction_type',
        'category',
        'provider',
        'recipient_name',
        'account_number',
        'source_account_name',
        'source_bank',
        'source_account_number',
        'amount',
        'admin_fee',
        'total_amount',
        'receipt_number',
        'transaction_number',
        'terminal_id',
        'status',
        'notes',
        'direction',
        'details',
        'transacted_at',
        'payment_gateway',
        'gateway_order_id',
        'gateway_payment_url',
        'gateway_status',
    ];

    protected $casts = [
        'amount' => 'float',
        'admin_fee' => 'float',
        'total_amount' => 'float',
        'details' => 'array',
        'transacted_at' => 'datetime',
    ];

    public const DIRECTION_DEBIT = 'debit';
    public const DIRECTION_CREDIT = 'credit';

    /** Kategori untuk catatan saldo masuk (penerima transfer sesama LET'S PAY). */
    public const CATEGORY_TRANSFER_IN = 'transferMasuk';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function resolveCategory(string $transactionType, string $provider = ''): string
    {
        $combined = strtolower($transactionType . ' ' . $provider);

        if (str_contains($combined, 'pln') || str_contains($combined, 'listrik')) {
            return 'pln';
        }
        if (str_contains($combined, 'qris')) {
            return 'qris';
        }
        if (str_contains($combined, 'paket') || str_contains($combined, 'data')) {
            return 'paketData';
        }
        if (str_contains($combined, 'pulsa')) {
            return 'pulsa';
        }
        if (str_contains($combined, 'bpjs')) {
            return 'bpjs';
        }
        if (str_contains($combined, 'virtual') || str_contains($combined, 'va')) {
            return 'virtualAccount';
        }
        if (
            str_contains($combined, 'e-wallet') ||
            str_contains($combined, 'ewallet') ||
            str_contains($combined, 'gopay') ||
            str_contains($combined, 'dana') ||
            str_contains($combined, 'ovo') ||
            str_contains($combined, 'shopeepay') ||
            str_contains($combined, 'top up')
        ) {
            return 'ewallet';
        }
        if (str_contains($combined, 'bca')) {
            return 'transferBca';
        }
        if (str_contains($combined, 'transfer') || str_contains($combined, 'bank')) {
            return 'transferBank';
        }

        return 'lainnya';
    }

    public static function generateReceiptNumber(): string
    {
        return '033' . random_int(10000000, 99999999) . now()->year;
    }

    public static function generateTransactionNumber(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return 'FT262' . $code;
    }

    public function toFlutterArray(): array
    {
        return [
            'id' => $this->id,
            'transactionType' => $this->transaction_type,
            'category' => $this->category,
            'provider' => $this->provider,
            'recipientName' => $this->recipient_name,
            'accountNumber' => $this->account_number,
            'sourceAccountName' => $this->source_account_name,
            'sourceBank' => $this->source_bank,
            'sourceAccountNumber' => $this->source_account_number,
            'amount' => (float) $this->amount,
            'adminFee' => (float) $this->admin_fee,
            'totalAmount' => (float) $this->total_amount,
            'receiptNumber' => $this->receipt_number,
            'transactionNumber' => $this->transaction_number,
            'terminalId' => $this->terminal_id,
            'status' => $this->status,
            'paymentGateway' => $this->payment_gateway,
            'gatewayOrderId' => $this->gateway_order_id,
            'gatewayPaymentUrl' => $this->gateway_payment_url,
            'gatewayStatus' => $this->gateway_status,
            'direction' => $this->direction ?? self::DIRECTION_DEBIT,
            'notes' => $this->notes,
            'details' => $this->details ?? (object) [],
            'dateTime' => optional($this->transacted_at)->toIso8601String(),
        ];
    }
}
