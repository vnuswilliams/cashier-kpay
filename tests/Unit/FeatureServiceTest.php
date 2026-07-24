<?php

use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\PlanFeature;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('can check boolean feature access', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    PlanFeature::create([
        'plan_id' => $plan->id,
        'slug' => 'api_access',
        'name' => 'API Access',
        'type' => 'boolean',
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    expect($subscriber->canConsume('api_access'))->toBeTrue();
});

it('can consume consumable feature', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    PlanFeature::create([
        'plan_id' => $plan->id,
        'slug' => 'max_users',
        'name' => 'Max Users',
        'type' => 'consumable',
        'charges' => 5,
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    $subscriber->consume('max_users', 2);

    expect($subscriber->balance('max_users'))->toBe(3)
        ->and($subscriber->usedCharges('max_users'))->toBe(2);
});

it('throws exception for non-existent feature', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    $subscriber->consume('nonexistent_feature');
})->throws(\VnusWilliams\CashierKPay\Exceptions\FeatureNotFoundException::class);

it('can release consumed feature', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    PlanFeature::create([
        'plan_id' => $plan->id,
        'slug' => 'max_users',
        'name' => 'Max Users',
        'type' => 'consumable',
        'charges' => 5,
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    $subscriber->consume('max_users', 3);
    $subscriber->release('max_users', 1);

    expect($subscriber->balance('max_users'))->toBe(3)
        ->and($subscriber->usedCharges('max_users'))->toBe(2);
});
