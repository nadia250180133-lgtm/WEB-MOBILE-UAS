<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'firebase_uid')) {
                $table->string('firebase_uid', 128)->nullable()->index()->after('role');
            }
            if (!Schema::hasColumn('users', 'fcm_token')) {
                $table->text('fcm_token')->nullable()->after('firebase_uid');
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'payment_gateway')) {
                $table->string('payment_gateway', 50)->nullable()->after('status');
            }
            if (!Schema::hasColumn('transactions', 'gateway_order_id')) {
                $table->string('gateway_order_id', 100)->nullable()->index()->after('payment_gateway');
            }
            if (!Schema::hasColumn('transactions', 'gateway_payment_url')) {
                $table->text('gateway_payment_url')->nullable()->after('gateway_order_id');
            }
            if (!Schema::hasColumn('transactions', 'gateway_status')) {
                $table->string('gateway_status', 40)->nullable()->after('gateway_payment_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['firebase_uid', 'fcm_token']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_gateway',
                'gateway_order_id',
                'gateway_payment_url',
                'gateway_status',
            ]);
        });
    }
};
