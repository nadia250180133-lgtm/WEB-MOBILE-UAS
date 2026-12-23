@extends('layouts.admin')

@section('title', 'Sinkronisasi Flutter')
@section('page_title', 'Sinkronisasi API Laravel & Flutter')
@section('page_subtitle', 'Dokumentasi endpoint REST API dan konfigurasi koneksi aplikasi Flutter lets_pay')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <h2 class="font-bold text-navy-900 mb-2">Konfigurasi Base URL Flutter</h2>
        <p class="text-xs text-slate-500 mb-4">File: <code class="font-mono text-navy-700">lib/services/api_service.dart</code></p>
        <div class="space-y-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-700">Android Emulator (Default Android):</div>
                <code class="font-mono text-navy-700">http://10.0.2.2:8000/api</code>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-700">Flutter Web / Windows Desktop:</div>
                <code class="font-mono text-navy-700">http://127.0.0.1:8000/api</code>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-700">HP Fisik (Satu WiFi dengan Laptop):</div>
                <code class="font-mono text-navy-700">php artisan serve --host=0.0.0.0 --port=8000</code>
                <div class="text-slate-500 mt-1">Lalu jalankan Flutter dengan <code class="font-mono">--dart-define=API_BASE_URL=http://IP_LAPTOP:8000/api</code></div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <h2 class="font-bold text-navy-900 mb-2">Cara Menjalankan Server</h2>
        <ol class="list-decimal list-inside space-y-2.5 text-xs text-slate-600">
            <li>Jalankan <strong>MySQL</strong> dari XAMPP Control Panel.</li>
            <li>Pastikan database <code class="font-mono text-navy-700">lets_pay</code> sudah dibuat &amp; migrasi telah dijalankan (<code class="font-mono">php artisan migrate --seed</code>).</li>
            <li>Jalankan server Laravel: <code class="font-mono text-navy-700">php artisan serve --host=0.0.0.0 --port=8000</code></li>
            <li>Buka Admin Dashboard di <code class="font-mono text-navy-700">http://127.0.0.1:8000/admin/login</code></li>
            <li>Jalankan aplikasi Flutter <code class="font-mono">lets_pay</code> — login, transaksi, ubah PIN, dan notifikasi promo otomatis tersinkronisasi!</li>
        </ol>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
        <h2 class="font-bold text-navy-900">Daftar Endpoint REST API</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Method</th>
                    <th class="px-5 py-3">Endpoint</th>
                    <th class="px-5 py-3">Auth</th>
                    <th class="px-5 py-3">Fungsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono">
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/health</td><td class="px-5 py-3 font-sans">Public</td><td class="px-5 py-3 font-sans">Cek status server API</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/auth/register</td><td class="px-5 py-3 font-sans">Public</td><td class="px-5 py-3 font-sans">Registrasi akun baru dari Flutter</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/auth/login</td><td class="px-5 py-3 font-sans">Public</td><td class="px-5 py-3 font-sans">Login menggunakan Email / No HP / Nama</td></tr>
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/auth/me</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Ambil profil &amp; saldo live terbaru (alias: /api/profile)</td></tr>
                <tr><td class="px-5 py-3 text-amber-700 font-bold">PUT</td><td class="px-5 py-3">/api/profile</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Perbarui data profil (nama, NIK, email, nomor HP)</td></tr>
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/balance</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Ambil saldo terbaru akun yang sedang login</td></tr>
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/accounts/lookup</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Cari akun penerima Transfer Sesama di database</td></tr>
                <tr><td class="px-5 py-3 text-amber-700 font-bold">PUT</td><td class="px-5 py-3">/api/auth/pin</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Sinkronisasi ubah PIN transaksi</td></tr>
                <tr><td class="px-5 py-3 text-amber-700 font-bold">PUT</td><td class="px-5 py-3">/api/auth/password</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Perbarui kata sandi akun</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/auth/verify-pin</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Verifikasi PIN transaksi di server</td></tr>
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/transactions</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Ambil riwayat transaksi pengguna yang sedang login</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/transfer</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Transaksi Transfer Sesama &amp; Transfer Bank (atomik)</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/topup</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Transaksi Top Up E-Wallet / Top Up Saldo</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/virtual-account</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Pembayaran Virtual Account</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/pulsa-data</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Pembelian Pulsa &amp; Paket Data</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/pln</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Pembayaran PLN (Token Listrik &amp; Tagihan Listrik)</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions/bpjs</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Pembayaran BPJS Kesehatan</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/transactions</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Endpoint generik transaksi (QRIS &amp; lainnya)</td></tr>
                <tr><td class="px-5 py-3 text-emerald-700 font-bold">GET</td><td class="px-5 py-3">/api/notifications</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Ambil notifikasi transaksi, promo broadcast, &amp; sholat</td></tr>
                <tr><td class="px-5 py-3 text-blue-700 font-bold">POST</td><td class="px-5 py-3">/api/notifications</td><td class="px-5 py-3 font-sans">Bearer Token</td><td class="px-5 py-3 font-sans">Simpan notifikasi baru dari Flutter</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
