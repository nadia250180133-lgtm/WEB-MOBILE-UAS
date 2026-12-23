@extends('layouts.admin')

@section('title', 'Notifikasi & Promo')
@section('page_title', 'Notifikasi & Broadcast Promo')
@section('page_subtitle', "Kirim promo atau pengumuman yang langsung tampil di halaman Notifikasi aplikasi Flutter")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Kirim Notifikasi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 h-fit">
        <h2 class="font-bold text-navy-900 mb-1">Kirim Notifikasi Baru</h2>
        <p class="text-xs text-slate-500 mb-4">Otomatis disinkronkan ke aplikasi Flutter</p>

        <form action="{{ route('admin.notifications.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Penerima</label>
                <select name="target_user_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
                    <option value="">Semua Pengguna (Broadcast)</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori</label>
                <select name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
                    <option value="promo">Promo / Cashback</option>
                    <option value="sholat">Pengingat Sholat</option>
                    <option value="transaksi">Info Transaksi</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Notifikasi *</label>
                <input type="text" name="title" required placeholder="Contoh: Cashback QRIS 20%!"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Isi Pesan *</label>
                <textarea name="description" rows="4" required placeholder="Tulis detail promo atau informasi di sini..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm outline-none"></textarea>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold shadow-sm transition">
                Kirim Notifikasi
            </button>
        </form>
    </div>

    <!-- List Notifikasi -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-navy-900">Daftar Notifikasi Terkirim</h2>
            <div class="flex gap-1.5 text-xs">
                <a href="{{ route('admin.notifications.index') }}" class="px-3 py-1 rounded-lg {{ !request('category') ? 'bg-navy-700 text-white' : 'bg-slate-100 text-slate-600' }}">Semua</a>
                <a href="{{ route('admin.notifications.index', ['category' => 'promo']) }}" class="px-3 py-1 rounded-lg {{ request('category') === 'promo' ? 'bg-navy-700 text-white' : 'bg-slate-100 text-slate-600' }}">Promo</a>
                <a href="{{ route('admin.notifications.index', ['category' => 'transaksi']) }}" class="px-3 py-1 rounded-lg {{ request('category') === 'transaksi' ? 'bg-navy-700 text-white' : 'bg-slate-100 text-slate-600' }}">Transaksi</a>
                <a href="{{ route('admin.notifications.index', ['category' => 'sholat']) }}" class="px-3 py-1 rounded-lg {{ request('category') === 'sholat' ? 'bg-navy-700 text-white' : 'bg-slate-100 text-slate-600' }}">Sholat</a>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($notifications as $notif)
                <div class="p-5 flex items-start justify-between gap-4 hover:bg-slate-50/70">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            @php
                                $catStyle = match($notif->category) {
                                    'promo' => 'bg-amber-50 text-amber-700',
                                    'sholat' => 'bg-emerald-50 text-emerald-700',
                                    default => 'bg-blue-50 text-blue-700',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase {{ $catStyle }}">{{ $notif->category }}</span>
                            <span class="text-xs text-slate-400">
                                {{ $notif->user ? 'Ke: ' . $notif->user->name : 'Broadcast Semua User' }}
                            </span>
                            <span class="text-xs text-slate-400">&bull; {{ optional($notif->sent_at)->diffForHumans() }}</span>
                        </div>
                        <div class="font-semibold text-slate-800 text-sm">{{ $notif->title }}</div>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $notif->description }}</p>
                    </div>
                    <form action="{{ route('admin.notifications.destroy', $notif) }}" method="POST" onsubmit="return confirm('Hapus notifikasi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline shrink-0">Hapus</button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-sm">Belum ada notifikasi.</div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection
