<?php

namespace VnusWilliams\CashierKPay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use VnusWilliams\CashierKPay\Enums\FeatureType;

/**
 * Plan feature model representing a feature attached to a plan.
 *
 * @property int $id
 * @property int $plan_id
 * @property string $slug
 * @property string $name
 * @property string $type
 * @property int|null $charges
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read Plan $plan
 * @property-read \Illuminate\Database\Eloquent\Collection<SubscriptionUsage> $usages
 */
class PlanFeature extends Model
{
    protected $guarded = [];

    protected $casts = [
        'charges' => 'integer',
    ];

    /**
     * Get the plan that owns this feature.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(config('cashier-kpay.models.plan', Plan::class));
    }

    /**
     * Get all usages for this feature.
     */
    public function usages(): HasMany
    {
        return $this->hasMany(config('cashier-kpay.models.subscription_usage', SubscriptionUsage::class), 'feature_id');
    }

    /**
     * Check if this is a consumable feature.
     */
    public function isConsumable(): bool
    {
        return $this->type === FeatureType::Consumable->value;
    }

    /**
     * Check if this is a boolean feature.
     */
    public function isBoolean(): bool
    {
        return $this->type === FeatureType::Boolean->value;
    }

    /**
     * Check if this feature has unlimited charges.
     */
    public function isUnlimited(): bool
    {
        return $this->charges === null;
    }
}
