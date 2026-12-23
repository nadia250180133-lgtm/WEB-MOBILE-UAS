<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sinkronisasi Flutter LET'S PAY <-> Website:
 * - direction : arah mutasi saldo (debit = saldo keluar, credit = saldo masuk)
 * - details   : data spesifik fitur (no. meter + token PLN, no. peserta BPJS,
 *               provider pulsa, no. VA, bank tujuan transfer, dsb) dalam JSON.
 * Kolom lama tidak diubah agar website & data yang sudah ada tetap kompatibel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'direction')) {
                $table->string('direction', 10)->default('debit')->after('category');
            }
            if (!Schema::hasColumn('transactions', 'details')) {
                $table->json('details')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'details')) {
                $table->dropColumn('details');
            }
            if (Schema::hasColumn('transactions', 'direction')) {
                $table->dropColumn('direction');
            }
        });
    }
};
