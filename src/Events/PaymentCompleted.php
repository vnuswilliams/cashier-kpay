<?php

namespace VnusWilliams\CashierKPay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VnusWilliams\CashierKPay\Models\CashierPayment;

class PaymentCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly CashierPayment $payment,
    ) {}
}
