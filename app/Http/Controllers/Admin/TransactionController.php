<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with('user');

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('provider', 'like', "%{$search}%")
                    ->orWhere('source_account_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date')) {
            $query->whereDate('transacted_at', $request->string('date'));
        }

        $summaryVolume = (float) (clone $query)->where('status', 'success')->sum('total_amount');
        $summaryCount = (clone $query)->count();
        $transactions = $query->orderByDesc('transacted_at')->paginate(15)->withQueryString();

        $categories = [
            'ewallet' => 'E-Wallet / Top Up',
            'transferBank' => 'Transfer Bank',
            'transferBca' => 'Transfer BCA',
            'virtualAccount' => 'Virtual Account',
            'pln' => 'Listrik PLN',
            'pulsa' => 'Pulsa',
            'paketData' => 'Paket Data',
            'qris' => 'QRIS',
            'bpjs' => 'BPJS',
            'lainnya' => 'Lainnya',
        ];

        return view('admin.transactions.index', compact(
            'transactions',
            'categories',
            'summaryVolume',
            'summaryCount'
        ));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('user');
        return view('admin.transactions.show', compact('transaction'));
    }

    public function updateStatus(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:success,pending,failed'],
        ]);

        $transaction->update(['status' => $validated['status']]);

        return back()->with('success', 'Status transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        $transaction->delete();

        return redirect()->route('admin.transactions.index')
            ->with('success', 'Riwayat transaksi berhasil dihapus.');
    }

    public function exportCsv(Request $request)
    {
        $transactions = Transaction::with('user')->orderByDesc('transacted_at')->get();
        $filename = 'letspay_transactions_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($transactions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'No Transaksi',
                'No Resi',
                'Pengguna',
                'Jenis Transaksi',
                'Kategori',
                'Penyedia',
                'Penerima',
                'No Tujuan',
                'Nominal',
                'Biaya Admin',
                'Total',
                'Status',
                'Waktu Transaksi',
            ]);

            foreach ($transactions as $t) {
                fputcsv($file, [
                    $t->transaction_number,
                    $t->receipt_number,
                    $t->source_account_name,
                    $t->transaction_type,
                    $t->category,
                    $t->provider,
                    $t->recipient_name,
                    $t->account_number,
                    $t->amount,
                    $t->admin_fee,
                    $t->total_amount,
                    $t->status,
                    optional($t->transacted_at)->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
