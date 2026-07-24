<?php

namespace VnusWilliams\CashierKPay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VnusWilliams\CashierKPay\Models\PlanFeature;
use VnusWilliams\CashierKPay\Models\Subscription;

class FeatureQuotaReached
{
    use Dispatchable;

    public function __construct(
        public readonly Subscription $subscription,
        public readonly PlanFeature $feature,
    ) {}
}
