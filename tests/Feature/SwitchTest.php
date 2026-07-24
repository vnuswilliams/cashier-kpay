<?php

use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Services\SubscriptionService;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('calculates prorated price correctly', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $oldPlan = Plan::create([
        'name' => 'Basic',
        'slug' => 'basic',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $newPlan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 60.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = Subscription::create([
        'subscriber_type' => FakeSubscriber::class,
        'subscriber_id' => $subscriber->getKey(),
        'plan_id' => $oldPlan->id,
        'price' => 30.00,
        'status' => 'active',
        'starts_at' => now()->subDays(20),
        'ends_at' => now()->addDays(10),
    ]);

    $subscriptionService = app(SubscriptionService::class);

    $proratedPrice = $subscriptionService->calculateProratedPrice($subscription, $newPlan);

    expect($proratedPrice)->toBeGreaterThan(0)
        ->and($proratedPrice)->toBeLessThan(60.00);
});

it('calculates full price when prorated switch is disabled', function () {
    config(['cashier-kpay.features.prorated_switch' => false]);

    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $oldPlan = Plan::create([
        'name' => 'Basic',
        'slug' => 'basic',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $newPlan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 60.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = Subscription::create([
        'subscriber_type' => FakeSubscriber::class,
        'subscriber_id' => $subscriber->getKey(),
        'plan_id' => $oldPlan->id,
        'price' => 30.00,
        'status' => 'active',
        'starts_at' => now()->subDays(20),
        'ends_at' => now()->addDays(10),
    ]);

    $subscriptionService = app(SubscriptionService::class);

    $proratedPrice = $subscriptionService->calculateProratedPrice($subscription, $newPlan);

    expect($proratedPrice)->toBe(60.00);
});

it('can switch plan with prorated price', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $oldPlan = Plan::create([
        'name' => 'Basic',
        'slug' => 'basic',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $newPlan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 60.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber->subscribeTo($oldPlan);
    $subscriber->subscription()->update(['status' => 'active']);

    $newSubscription = $subscriber->switchTo($newPlan, immediately: true);

    expect($newSubscription->plan->slug)->toBe('pro')
        ->and($newSubscription->price)->toBeGreaterThan(0)
        ->and($newSubscription->price)->toBeLessThan(60.00);
});
