<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('cashier-kpay.tables.plans', 'plans'), function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', config('cashier-kpay.price.precision', 12), config('cashier-kpay.price.scale', 2))->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('periodicity_type')->nullable();
            $table->unsignedSmallInteger('periodicity')->nullable();
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedSmallInteger('grace_days')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('cashier-kpay.tables.plans', 'plans'));
    }
};
