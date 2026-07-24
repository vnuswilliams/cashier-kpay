<?php

namespace VnusWilliams\CashierKPay\Traits;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Http\RedirectResponse;
use VnusWilliams\CashierKPay\Enums\PaymentMode;
use VnusWilliams\CashierKPay\Facades\CashierKPay as CashierKPayFacade;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Models\SubscriptionUsage;

/**
 * Trait kpayBillable
 *
 * Add this trait to your User model (or any billable model) to enable
 * subscription and payment management via KPay.
 *
 * @method Subscription subscription()
 * @method RedirectResponse|array subscribeTo(Plan|string $plan, ?float $price = null, ?string $phoneNumber = null, ?string $provider = null, ?PaymentMode $mode = null)
 * @method array subscribeViaUssd(Plan|string $plan, string $phoneNumber, string $provider, ?float $price = null)
 * @method RedirectResponse|array switchTo(Plan|string $plan, ?float $price = null, ?string $phoneNumber = null, ?string $provider = null, ?PaymentMode $mode = null)
 * @method Subscription renewSubscription()
 * @method Subscription cancelSubscription()
 * @method Subscription suppressSubscription()
 * @method bool hasActiveSubscription()
 * @method ?Plan currentPlan()
 * @method ?CarbonInterface subscriptionExpiresAt()
 * @method bool canConsume(string $slug, int $amount = 1)
 * @method SubscriptionUsage consume(string $slug, int $amount = 1)
 * @method SubscriptionUsage release(string $slug, int $amount = 1)
 * @method int balance(string $slug)
 * @method int totalCharges(string $slug)
 * @method int usedCharges(string $slug)
 */
trait kpayBillable
{
    /**
     * Get the latest subscription for this subscriber.
     */
    public function subscription(): MorphOne
    {
        return $this->morphOne(
            config('cashier-kpay.models.subscription', Subscription::class),
            'subscriber'
        )->latestOfMany();
    }

    /**
     * Subscribe to a plan by initiating a payment.
     *
     * @return RedirectResponse|array
     */
    public function subscribeTo(
        Plan|string $plan,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?PaymentMode $mode = null,
    ): RedirectResponse|array {
        return CashierKPayFacade::subscribeTo(
            $this,
            $plan,
            $price,
            $phoneNumber,
            $provider,
            $mode,
        );
    }

    /**
     * Subscribe via USSD mode explicitly.
     *
     * @return array
     */
    public function subscribeViaUssd(
        Plan|string $plan,
        string $phoneNumber,
        string $provider,
        ?float $price = null,
    ): array {
        return CashierKPayFacade::subscribeViaUssd(
            $this,
            $plan,
            $phoneNumber,
            $provider,
            $price,
        );
    }

    /**
     * Switch to a different plan by initiating a payment.
     *
     * @return RedirectResponse|array
     */
    public function switchTo(
        Plan|string $plan,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?PaymentMode $mode = null,
    ): RedirectResponse|array {
        return CashierKPayFacade::switchTo(
            $this,
            $plan,
            $price,
            $phoneNumber,
            $provider,
            $mode,
        );
    }

    /**
     * Renew the current subscription.
     */
    public function renewSubscription(): Subscription
    {
        return CashierKPayFacade::renew($this);
    }

    /**
     * Cancel the current subscription.
     */
    public function cancelSubscription(): Subscription
    {
        return CashierKPayFacade::cancel($this);
    }

    /**
     * Suppress the current subscription (immediate expiration).
     */
    public function suppressSubscription(): Subscription
    {
        return CashierKPayFacade::suppress($this);
    }

    /**
     * Check if the subscriber has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return CashierKPayFacade::hasActiveSubscription($this);
    }

    /**
     * Get the current plan.
     */
    public function currentPlan(): ?Plan
    {
        return CashierKPayFacade::currentPlan($this);
    }

    /**
     * Get the subscription expiration date.
     */
    public function subscriptionExpiresAt(): ?CarbonInterface
    {
        return CashierKPayFacade::expiresAt($this);
    }

    /**
     * Check if the subscriber can consume a feature.
     */
    public function canConsume(string $slug, int $amount = 1): bool
    {
        return CashierKPayFacade::canConsume($this, $slug, $amount);
    }

    /**
     * Consume a feature.
     */
    public function consume(string $slug, int $amount = 1): SubscriptionUsage
    {
        return CashierKPayFacade::consume($this, $slug, $amount);
    }

    /**
     * Release a feature.
     */
    public function release(string $slug, int $amount = 1): SubscriptionUsage
    {
        return CashierKPayFacade::release($this, $slug, $amount);
    }

    /**
     * Get the balance of a feature.
     */
    public function balance(string $slug): int
    {
        return CashierKPayFacade::balance($this, $slug);
    }

    /**
     * Get the total charges for a feature.
     */
    public function totalCharges(string $slug): int
    {
        return CashierKPayFacade::totalCharges($this, $slug);
    }

    /**
     * Get the used charges for a feature.
     */
    public function usedCharges(string $slug): int
    {
        return CashierKPayFacade::usedCharges($this, $slug);
    }
}
