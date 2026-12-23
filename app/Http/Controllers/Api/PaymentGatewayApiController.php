<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FcmService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentGatewayApiController extends Controller
{
    public function __construct(
        protected MidtransService $midtrans,
        protected FcmService $fcm,
    ) {}

    /**
     * Buat transaksi Top Up otomatis melalui Midtrans Snap Payment Gateway.
     */
    public function createTopupGateway(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000', 'max:50000000'],
            'channel' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $amount = (float) $validated['amount'];
        $channel = trim((string) ($validated['channel'] ?? 'midtrans_snap'));
        $orderId = 'LP-TOPUP-' . $user->id . '-' . time() . '-' . random_int(100, 999);

        if (!$this->midtrans->isConfigured()) {
            return response()->json([
                'success' => false,
                'gatewayConfigured' => false,
                'message' => 'Payment Gateway Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY di .env server Laravel.',
            ], 503);
        }

        $snapPayload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round($amount),
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
            'item_details' => [
                [
                    'id' => 'TOPUP-LETSPAY',
                    'price' => (int) round($amount),
                    'quantity' => 1,
                    'name' => "Top Up Saldo LET'S PAY",
                ],
            ],
        ];

        $snapRes = $this->midtrans->createSnapTransaction($snapPayload);

        if (!$snapRes['success']) {
            return response()->json([
                'success' => false,
                'gatewayConfigured' => true,
                'message' => $snapRes['message'] ?? 'Gagal membuat tagihan pembayaran Midtrans.',
            ], 502);
        }

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'transaction_type' => 'Top Up Otomatis',
            'category' => 'ewallet',
            'provider' => 'Midtrans (' . strtoupper($channel) . ')',
            'recipient_name' => $user->name,
            'account_number' => $user->account_number,
            'source_account_name' => 'Midtrans Payment Gateway',
            'source_bank' => 'MIDTRANS',
            'source_account_number' => $orderId,
            'amount' => $amount,
            'admin_fee' => 0,
            'total_amount' => $amount,
            'receipt_number' => Transaction::generateReceiptNumber(),
            'transaction_number' => $orderId,
            'terminal_id' => 'MIDTRANS-SNAP',
            'status' => 'pending',
            'direction' => Transaction::DIRECTION_CREDIT,
            'payment_gateway' => 'midtrans',
            'gateway_order_id' => $orderId,
            'gateway_payment_url' => $snapRes['redirect_url'] ?? '',
            'gateway_status' => 'pending',
            'details' => [
                'channel' => $channel,
                'snapToken' => $snapRes['token'],
            ],
            'transacted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'gatewayConfigured' => true,
            'message' => 'Tagihan pembayaran otomatis berhasil dibuat.',
            'orderId' => $orderId,
            'snapToken' => $snapRes['token'],
            'redirectUrl' => $snapRes['redirect_url'] ?? '',
            'transaction' => $transaction->toFlutterArray(),
        ], 201);
    }

    /**
     * Cek status pembayaran gateway (sinkronkan dari Midtrans API jika masih pending).
     */
    public function checkStatus(Request $request, string $orderId)
    {
        $transaction = Transaction::where('gateway_order_id', $orderId)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ], 404);
        }

        if ($transaction->status === 'pending' && $this->midtrans->isConfigured()) {
            $statusRes = $this->midtrans->getTransactionStatus($orderId);
            if ($statusRes['success'] && !empty($statusRes['transaction_status'])) {
                $this->applyGatewayStatus(
                    $transaction,
                    (string) $statusRes['transaction_status'],
                    $statusRes['fraud_status'] ?? null
                );
                $transaction->refresh();
            }
        }

        $user = $request->user()->fresh();

        return response()->json([
            'success' => true,
            'status' => $transaction->status,
            'gatewayStatus' => $transaction->gateway_status,
            'balance' => (float) $user->balance,
            'transaction' => $transaction->toFlutterArray(),
        ]);
    }

    /**
     * Webhook / Callback resmi dari server Midtrans.
     */
    public function midtransWebhook(Request $request)
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = $request->input('fraud_status');

        if ($orderId === '' || $signatureKey === '') {
            return response()->json(['success' => false, 'message' => 'Invalid payload'], 400);
        }

        if (!$this->midtrans->verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::where('gateway_order_id', $orderId)->first();
        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $this->applyGatewayStatus($transaction, $transactionStatus, $fraudStatus);

        return response()->json(['success' => true]);
    }

    protected function applyGatewayStatus(Transaction $transaction, string $gatewayStatus, ?string $fraudStatus): void
    {
        $normalized = strtolower($gatewayStatus);
        $isPaid = $normalized === 'settlement'
            || ($normalized === 'capture' && ($fraudStatus === null || strtolower($fraudStatus) === 'accept'));
        $isFailed = in_array($normalized, ['deny', 'cancel', 'expire', 'failure'], true);

        DB::transaction(function () use ($transaction, $normalized, $isPaid, $isFailed) {
            /** @var Transaction|null $lockedTrx */
            $lockedTrx = Transaction::where('id', $transaction->id)->lockForUpdate()->first();
            if (!$lockedTrx) {
                return;
            }

            $wasPending = $lockedTrx->status === 'pending';

            if ($isPaid && $wasPending) {
                $lockedTrx->update([
                    'status' => 'success',
                    'gateway_status' => $normalized,
                ]);

                /** @var User|null $user */
                $user = User::where('id', $lockedTrx->user_id)->lockForUpdate()->first();
                if ($user) {
                    $user->increment('balance', (float) $lockedTrx->amount);

                    $formattedAmount = 'Rp ' . number_format((float) $lockedTrx->amount, 0, ',', '.');
                    AppNotification::create([
                        'user_id' => $user->id,
                        'title' => 'Top Up Otomatis Berhasil!',
                        'description' => "Saldo sebesar {$formattedAmount} via Midtrans telah ditambahkan ke akun Anda.",
                        'category' => 'transaksi',
                        'transaction_type' => 'ewallet',
                        'amount' => (float) $lockedTrx->amount,
                        'recipient' => $user->name,
                        'is_read' => false,
                        'sent_at' => now(),
                    ]);

                    $this->fcm->sendToUser(
                        $user,
                        'Top Up Otomatis Berhasil!',
                        "Saldo {$formattedAmount} telah masuk ke akun LET'S PAY Anda.",
                        ['category' => 'transaksi', 'orderId' => $lockedTrx->gateway_order_id]
                    );
                }
            } elseif ($isFailed && $wasPending) {
                $lockedTrx->update([
                    'status' => 'failed',
                    'gateway_status' => $normalized,
                ]);
            } else {
                $lockedTrx->update([
                    'gateway_status' => $normalized,
                ]);
            }
        });
    }
}
