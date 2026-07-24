<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('cashier-kpay.tables.subscriptions', 'subscriptions'), function (Blueprint $table) {
            $table->id();

            $table->string('subscriber_type');
            match (config('cashier-kpay.subscriber_key_type', 'id')) {
                'uuid' => $table->uuid('subscriber_id'),
                'ulid' => $table->ulid('subscriber_id'),
                default => $table->unsignedBigInteger('subscriber_id'),
            };

            $table->foreignId('plan_id')->constrained(config('cashier-kpay.tables.plans', 'plans'))->restrictOnDelete();
            $table->decimal('price', config('cashier-kpay.price.precision', 12), config('cashier-kpay.price.scale', 2))->default(0);
            $table->decimal('original_price', config('cashier-kpay.price.precision', 12), config('cashier-kpay.price.scale', 2))->nullable();
            $table->string('status')->default('suspended');
            $table->string('phone_number')->nullable();
            $table->string('kpay_payment_id')->nullable();
            $table->string('provider')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('suppressed_at')->nullable();
            $table->timestamps();

            $table->index(['subscriber_type', 'subscriber_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('cashier-kpay.tables.subscriptions', 'subscriptions'));
    }
};
