<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionApiController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->transactions();

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('direction')) {
            $query->where('direction', $request->string('direction'));
        }

        $limit = min(max((int) $request->input('limit', 50), 1), 200);
        $transactions = $query->limit($limit)->get();

        return response()->json([
            'success' => true,
            'data' => $transactions->map(fn (Transaction $t) => $t->toFlutterArray())->values(),
        ]);
    }

    /**
     * Endpoint generik transaksi (tetap dipertahankan untuk kompatibilitas backward & QRIS).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'transactionType' => ['required', 'string', 'max:120'],
            'provider' => ['required', 'string', 'max:120'],
            'recipientName' => ['required', 'string', 'max:150'],
            'accountNumber' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'sourceBank' => ['nullable', 'string', 'max:50'],
            'direction' => ['nullable', 'in:debit,credit'],
            'notes' => ['nullable', 'string', 'max:500'],
            'details' => ['nullable', 'array'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        return $this->executeTransaction($request, [
            'transactionType' => $validated['transactionType'],
            'provider' => $validated['provider'],
            'recipientName' => $validated['recipientName'],
            'accountNumber' => $validated['accountNumber'],
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 0),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => $validated['sourceBank'] ?? "LET'S PAY",
            'direction' => $validated['direction'] ?? Transaction::DIRECTION_DEBIT,
            'notes' => $validated['notes'] ?? null,
            'details' => $validated['details'] ?? [],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * B. Transfer (Transfer Sesama LET'S PAY atau Transfer Bank)
     */
    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'transferMode' => ['nullable', 'in:sesama,bank'],
            'bankName' => ['nullable', 'string', 'max:120'],
            'provider' => ['nullable', 'string', 'max:120'],
            'recipientName' => ['required', 'string', 'max:150'],
            'accountNumber' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $provider = $validated['provider'] ?? $validated['bankName'] ?? "LET'S PAY";
        $isBank = ($validated['transferMode'] ?? null) === 'bank'
            || (strtolower($provider) !== "let's pay" && strtolower($provider) !== 'lets pay');
        $transactionType = $isBank ? 'Transfer Bank' : 'Transfer Sesama';

        return $this->executeTransaction($request, [
            'transactionType' => $transactionType,
            'provider' => $provider,
            'recipientName' => $validated['recipientName'],
            'accountNumber' => $validated['accountNumber'],
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? ($isBank ? 2500 : 0)),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => "LET'S PAY",
            'direction' => Transaction::DIRECTION_DEBIT,
            'notes' => $validated['notes'] ?? null,
            'details' => [
                'transferMode' => $isBank ? 'bank' : 'sesama',
                'targetBank' => $provider,
                'targetAccountNumber' => $validated['accountNumber'],
                'recipientName' => $validated['recipientName'],
            ],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * C. Top Up (Top Up E-Wallet dari saldo LET'S PAY atau Top Up Saldo LET'S PAY bila direction='credit')
     */
    public function topup(Request $request)
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:120'],
            'accountNumber' => ['nullable', 'string', 'max:50'],
            'phoneNumber' => ['nullable', 'string', 'max:50'],
            'recipientName' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'direction' => ['nullable', 'in:debit,credit'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $user = $request->user();
        $provider = trim($validated['provider']);
        $direction = $validated['direction'] ?? Transaction::DIRECTION_DEBIT;
        $targetAccount = $validated['accountNumber'] ?? $validated['phoneNumber'] ?? $user->account_number;
        $recipientName = $validated['recipientName'] ?? ($direction === Transaction::DIRECTION_CREDIT
            ? $user->name
            : "Top Up {$provider}");

        return $this->executeTransaction($request, [
            'transactionType' => $direction === Transaction::DIRECTION_CREDIT
                ? 'Top Up Saldo'
                : "Top Up {$provider}",
            'provider' => $provider,
            'recipientName' => $recipientName,
            'accountNumber' => $targetAccount,
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 0),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => $direction === Transaction::DIRECTION_CREDIT ? $provider : "LET'S PAY",
            'direction' => $direction,
            'notes' => $validated['notes'] ?? null,
            'details' => [
                'walletProvider' => $provider,
                'targetNumber' => $targetAccount,
                'topupMode' => $direction === Transaction::DIRECTION_CREDIT ? 'wallet_credit' : 'ewallet_topup',
            ],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * D. Virtual Account
     */
    public function virtualAccount(Request $request)
    {
        $validated = $request->validate([
            'vaNumber' => ['nullable', 'string', 'max:50'],
            'accountNumber' => ['nullable', 'string', 'max:50'],
            'provider' => ['nullable', 'string', 'max:120'],
            'institutionName' => ['nullable', 'string', 'max:150'],
            'recipientName' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $vaNumber = trim((string) ($validated['vaNumber'] ?? $validated['accountNumber'] ?? ''));
        if ($vaNumber === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor Virtual Account wajib diisi.',
            ], 422);
        }

        $provider = $validated['provider'] ?? 'Virtual Account';
        $recipientName = $validated['recipientName'] ?? $validated['institutionName'] ?? $provider;

        return $this->executeTransaction($request, [
            'transactionType' => 'Virtual Account',
            'provider' => $provider,
            'recipientName' => $recipientName,
            'accountNumber' => $vaNumber,
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 0),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => "LET'S PAY",
            'direction' => Transaction::DIRECTION_DEBIT,
            'notes' => $validated['notes'] ?? null,
            'details' => [
                'vaNumber' => $vaNumber,
                'provider' => $provider,
                'institutionName' => $recipientName,
            ],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * E. Pulsa dan Paket Data
     */
    public function pulsaData(Request $request)
    {
        $validated = $request->validate([
            'serviceType' => ['nullable', 'string', 'max:60'],
            'transactionType' => ['nullable', 'string', 'max:120'],
            'provider' => ['required', 'string', 'max:120'],
            'phoneNumber' => ['nullable', 'string', 'max:50'],
            'accountNumber' => ['nullable', 'string', 'max:50'],
            'recipientName' => ['nullable', 'string', 'max:150'],
            'packageName' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $phoneNumber = trim((string) ($validated['phoneNumber'] ?? $validated['accountNumber'] ?? ''));
        if ($phoneNumber === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor HP tujuan wajib diisi.',
            ], 422);
        }

        $serviceLower = strtolower((string) ($validated['serviceType'] ?? $validated['transactionType'] ?? 'pulsa'));
        $isPaketData = str_contains($serviceLower, 'paket') || str_contains($serviceLower, 'data');
        $transactionType = $validated['transactionType'] ?? ($isPaketData ? 'Paket Data' : 'Pulsa Reguler');
        $recipientName = $validated['recipientName']
            ?? $validated['packageName']
            ?? ($isPaketData ? "Paket Data {$validated['provider']}" : "Pulsa {$validated['provider']}");

        return $this->executeTransaction($request, [
            'transactionType' => $transactionType,
            'provider' => $validated['provider'],
            'recipientName' => $recipientName,
            'accountNumber' => $phoneNumber,
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 0),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => "LET'S PAY",
            'direction' => Transaction::DIRECTION_DEBIT,
            'notes' => $validated['notes'] ?? null,
            'details' => [
                'phoneNumber' => $phoneNumber,
                'provider' => $validated['provider'],
                'serviceType' => $isPaketData ? 'paket_data' : 'pulsa',
                'packageName' => $validated['packageName'] ?? $recipientName,
            ],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * F. PLN (Token Listrik Prabayar / Tagihan Listrik Pascabayar)
     */
    public function pln(Request $request)
    {
        $validated = $request->validate([
            'serviceType' => ['nullable', 'string', 'max:60'],
            'transactionType' => ['nullable', 'string', 'max:120'],
            'meterNumber' => ['nullable', 'string', 'max:50'],
            'accountNumber' => ['nullable', 'string', 'max:50'],
            'recipientName' => ['nullable', 'string', 'max:150'],
            'provider' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $meterNumber = trim((string) ($validated['meterNumber'] ?? $validated['accountNumber'] ?? ''));
        if ($meterNumber === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor meter atau ID pelanggan PLN wajib diisi.',
            ], 422);
        }

        $serviceLower = strtolower((string) ($validated['serviceType'] ?? $validated['transactionType'] ?? 'token'));
        $isTagihan = str_contains($serviceLower, 'tagihan') || str_contains($serviceLower, 'pasca');
        $transactionType = $validated['transactionType'] ?? ($isTagihan ? 'Tagihan Listrik' : 'Token Listrik');
        $recipientName = $validated['recipientName'] ?? ($isTagihan ? 'PLN Pascabayar' : 'PLN Prabayar');
        $provider = $validated['provider'] ?? 'PT PLN (Persero)';

        $details = [
            'meterNumber' => $meterNumber,
            'serviceType' => $isTagihan ? 'tagihan' : 'token',
        ];
        $notes = $validated['notes'] ?? null;

        if ($isTagihan) {
            $details['billingPeriod'] = now()->format('Y-m');
            $notes = $notes ?: "Pembayaran Tagihan PLN Pascabayar periode {$details['billingPeriod']} (ID Pel: {$meterNumber})";
        } else {
            $tokenCode = $this->generatePlnToken();
            $details['tokenNumber'] = $tokenCode;
            $notes = $notes ?: "Token PLN: {$tokenCode}";
        }

        return $this->executeTransaction($request, [
            'transactionType' => $transactionType,
            'provider' => $provider,
            'recipientName' => $recipientName,
            'accountNumber' => $meterNumber,
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 0),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => "LET'S PAY",
            'direction' => Transaction::DIRECTION_DEBIT,
            'notes' => $notes,
            'details' => $details,
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    /**
     * G. BPJS Kesehatan
     */
    public function bpjs(Request $request)
    {
        $validated = $request->validate([
            'participantNumber' => ['nullable', 'string', 'max:50'],
            'accountNumber' => ['nullable', 'string', 'max:50'],
            'programName' => ['nullable', 'string', 'max:150'],
            'recipientName' => ['nullable', 'string', 'max:150'],
            'provider' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:1'],
            'adminFee' => ['nullable', 'numeric', 'min:0'],
            'receiptNumber' => ['nullable', 'string', 'max:50'],
            'transactionNumber' => ['nullable', 'string', 'max:50'],
            'terminalId' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'min:5', 'max:10'],
        ]);

        $participantNumber = trim((string) ($validated['participantNumber'] ?? $validated['accountNumber'] ?? ''));
        if ($participantNumber === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor peserta BPJS wajib diisi.',
            ], 422);
        }

        $programName = $validated['programName'] ?? $validated['recipientName'] ?? 'BPJS Kesehatan';
        $provider = $validated['provider'] ?? 'BPJS Kesehatan';

        return $this->executeTransaction($request, [
            'transactionType' => 'BPJS',
            'provider' => $provider,
            'recipientName' => $programName,
            'accountNumber' => $participantNumber,
            'amount' => (float) $validated['amount'],
            'adminFee' => (float) ($validated['adminFee'] ?? 2500),
            'receiptNumber' => $validated['receiptNumber'] ?? null,
            'transactionNumber' => $validated['transactionNumber'] ?? $request->header('Idempotency-Key'),
            'terminalId' => $validated['terminalId'] ?? null,
            'sourceBank' => "LET'S PAY",
            'direction' => Transaction::DIRECTION_DEBIT,
            'notes' => $validated['notes'] ?? "Pembayaran {$programName} (No. Peserta: {$participantNumber})",
            'details' => [
                'participantNumber' => $participantNumber,
                'programName' => $programName,
                'provider' => $provider,
            ],
            'pin' => $validated['pin'] ?? null,
        ]);
    }

    public function show(Request $request, Transaction $transaction)
    {
        if ($transaction->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $transaction->toFlutterArray(),
        ]);
    }

    /**
     * Eksekusi transaksi atomik (DB::transaction + lockForUpdate + anti-duplikat).
     */
    private function executeTransaction(Request $request, array $payload)
    {
        $userId = $request->user()->id;
        $amount = (float) $payload['amount'];
        $adminFee = (float) ($payload['adminFee'] ?? 0);
        $direction = $payload['direction'] ?? Transaction::DIRECTION_DEBIT;
        $totalAmount = $direction === Transaction::DIRECTION_CREDIT
            ? $amount
            : ($amount + $adminFee);
        $incomingTrxNumber = !empty($payload['transactionNumber'])
            ? trim((string) $payload['transactionNumber'])
            : null;

        $result = DB::transaction(function () use (
            $userId,
            $payload,
            $amount,
            $adminFee,
            $totalAmount,
            $direction,
            $incomingTrxNumber
        ) {
            // 1. Cegah transaksi ganda (idempotency berdasarkan transaction_number)
            if ($incomingTrxNumber !== null) {
                $existing = Transaction::where('user_id', $userId)
                    ->where('transaction_number', $incomingTrxNumber)
                    ->first();

                if ($existing) {
                    $freshUser = User::findOrFail($userId);
                    return [
                        'idempotent' => true,
                        'user' => $freshUser,
                        'transaction' => $existing,
                        'notification' => AppNotification::where('user_id', $userId)
                            ->where('external_id', $existing->transaction_number)
                            ->first(),
                    ];
                }
            }

            // 2. Cek apakah ini Transfer Sesama ke akun LET'S PAY lain di database
            $typeLower = strtolower($payload['transactionType']);
            $providerLower = strtolower($payload['provider']);
            $isPeerTransfer = $direction === Transaction::DIRECTION_DEBIT
                && str_contains($typeLower, 'sesama')
                && (str_contains($providerLower, "let's pay") || str_contains($providerLower, 'lets pay'));

            $recipientUserId = null;
            if ($isPeerTransfer) {
                $targetAcc = trim((string) $payload['accountNumber']);
                $recipientLookup = User::where(function ($q) use ($targetAcc) {
                    $q->where('account_number', $targetAcc)->orWhere('phone', $targetAcc);
                })->first();

                if ($recipientLookup) {
                    if ($recipientLookup->id === $userId) {
                        return ['error' => 'Tidak dapat mentransfer ke rekening sendiri.', 'status' => 422];
                    }
                    $recipientUserId = $recipientLookup->id;
                }
            }

            // 3. Kunci baris user dalam urutan ID konsisten untuk mencegah deadlock
            $recipientUser = null;
            if ($recipientUserId !== null) {
                $ids = [$userId, $recipientUserId];
                sort($ids);
                $lockedUsers = User::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $user = $lockedUsers->get($userId);
                $recipientUser = $lockedUsers->get($recipientUserId);
            } else {
                $user = User::where('id', $userId)->lockForUpdate()->firstOrFail();
            }

            // 4. Validasi PIN bila disertakan oleh client
            if (!empty($payload['pin']) && !$user->checkPin($payload['pin'])) {
                return ['error' => 'PIN transaksi tidak valid.', 'status' => 422];
            }

            // 5. Validasi & perbarui saldo
            if ($direction === Transaction::DIRECTION_CREDIT) {
                $user->balance = (float) $user->balance + $amount;
                $user->save();
            } else {
                if ((float) $user->balance < $totalAmount) {
                    return ['error' => 'Saldo tidak mencukupi untuk transaksi ini.', 'status' => 422];
                }
                $user->balance = max(0, (float) $user->balance - $totalAmount);
                $user->save();
            }

            // 6. Generate nomor struk & nomor transaksi unik
            $receiptNumber = !empty($payload['receiptNumber'])
                ? trim((string) $payload['receiptNumber'])
                : Transaction::generateReceiptNumber();
            while (Transaction::where('receipt_number', $receiptNumber)->exists()) {
                $receiptNumber = Transaction::generateReceiptNumber();
            }

            $transactionNumber = $incomingTrxNumber ?: Transaction::generateTransactionNumber();
            while (Transaction::where('transaction_number', $transactionNumber)->exists()) {
                $transactionNumber = Transaction::generateTransactionNumber();
            }

            $category = Transaction::resolveCategory(
                $payload['transactionType'],
                $payload['provider']
            );

            $resolvedRecipientName = $recipientUser ? $recipientUser->name : $payload['recipientName'];

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'transaction_type' => $payload['transactionType'],
                'category' => $category,
                'direction' => $direction,
                'provider' => $payload['provider'],
                'recipient_name' => $resolvedRecipientName,
                'account_number' => $payload['accountNumber'],
                'source_account_name' => $direction === Transaction::DIRECTION_CREDIT ? $payload['provider'] : $user->name,
                'source_bank' => $payload['sourceBank'] ?? "LET'S PAY",
                'source_account_number' => $user->account_number,
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'total_amount' => $totalAmount,
                'receipt_number' => $receiptNumber,
                'transaction_number' => $transactionNumber,
                'terminal_id' => $payload['terminalId'] ?? '*********7890',
                'status' => 'success',
                'notes' => $payload['notes'] ?? null,
                'details' => !empty($payload['details']) ? $payload['details'] : null,
                'transacted_at' => now(),
            ]);

            $formattedTotal = 'Rp ' . number_format($totalAmount, 0, ',', '.');
            $notifDescription = $direction === Transaction::DIRECTION_CREDIT
                ? "Top Up saldo melalui {$transaction->provider} sebesar {$formattedTotal} berhasil diproses."
                : "Pembayaran {$transaction->provider} ke {$transaction->recipient_name} ({$transaction->account_number}) sebesar {$formattedTotal} berhasil diproses.";

            $notification = AppNotification::create([
                'user_id' => $user->id,
                'external_id' => $transaction->transaction_number,
                'title' => $transaction->transaction_type . ' Berhasil',
                'description' => $notifDescription,
                'category' => 'transaksi',
                'transaction_type' => $category === 'bpjs' ? 'lainnya' : $category,
                'amount' => $totalAmount,
                'recipient' => $transaction->recipient_name,
                'is_read' => false,
                'sent_at' => now(),
            ]);

            // 7. Jika Transfer Sesama ke akun LET'S PAY terdaftar, kredit saldo penerima + catat riwayat & notifikasi
            if ($recipientUser !== null) {
                $recipientUser->balance = (float) $recipientUser->balance + $amount;
                $recipientUser->save();

                $inReceipt = Transaction::generateReceiptNumber();
                while (Transaction::where('receipt_number', $inReceipt)->exists()) {
                    $inReceipt = Transaction::generateReceiptNumber();
                }

                $inTrxNumber = Transaction::generateTransactionNumber();
                while (Transaction::where('transaction_number', $inTrxNumber)->exists()) {
                    $inTrxNumber = Transaction::generateTransactionNumber();
                }

                Transaction::create([
                    'user_id' => $recipientUser->id,
                    'transaction_type' => 'Transfer Masuk',
                    'category' => Transaction::CATEGORY_TRANSFER_IN,
                    'direction' => Transaction::DIRECTION_CREDIT,
                    'provider' => "LET'S PAY",
                    'recipient_name' => $recipientUser->name,
                    'account_number' => $recipientUser->account_number,
                    'source_account_name' => $user->name,
                    'source_bank' => "LET'S PAY",
                    'source_account_number' => $user->account_number,
                    'amount' => $amount,
                    'admin_fee' => 0,
                    'total_amount' => $amount,
                    'receipt_number' => $inReceipt,
                    'transaction_number' => $inTrxNumber,
                    'terminal_id' => $payload['terminalId'] ?? '*********7890',
                    'status' => 'success',
                    'notes' => "Transfer masuk dari {$user->name} ({$user->account_number})",
                    'details' => [
                        'senderName' => $user->name,
                        'senderAccountNumber' => $user->account_number,
                        'referenceTransactionNumber' => $transactionNumber,
                    ],
                    'transacted_at' => now(),
                ]);

                $formattedAmount = 'Rp ' . number_format($amount, 0, ',', '.');
                AppNotification::create([
                    'user_id' => $recipientUser->id,
                    'external_id' => $inTrxNumber,
                    'title' => 'Transfer Masuk Berhasil',
                    'description' => "Kamu menerima transfer sebesar {$formattedAmount} dari {$user->name} ({$user->account_number}).",
                    'category' => 'transaksi',
                    'transaction_type' => 'transferBank',
                    'amount' => $amount,
                    'recipient' => $user->name,
                    'is_read' => false,
                    'sent_at' => now(),
                ]);
            }

            return [
                'idempotent' => false,
                'user' => $user->fresh(),
                'transaction' => $transaction,
                'notification' => $notification,
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], $result['status']);
        }

        $statusCode = !empty($result['idempotent']) ? 200 : 201;

        return response()->json([
            'success' => true,
            'message' => !empty($result['idempotent'])
                ? 'Transaksi sudah tercatat sebelumnya'
                : 'Transaksi berhasil dicatat',
            'balance' => (float) $result['user']->balance,
            'user' => $result['user']->toFlutterArray(),
            'transaction' => $result['transaction']->toFlutterArray(),
            'notification' => $result['notification'] ? $result['notification']->toFlutterArray() : null,
        ], $statusCode);
    }

    private function generatePlnToken(): string
    {
        $parts = [];
        for ($i = 0; $i < 5; $i++) {
            $parts[] = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        }
        return implode('-', $parts);
    }
}
