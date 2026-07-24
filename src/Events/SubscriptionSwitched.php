<?php

namespace VnusWilliams\CashierKPay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VnusWilliams\CashierKPay\Models\Subscription;

class SubscriptionSwitched
{
    use Dispatchable;

    public function __construct(
        public readonly Subscription $oldSubscription,
        public readonly Subscription $newSubscription,
    ) {}
}
