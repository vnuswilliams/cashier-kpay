<?php

namespace VnusWilliams\CashierKPay;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Models\SubscriptionUsage;
use VnusWilliams\CashierKPay\Services\FeatureService;
use VnusWilliams\CashierKPay\Services\PaymentService;
use VnusWilliams\CashierKPay\Services\SubscriptionService;

/**
 * CashierKPay manager - the public entry point for the package.
 *
 * Resolves all services from the container and provides a unified API.
 */
final class CashierKPayManager
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private FeatureService $featureService,
        private PaymentService $paymentService,
    ) {}

    /**
     * Subscribe a subscriber to a plan.
     */
    public function subscribeTo(
        Model $subscriber,
        Plan|string $plan,
        ?CarbonInterface $expiration = null,
        bool $immediately = false,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
    ): Subscription {
        return $this->subscriptionService->subscribeTo(
            $subscriber, $plan, $expiration, $immediately, $price, $phoneNumber, $provider,
        );
    }

    /**
     * Switch the subscriber to a new plan.
     */
    public function switchTo(
        Model $subscriber,
        Plan|string $plan,
        bool $immediately = false,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
    ): Subscription {
        return $this->subscriptionService->switchTo(
            $subscriber, $plan, $immediately, $price, $phoneNumber, $provider,
        );
    }

    /**
     * Renew the subscriber's subscription.
     */
    public function renew(Model $subscriber): Subscription
    {
        return $this->subscriptionService->renew($subscriber);
    }

    /**
     * Cancel the subscriber's subscription.
     */
    public function cancel(Model $subscriber): Subscription
    {
        return $this->subscriptionService->cancel($subscriber);
    }

    /**
     * Suppress the subscriber's subscription.
     */
    public function suppress(Model $subscriber): Subscription
    {
        return $this->subscriptionService->suppress($subscriber);
    }

    /**
     * Check if the subscriber has an active subscription.
     */
    public function hasActiveSubscription(Model $subscriber): bool
    {
        return $this->subscriptionService->hasActiveSubscription($subscriber);
    }

    /**
     * Get the current plan for the subscriber.
     */
    public function currentPlan(Model $subscriber): ?Plan
    {
        return $this->subscriptionService->currentPlan($subscriber);
    }

    /**
     * Get the subscription expiration date.
     */
    public function expiresAt(Model $subscriber): ?CarbonInterface
    {
        return $this->subscriptionService->expiresAt($subscriber);
    }

    /**
     * Check if the subscriber can consume a feature.
     */
    public function canConsume(Model $subscriber, string $slug, int $amount = 1): bool
    {
        return $this->featureService->canConsume($subscriber, $slug, $amount);
    }

    /**
     * Consume a feature.
     */
    public function consume(Model $subscriber, string $slug, int $amount = 1): SubscriptionUsage
    {
        return $this->featureService->consume($subscriber, $slug, $amount);
    }

    /**
     * Release a feature.
     */
    public function release(Model $subscriber, string $slug, int $amount = 1): SubscriptionUsage
    {
        return $this->featureService->release($subscriber, $slug, $amount);
    }

    /**
     * Get the balance of a feature.
     */
    public function balance(Model $subscriber, string $slug): int
    {
        return $this->featureService->balance($subscriber, $slug);
    }

    /**
     * Get the total charges for a feature.
     */
    public function totalCharges(Model $subscriber, string $slug): int
    {
        return $this->featureService->totalCharges($subscriber, $slug);
    }

    /**
     * Get the used charges for a feature.
     */
    public function usedCharges(Model $subscriber, string $slug): int
    {
        return $this->featureService->usedCharges($subscriber, $slug);
    }

    /**
     * Initialize a payment for a subscription.
     */
    public function initPayment(
        Subscription $subscription,
        float $amount,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?\VnusWilliams\CashierKPay\Enums\PaymentMode $mode = null,
    ): array {
        return $this->paymentService->initPayment($subscription, $amount, $phoneNumber, $provider, $mode);
    }

    /**
     * Get the subscription service.
     */
    public function subscriptions(): SubscriptionService
    {
        return $this->subscriptionService;
    }

    /**
     * Get the feature service.
     */
    public function features(): FeatureService
    {
        return $this->featureService;
    }

    /**
     * Get the payment service.
     */
    public function payments(): PaymentService
    {
        return $this->paymentService;
    }
}
