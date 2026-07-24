<?php

use VnusWilliams\CashierKPay\Http\Middleware\CheckCashierSubscription;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Tests\FakeSubscriber;

it('allows access with active subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);
    $this->actingAs($subscriber);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    $this->get('/test-route')
        ->assertOk();
});

it('denies access without active subscription', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);
    $this->actingAs($subscriber);

    $this->get('/test-route')
        ->assertForbidden();
});

it('denies access with wrong plan slug', function () {
    $subscriber = FakeSubscriber::create(['name' => 'Test User', 'email' => 'test@example.com']);
    $this->actingAs($subscriber);

    $plan = Plan::create([
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 30.00,
        'periodicity_type' => 'month',
        'periodicity' => 1,
    ]);

    $subscriber->subscribeTo($plan);
    $subscriber->subscription()->update(['status' => 'active']);

    $this->get('/test-route-business')
        ->assertForbidden();
});
