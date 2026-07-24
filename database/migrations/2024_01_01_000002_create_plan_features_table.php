<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('cashier-kpay.tables.plan_features', 'plan_features'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained(config('cashier-kpay.tables.plans', 'plans'))->cascadeOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->string('type')->default('boolean');
            $table->unsignedBigInteger('charges')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('cashier-kpay.tables.plan_features', 'plan_features'));
    }
};
