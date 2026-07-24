<?php

namespace VnusWilliams\CashierKPay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks feature usage for a subscription.
 *
 * @property int $id
 * @property int $subscription_id
 * @property int $feature_id
 * @property int $used
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read Subscription $subscription
 * @property-read PlanFeature $feature
 */
class SubscriptionUsage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'used' => 'integer',
    ];

    /**
     * Get the subscription that owns this usage.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(config('cashier-kpay.models.subscription', Subscription::class));
    }

    /**
     * Get the feature for this usage.
     */
    public function feature(): BelongsTo
    {
        return $this->belongsTo(config('cashier-kpay.models.plan_feature', PlanFeature::class), 'feature_id');
    }
}
