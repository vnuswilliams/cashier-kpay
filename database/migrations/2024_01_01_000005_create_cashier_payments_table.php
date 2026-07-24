<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('kpay_id')->unique();
            $table->string('reference')->index();
            $table->string('status')->default('PENDING')->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('net_amount', 12, 2)->nullable();
            $table->decimal('fee_amount', 12, 2)->nullable();
            $table->string('currency', 10);
            $table->string('external_id')->index();
            $table->string('provider')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('mode')->nullable();
            $table->text('gateway_url')->nullable();
            $table->boolean('is_test')->default(false);
            $table->json('metadata')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('subscription_id')->nullable()->constrained(config('cashier-kpay.tables.subscriptions', 'subscriptions'))->nullOnDelete();
            $table->timestamps();

            $table->index(['external_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_payments');
    }
};
