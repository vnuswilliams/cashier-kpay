<?php

namespace VnusWilliams\CashierKPay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use VnusWilliams\CashierKPay\Enums\SubscriptionStatus;
use VnusWilliams\CashierKPay\Events\SubscriptionCanceled;
use VnusWilliams\CashierKPay\Events\SubscriptionExpired;
use VnusWilliams\CashierKPay\Events\SubscriptionRenewed;

/**
 * Subscription model representing a user's subscription to a plan.
 *
 * @property int $id
 * @property string $subscriber_type
 * @property int|string $subscriber_id
 * @property int $plan_id
 * @property float $price
 * @property float|null $original_price
 * @property string $status
 * @property string|null $phone_number
 * @property string|null $kpay_payment_id
 * @property string|null $provider
 * @property \Carbon\Carbon|null $trial_ends_at
 * @property \Carbon\Carbon $starts_at
 * @property \Carbon\Carbon|null $ends_at
 * @property \Carbon\Carbon|null $grace_ends_at
 * @property \Carbon\Carbon|null $canceled_at
 * @property \Carbon\Carbon|null $suppressed_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read Model $subscriber
 * @property-read Plan $plan
 * @property-read \Illuminate\Database\Eloquent\Collection<SubscriptionUsage> $usages
 */
class Subscription extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'trial_ends_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'suppressed_at' => 'datetime',
    ];

    /**
     * Get the subscriber (user, company, etc.).
     */
    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the plan for this subscription.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(config('cashier-kpay.models.plan', Plan::class));
    }

    /**
     * Get all usages for this subscription.
     */
    public function usages(): HasMany
    {
        return $this->hasMany(config('cashier-kpay.models.subscription_usage', SubscriptionUsage::class));
    }

    /**
     * Get the status enum.
     */
    public function getStatusAttribute(): SubscriptionStatus
    {
        return SubscriptionStatus::from($this->attributes['status']);
    }

    /**
     * Check if the subscription is active.
     */
    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    /**
     * Check if the subscription is on trial.
     */
    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    /**
     * Check if the subscription is on grace period.
     */
    public function isOnGracePeriod(): bool
    {
        return $this->status === SubscriptionStatus::OnGracePeriod
            && $this->grace_ends_at !== null
            && $this->grace_ends_at->isFuture();
    }

    /**
     * Check if the subscription is canceled.
     */
    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    /**
     * Check if the subscription is suppressed (immediately expired).
     */
    public function isSuppressed(): bool
    {
        return $this->suppressed_at !== null;
    }

    /**
     * Check if the subscription is expired.
     */
    public function isExpired(): bool
    {
        return ! $this->isActive()
            && ! $this->isOnTrial()
            && ! $this->isOnGracePeriod()
            && ! $this->isSuppressed();
    }

    /**
     * Check if the subscription is suspended (awaiting payment).
     */
    public function isSuspended(): bool
    {
        return $this->status === SubscriptionStatus::Suspended;
    }

    /**
     * Determine if the subscriber has access to the service.
     */
    public function hasAccess(): bool
    {
        if ($this->status === SubscriptionStatus::Suspended) {
            return false;
        }

        if ($this->isSuppressed()) {
            return false;
        }

        return $this->isActive()
            || $this->isOnTrial()
            || $this->isOnGracePeriod()
            || ($this->isCanceled() && $this->ends_at && $this->ends_at->isFuture());
    }

    /**
     * Cancel the subscription (access continues until ends_at).
     */
    public function cancel(): void
    {
        $this->update([
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => now(),
        ]);

        SubscriptionCanceled::dispatch($this);
    }

    /**
     * Suppress the subscription (immediate expiration).
     */
    public function suppress(): void
    {
        $this->update([
            'status' => SubscriptionStatus::Expired,
            'suppressed_at' => now(),
        ]);

        SubscriptionExpired::dispatch($this);
    }

    /**
     * Renew the subscription.
     */
    public function renew(): void
    {
        $plan = $this->plan;

        $this->update([
            'status' => SubscriptionStatus::Active,
            'canceled_at' => null,
            'suppressed_at' => null,
            'starts_at' => now(),
            'ends_at' => $plan->expiresAt(now()),
            'grace_ends_at' => $plan->hasGrace()
                ? $plan->expiresAt(now())->addDays($plan->grace_days)
                : null,
        ]);

        SubscriptionRenewed::dispatch($this);
    }

    /**
     * Mark the subscription as active (after payment confirmation).
     */
    public function activate(): void
    {
        $this->update([
            'status' => SubscriptionStatus::Active,
        ]);
    }
}
