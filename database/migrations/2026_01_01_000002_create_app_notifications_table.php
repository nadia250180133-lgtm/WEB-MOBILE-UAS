<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('external_id', 100)->index();
            $table->string('title');
            $table->text('description');
            $table->enum('category', ['transaksi', 'promo', 'sholat'])->default('transaksi');
            $table->string('transaction_type', 40)->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('recipient')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
