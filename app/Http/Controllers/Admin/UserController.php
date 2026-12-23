<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'user')->withCount('transactions');

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status') === 'active');
        }

        $users = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
            'pin' => ['required', 'string', 'min:5', 'max:10'],
            'account_number' => ['nullable', 'string', 'max:30', 'unique:users,account_number'],
            'balance' => ['required', 'numeric', 'min:0'],
        ]);

        $accountNumber = $validated['account_number'] ?: User::deriveAccountNumber($validated['name'], $validated['phone']);
        while (User::where('account_number', $accountNumber)->exists()) {
            $accountNumber = (string) random_int(1000000000, 9999999999);
        }

        User::create([
            'name' => $validated['name'],
            'nik' => $validated['nik'] ?? '',
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'pin' => $validated['pin'],
            'account_number' => $accountNumber,
            'balance' => (float) $validated['balance'],
            'role' => 'user',
            'is_active' => true,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan dan langsung dapat login di Flutter.');
    }

    public function show(User $user)
    {
        $transactions = $user->transactions()->paginate(10);
        $notifications = $user->appNotifications()->limit(10)->get();
        $totalSpent = (float) $user->transactions()->where('status', 'success')->sum('total_amount');

        return view('admin.users.show', compact('user', 'transactions', 'notifications', 'totalSpent'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone,' . $user->id],
            'pin' => ['required', 'string', 'min:5', 'max:10'],
            'account_number' => ['required', 'string', 'max:30', 'unique:users,account_number,' . $user->id],
            'balance' => ['required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'name' => $validated['name'],
            'nik' => $validated['nik'] ?? '',
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
            'pin' => $validated['pin'],
            'account_number' => $validated['account_number'],
            'balance' => (float) $validated['balance'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function adjustBalance(Request $request, User $user)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:topup,deduct'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = (float) $validated['amount'];
        $isTopup = $validated['type'] === 'topup';
        $notes = $validated['notes'] ?: ($isTopup ? 'Top Up Saldo oleh Admin' : 'Penyesuaian Saldo oleh Admin');

        DB::transaction(function () use ($user, $amount, $isTopup, $notes) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ($isTopup) {
                $lockedUser->balance += $amount;
            } else {
                $lockedUser->balance = max(0, $lockedUser->balance - $amount);
            }
            $lockedUser->save();

            $trxNumber = Transaction::generateTransactionNumber();
            $receiptNumber = Transaction::generateReceiptNumber();

            Transaction::create([
                'user_id' => $lockedUser->id,
                'transaction_type' => $isTopup ? 'Top Up Saldo (Admin)' : 'Penyesuaian Saldo (Admin)',
                'category' => 'lainnya',
                'direction' => $isTopup ? Transaction::DIRECTION_CREDIT : Transaction::DIRECTION_DEBIT,
                'provider' => "LET'S PAY Admin",
                'recipient_name' => $lockedUser->name,
                'account_number' => $lockedUser->account_number,
                'source_account_name' => 'Administrator',
                'source_bank' => "LET'S PAY",
                'source_account_number' => 'ADMIN-SYSTEM',
                'amount' => $amount,
                'admin_fee' => 0,
                'total_amount' => $amount,
                'receipt_number' => $receiptNumber,
                'transaction_number' => $trxNumber,
                'status' => 'success',
                'notes' => $notes,
                'transacted_at' => now(),
            ]);

            $formatted = 'Rp ' . number_format($amount, 0, ',', '.');
            AppNotification::create([
                'user_id' => $lockedUser->id,
                'external_id' => $trxNumber,
                'title' => $isTopup ? 'Top Up Saldo Berhasil' : 'Penyesuaian Saldo',
                'description' => $isTopup
                    ? "Saldo akun kamu bertambah sebesar {$formatted}. Catatan: {$notes}."
                    : "Saldo akun kamu dikurangi sebesar {$formatted}. Catatan: {$notes}.",
                'category' => 'transaksi',
                'transaction_type' => 'lainnya',
                'amount' => $amount,
                'recipient' => $lockedUser->name,
                'is_read' => false,
                'sent_at' => now(),
            ]);
        });

        return back()->with('success', 'Saldo pengguna berhasil diperbarui & notifikasi telah dikirim ke aplikasi Flutter.');
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Administrator tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
