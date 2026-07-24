<?php

namespace VnusWilliams\CashierKPay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use VnusWilliams\CashierKPay\Enums\PeriodicityType;

/**
 * Plan model representing a subscription plan with pricing and periodicity.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property float $price
 * @property bool $is_active
 * @property string|null $periodicity_type
 * @property int|null $periodicity
 * @property int $trial_days
 * @property int $grace_days
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection<PlanFeature> $features
 * @property-read \Illuminate\Database\Eloquent\Collection<Subscription> $subscriptions
 */
class Plan extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'trial_days' => 'integer',
        'grace_days' => 'integer',
        'periodicity' => 'integer',
    ];

    /**
     * Get the features attached to this plan.
     */
    public function features(): HasMany
    {
        return $this->hasMany(config('cashier-kpay.models.plan_feature', PlanFeature::class));
    }

    /**
     * Get all subscriptions for this plan.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(config('cashier-kpay.models.subscription', Subscription::class));
    }

    /**
     * Check if this is a permanent plan (no periodicity).
     */
    public function isPermanent(): bool
    {
        return $this->periodicity_type === null;
    }

    /**
     * Check if this plan has a trial period.
     */
    public function hasTrial(): bool
    {
        return $this->trial_days > 0;
    }

    /**
     * Check if this plan has a grace period.
     */
    public function hasGrace(): bool
    {
        return $this->grace_days > 0;
    }

    /**
     * Get the periodicity type enum.
     */
    public function periodicityType(): ?PeriodicityType
    {
        return $this->periodicity_type
            ? PeriodicityType::from($this->periodicity_type)
            : null;
    }

    /**
     * Calculate the expiration date from a given start date.
     */
    public function expiresAt(\Carbon\CarbonInterface $from): ?\Carbon\CarbonInterface
    {
        if ($this->isPermanent()) {
            return null;
        }

        $type = $this->periodicityType();

        return $type->addTo($from, $this->periodicity);
    }
}
