<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('transaction_type');
            $table->string('category', 40)->default('lainnya');
            $table->string('provider');
            $table->string('recipient_name');
            $table->string('account_number', 50);
            $table->string('source_account_name');
            $table->string('source_bank', 50)->default('LETS PAY');
            $table->string('source_account_number', 50);
            $table->decimal('amount', 15, 2);
            $table->decimal('admin_fee', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2);
            $table->string('receipt_number', 50)->unique();
            $table->string('transaction_number', 50)->unique();
            $table->string('terminal_id', 50)->default('*********7890');
            $table->enum('status', ['success', 'pending', 'failed'])->default('success');
            $table->text('notes')->nullable();
            $table->timestamp('transacted_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'transacted_at']);
            $table->index('category');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
