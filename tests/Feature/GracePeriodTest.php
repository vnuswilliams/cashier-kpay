<?php

use VnusWilliams\CashierKPay\Enums\SubscriptionStatus;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('transitions active subscription to grace period', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
        'grace_days' => 7,
    ]);

    $subscription = Subscription::create([
        'subscriber_type' => FakeSubscriber::class,
        'subscriber_id' => $subscriber->getKey(),
        'plan_id' => $plan->id,
        'price' => 30.00,
        'status' => 'active',
        'starts_at' => now()->subDays(30),
        'ends_at' => now()->subDay(),
    ]);

    $subscriptionService = app(\VnusWilliams\CashierKPay\Services\SubscriptionService::class);
    $subscriptionService->transitionToGraceIfNeeded($subscription);

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::OnGracePeriod);
});

it('suppresses subscription when no grace period', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
        'grace_days' => 0,
    ]);

    $subscription = Subscription::create([
        'subscriber_type' => FakeSubscriber::class,
        'subscriber_id' => $subscriber->getKey(),
        'plan_id' => $plan->id,
        'price' => 30.00,
        'status' => 'active',
        'starts_at' => now()->subDays(30),
        'ends_at' => now()->subDay(),
    ]);

    $subscriptionService = app(\VnusWilliams\CashierKPay\Services\SubscriptionService::class);
    $subscriptionService->transitionToGraceIfNeeded($subscription);

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Expired);
});
