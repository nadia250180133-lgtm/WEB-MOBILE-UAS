<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('courier', 40);
            $table->string('service', 80);
            $table->string('origin_city', 120);
            $table->string('destination_city', 120);
            $table->text('destination_address');
            $table->decimal('destination_lat', 10, 7)->nullable();
            $table->decimal('destination_lng', 10, 7)->nullable();
            $table->string('recipient_name', 150);
            $table->string('recipient_phone', 30);
            $table->string('item_description', 255);
            $table->unsignedInteger('weight_grams')->default(1000);
            $table->decimal('shipping_cost', 15, 2);
            $table->string('tracking_number', 60)->unique();
            $table->string('status', 40)->default('diproses');
            $table->string('estimated_days', 30)->nullable();
            $table->json('tracking_history')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
