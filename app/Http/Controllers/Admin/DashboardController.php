<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUsers = User::where('role', 'user')->count();
        $activeUsers = User::where('role', 'user')->where('is_active', true)->count();
        $totalBalance = (float) User::where('role', 'user')->sum('balance');
        $totalTransactions = Transaction::count();
        $totalVolume = (float) Transaction::where('status', 'success')->sum('total_amount');
        $totalAdminFee = (float) Transaction::where('status', 'success')->sum('admin_fee');
        $todayVolume = (float) Transaction::where('status', 'success')
            ->whereDate('transacted_at', today())
            ->sum('total_amount');
        $totalNotifications = AppNotification::count();

        // Last 7 days volume chart
        $days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $sum = (float) Transaction::where('status', 'success')
                ->whereDate('transacted_at', $date)
                ->sum('total_amount');
            $count = Transaction::whereDate('transacted_at', $date)->count();
            $days->push([
                'label' => $date->translatedFormat('d M'),
                'volume' => $sum,
                'count' => $count,
            ]);
        }

        // Category breakdown
        $categoryStats = Transaction::select('category', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total_amount) as total_volume'))
            ->groupBy('category')
            ->orderByDesc('total_count')
            ->get();

        $recentTransactions = Transaction::with('user')
            ->orderByDesc('transacted_at')
            ->limit(8)
            ->get();

        $recentUsers = User::where('role', 'user')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'activeUsers',
            'totalBalance',
            'totalTransactions',
            'totalVolume',
            'totalAdminFee',
            'todayVolume',
            'totalNotifications',
            'days',
            'categoryStats',
            'recentTransactions',
            'recentUsers'
        ));
    }

    public function apiDocs()
    {
        return view('admin.api-docs');
    }
}
