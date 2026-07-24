<?php

namespace VnusWilliams\CashierKPay\Services;

use Illuminate\Database\Eloquent\Model;
use VnusWilliams\CashierKPay\Events\FeatureQuotaReached;
use VnusWilliams\CashierKPay\Exceptions\FeatureNotFoundException;
use VnusWilliams\CashierKPay\Models\PlanFeature;
use VnusWilliams\CashierKPay\Models\SubscriptionUsage;

/**
 * Service responsible for managing feature consumption and quotas.
 */
class FeatureService
{
    /**
     * Check if the subscriber can consume the given amount of a feature.
     */
    public function canConsume(Model $subscriber, string $slug, int $amount = 1): bool
    {
        $subscription = $subscriber->subscription();

        if (! $subscription || ! $subscription->hasAccess()) {
            return false;
        }

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature) {
            return false;
        }

        if ($feature->isBoolean()) {
            return true;
        }

        if ($feature->isUnlimited()) {
            return true;
        }

        return $this->balance($subscriber, $slug) >= $amount;
    }

    /**
     * Consume the given amount of a feature.
     *
     * @throws FeatureNotFoundException
     */
    public function consume(Model $subscriber, string $slug, int $amount = 1): SubscriptionUsage
    {
        $subscription = $subscriber->subscription();

        if (! $subscription || ! $subscription->hasAccess()) {
            throw FeatureNotFoundException::make($slug);
        }

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature || $feature->isBoolean()) {
            throw FeatureNotFoundException::make($slug);
        }

        $usage = SubscriptionUsage::firstOrCreate(
            [
                'subscription_id' => $subscription->id,
                'feature_id' => $feature->id,
            ],
            [
                'used' => 0,
            ]
        );

        $usage->increment('used', $amount);

        if (! $feature->isUnlimited() && $this->balance($subscriber, $slug) <= 0) {
            FeatureQuotaReached::dispatch($subscription, $feature);
        }

        return $usage;
    }

    /**
     * Release the given amount of a feature (decrement usage).
     */
    public function release(Model $subscriber, string $slug, int $amount = 1): SubscriptionUsage
    {
        $subscription = $subscriber->subscription();

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature) {
            throw FeatureNotFoundException::make($slug);
        }

        $usage = SubscriptionUsage::firstOrCreate(
            [
                'subscription_id' => $subscription->id,
                'feature_id' => $feature->id,
            ],
            [
                'used' => 0,
            ]
        );

        $newUsed = max(0, $usage->used - $amount);
        $usage->update(['used' => $newUsed]);

        return $usage;
    }

    /**
     * Get the remaining balance of a feature.
     */
    public function balance(Model $subscriber, string $slug): int
    {
        $subscription = $subscriber->subscription();

        if (! $subscription) {
            return 0;
        }

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature) {
            return 0;
        }

        if ($feature->isBoolean()) {
            return 1;
        }

        if ($feature->isUnlimited()) {
            return PHP_INT_MAX;
        }

        $usage = SubscriptionUsage::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->first();

        $used = $usage?->used ?? 0;

        return max(0, $feature->charges - $used);
    }

    /**
     * Get the total charges for a feature.
     */
    public function totalCharges(Model $subscriber, string $slug): int
    {
        $subscription = $subscriber->subscription();

        if (! $subscription) {
            return 0;
        }

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature) {
            return 0;
        }

        return $feature->isUnlimited() ? PHP_INT_MAX : $feature->charges;
    }

    /**
     * Get the used charges for a feature.
     */
    public function usedCharges(Model $subscriber, string $slug): int
    {
        $subscription = $subscriber->subscription();

        if (! $subscription) {
            return 0;
        }

        $feature = $this->getFeature($subscription->plan_id, $slug);

        if (! $feature) {
            return 0;
        }

        $usage = SubscriptionUsage::where('subscription_id', $subscription->id)
            ->where('feature_id', $feature->id)
            ->first();

        return $usage?->used ?? 0;
    }

    /**
     * Get a feature by slug for a given plan.
     */
    private function getFeature(int $planId, string $slug): ?PlanFeature
    {
        return PlanFeature::where('plan_id', $planId)
            ->where('slug', $slug)
            ->first();
    }
}
