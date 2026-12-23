@extends('layouts.admin')

@section('title', 'Pengguna & Saldo')
@section('page_title', 'Manajemen Pengguna & Saldo')
@section('page_subtitle', "Kelola akun pengguna aplikasi Flutter LET'S PAY, PIN, dan saldo real-time")

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 mb-6">
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari nama, email, no HP, NIK, atau no rekening..."
               class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
        <select name="status" class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-navy-700 outline-none">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold">
            Filter
        </button>
        @if(request()->hasAny(['search', 'status']))
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium text-center">
                Reset
            </a>
        @endif
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3.5">Pengguna</th>
                    <th class="px-5 py-3.5">No. Rekening / HP</th>
                    <th class="px-5 py-3.5 text-right">Saldo</th>
                    <th class="px-5 py-3.5 text-center">Transaksi</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-navy-900 text-white flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $user->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-mono text-xs font-semibold text-slate-700">{{ $user->account_number }}</div>
                            <div class="text-xs text-slate-400">{{ $user->phone ?: '-' }}</div>
                        </td>
                        <td class="px-5 py-4 text-right font-bold text-emerald-700">
                            Rp {{ number_format($user->balance, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                {{ $user->transactions_count }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.users.show', $user) }}" class="text-xs font-semibold text-navy-700 hover:underline">Detail / Top Up</a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-xs font-semibold text-amber-600 hover:underline">Edit</a>
                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus pengguna {{ $user->name }} beserta seluruh riwayat transaksinya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">Tidak ada data pengguna ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
