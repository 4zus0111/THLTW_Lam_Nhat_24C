<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->enum('payment_method', ['cod', 'bank_transfer', 'vnpay', 'momo', 'zalopay', 'card']);
            $table->string('transaction_code', 100)->nullable()->unique();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10)->default('VND');
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded', 'cancelled'])
                ->default('pending')
                ->index();
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
