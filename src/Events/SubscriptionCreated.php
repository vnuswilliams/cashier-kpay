<?php

namespace VnusWilliams\CashierKPay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VnusWilliams\CashierKPay\Models\Subscription;

class SubscriptionCreated
{
    use Dispatchable;

    public function __construct(
        public readonly Subscription $subscription,
    ) {}
}
