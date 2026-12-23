<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Admin Account
        User::updateOrCreate(
            ['email' => 'admin@letspay.com'],
            [
                'name' => 'Admin LetsPay',
                'nik' => '3201010101010001',
                'phone' => '081100001111',
                'password' => Hash::make('admin123'),
                'pin' => '12345',
                'account_number' => '9999000001',
                'balance' => 0,
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Demo Flutter Users (matching AuthService._defaultSeedUsers)
        $nadia = User::updateOrCreate(
            ['email' => 'nadia@gmail.com'],
            [
                'name' => 'Nadia',
                'nik' => '3273014502010001',
                'phone' => '085678901234',
                'password' => Hash::make('password'),
                'pin' => '12345',
                'account_number' => '5678901234',
                'balance' => 12500000.00,
                'role' => 'user',
                'is_active' => true,
            ]
        );

        $raffi = User::updateOrCreate(
            ['email' => 'raffiahmad@gmail.com'],
            [
                'name' => 'Raffi Ahmad',
                'nik' => '3273011702870002',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'pin' => '12345',
                'account_number' => '112233445',
                'balance' => 12500000.00,
                'role' => 'user',
                'is_active' => true,
            ]
        );

        // 3. Sample Transactions for Admin Dashboard Demo
        $sampleTransactions = [
            [
                'user_id' => $nadia->id,
                'transaction_type' => 'Top Up E-Wallet',
                'category' => 'ewallet',
                'provider' => 'GoPay',
                'recipient_name' => 'Nadia',
                'account_number' => '085678901234',
                'source_account_name' => $nadia->name,
                'source_bank' => "LET'S PAY",
                'source_account_number' => $nadia->account_number,
                'amount' => 150000,
                'admin_fee' => 1000,
                'total_amount' => 151000,
                'receipt_number' => '033102938472026',
                'transaction_number' => 'FT262GP1001',
                'status' => 'success',
                'transacted_at' => now()->subDays(2),
            ],
            [
                'user_id' => $nadia->id,
                'transaction_type' => 'Token Listrik PLN',
                'category' => 'pln',
                'provider' => 'PLN Prabayar',
                'recipient_name' => 'Nadia Home',
                'account_number' => '14235678901',
                'source_account_name' => $nadia->name,
                'source_bank' => "LET'S PAY",
                'source_account_number' => $nadia->account_number,
                'amount' => 200000,
                'admin_fee' => 2500,
                'total_amount' => 202500,
                'receipt_number' => '033202938472026',
                'transaction_number' => 'FT262PL1002',
                'status' => 'success',
                'transacted_at' => now()->subDay(),
            ],
            [
                'user_id' => $raffi->id,
                'transaction_type' => 'Transfer Bank',
                'category' => 'transferBca',
                'provider' => 'Bank BCA',
                'recipient_name' => 'Nagita Slavina',
                'account_number' => '8820192837',
                'source_account_name' => $raffi->name,
                'source_bank' => "LET'S PAY",
                'source_account_number' => $raffi->account_number,
                'amount' => 500000,
                'admin_fee' => 2500,
                'total_amount' => 502500,
                'receipt_number' => '033302938472026',
                'transaction_number' => 'FT262BC1003',
                'status' => 'success',
                'transacted_at' => now()->subHours(5),
            ],
            [
                'user_id' => $raffi->id,
                'transaction_type' => 'Pembayaran QRIS',
                'category' => 'qris',
                'provider' => 'QRIS Merchant',
                'recipient_name' => 'Kopi Kenangan',
                'account_number' => 'ID1020039485',
                'source_account_name' => $raffi->name,
                'source_bank' => "LET'S PAY",
                'source_account_number' => $raffi->account_number,
                'amount' => 45000,
                'admin_fee' => 0,
                'total_amount' => 45000,
                'receipt_number' => '033402938472026',
                'transaction_number' => 'FT262QR1004',
                'status' => 'success',
                'transacted_at' => now()->subHours(2),
            ],
        ];

        foreach ($sampleTransactions as $trx) {
            Transaction::updateOrCreate(
                ['transaction_number' => $trx['transaction_number']],
                $trx
            );
        }

        // 4. Default Broadcast Promo Notifications (matching Flutter NotificationService)
        AppNotification::updateOrCreate(
            ['external_id' => 'promo_cashback_reward'],
            [
                'user_id' => null,
                'title' => 'Cashback/Reward',
                'description' => 'Selamat! Kamu dapat cashback Rp10.000 dari transaksi QRIS. Cek saldo poinmu!',
                'category' => 'promo',
                'is_read' => false,
                'sent_at' => now()->subMinutes(30),
            ]
        );

        AppNotification::updateOrCreate(
            ['external_id' => 'promo_rekomendasi_hemat'],
            [
                'user_id' => null,
                'title' => 'Rekomendasi Hemat',
                'description' => 'Beli pulsa hari ini dapat bonus kuota 5GB. Cuma sampai jam 12 malam!',
                'category' => 'promo',
                'is_read' => false,
                'sent_at' => now()->subHour(),
            ]
        );
    }
}
