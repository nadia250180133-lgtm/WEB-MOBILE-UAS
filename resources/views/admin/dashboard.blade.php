@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')
@section('page_subtitle', "Ringkasan statistik pengguna, saldo, dan transaksi aplikasi Flutter LET'S PAY")

@section('content')
<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pengguna</span>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">{{ $activeUsers }} Aktif</span>
        </div>
        <div class="text-3xl font-extrabold text-navy-900">{{ number_format($totalUsers) }}</div>
        <div class="text-xs text-slate-500 mt-1">Tersinkronisasi dengan Flutter</div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Saldo User</span>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">IDR</span>
        </div>
        <div class="text-2xl font-extrabold text-navy-900">Rp {{ number_format($totalBalance, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1">Akumulasi saldo seluruh akun</div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Volume Transaksi</span>
            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold">{{ number_format($totalTransactions) }} Trx</span>
        </div>
        <div class="text-2xl font-extrabold text-navy-900">Rp {{ number_format($totalVolume, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1">Hari ini: Rp {{ number_format($todayVolume, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Biaya Admin</span>
            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-xs font-semibold">{{ $totalNotifications }} Notif</span>
        </div>
        <div class="text-2xl font-extrabold text-navy-900">Rp {{ number_format($totalAdminFee, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1">Total pendapatan fee transaksi</div>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-bold text-navy-900">Volume Transaksi 7 Hari Terakhir</h2>
                <p class="text-xs text-slate-500">Total nominal transaksi sukses per hari</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="volumeChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
        <h2 class="font-bold text-navy-900 mb-1">Kategori Transaksi</h2>
        <p class="text-xs text-slate-500 mb-4">Distribusi fitur pembayaran Flutter</p>
        <div class="h-64 flex items-center justify-center">
            @if($categoryStats->count() > 0)
                <canvas id="categoryChart"></canvas>
            @else
                <p class="text-xs text-slate-400">Belum ada data transaksi</p>
            @endif
        </div>
    </div>
</div>

<!-- Recent Tables -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Recent Transactions -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-navy-900">Transaksi Terbaru</h2>
            <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-navy-700 hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Layanan</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentTransactions as $trx)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">{{ $trx->source_account_name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $trx->transaction_number }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-700">{{ $trx->transaction_type }}</div>
                                <div class="text-xs text-slate-400">{{ $trx->provider }} &bull; {{ $trx->recipient_name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-navy-900">
                                Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $badge = match($trx->status) {
                                        'success' => 'bg-emerald-50 text-emerald-700',
                                        'pending' => 'bg-amber-50 text-amber-700',
                                        default => 'bg-red-50 text-red-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge }}">
                                    {{ ucfirst($trx->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400 text-xs">Belum ada transaksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Users -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-navy-900">Pengguna Terbaru</h2>
            <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-navy-700 hover:underline">Kelola &rarr;</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentUsers as $u)
                <a href="{{ route('admin.users.show', $u) }}" class="flex items-center justify-between px-5 py-3.5 hover:bg-slate-50 transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-navy-900 text-white flex items-center justify-center font-bold text-xs shrink-0">
                            {{ strtoupper(substr($u->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-slate-800 truncate">{{ $u->name }}</div>
                            <div class="text-xs text-slate-400 truncate">{{ $u->email }}</div>
                        </div>
                    </div>
                    <div class="text-right shrink-0 ml-2">
                        <div class="text-xs font-bold text-emerald-700">Rp {{ number_format($u->balance, 0, ',', '.') }}</div>
                        <div class="text-[11px] text-slate-400 font-mono">{{ $u->account_number }}</div>
                    </div>
                </a>
            @empty
                <div class="px-5 py-8 text-center text-slate-400 text-xs">Belum ada pengguna terdaftar.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const daysData = @json($days);
    const volCtx = document.getElementById('volumeChart');
    if (volCtx) {
        new Chart(volCtx, {
            type: 'bar',
            data: {
                labels: daysData.map(d => d.label),
                datasets: [{
                    label: 'Volume (Rp)',
                    data: daysData.map(d => d.volume),
                    backgroundColor: '#1B3E9E',
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    }

    const catData = @json($categoryStats);
    const catCtx = document.getElementById('categoryChart');
    if (catCtx && catData.length > 0) {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: catData.map(c => c.category),
                datasets: [{
                    data: catData.map(c => c.total_count),
                    backgroundColor: ['#1B3E9E', '#00AED6', '#10B981', '#F59E0B', '#6366F1', '#EF4444', '#8B5CF6', '#EC4899'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
</script>
@endpush
