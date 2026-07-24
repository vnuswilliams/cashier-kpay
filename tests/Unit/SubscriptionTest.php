<?php

use VnusWilliams\CashierKPay\Enums\SubscriptionStatus;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('can subscribe to a plan', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);

    expect($subscription)->toBeInstanceOf(Subscription::class)
        ->and($subscription->plan_id)->toBe($plan->id)
        ->and($subscription->status)->toBe(SubscriptionStatus::Suspended);
});

it('stores the price on subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);

    expect($subscription->price)->toBe(30.00);
});

it('can resolve plan by slug', function () {
    Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $subscription = $subscriber->subscribeTo('pro');

    expect($subscription->plan->slug)->toBe('pro');
});

it('throws exception for invalid plan', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $subscriber->subscribeTo('nonexistent');
})->throws(\VnusWilliams\CashierKPay\Exceptions\InvalidPlanException::class);

it('can check active subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    expect($subscriber->hasActiveSubscription())->toBeFalse();

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber->subscribeTo($plan);

    expect($subscriber->hasActiveSubscription())->toBeFalse();
});

it('can suppress subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);
    $subscription->suppress();

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Expired);
});

it('can cancel subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);
    $subscription->cancel();

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Canceled)
        ->and($subscription->fresh()->canceled_at)->not->toBeNull();
});

it('can activate subscription after payment', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscription = $subscriber->subscribeTo($plan);
    expect($subscription->status)->toBe(SubscriptionStatus::Suspended);

    $subscription->activate();
    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Active);
});
