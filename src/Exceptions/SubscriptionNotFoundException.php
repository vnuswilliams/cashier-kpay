<?php

namespace VnusWilliams\CashierKPay\Exceptions;

use RuntimeException;

class SubscriptionNotFoundException extends RuntimeException
{
    public static function make(object $subscriber): static
    {
        $type = get_class($subscriber);
        $id = $subscriber->getKey();

        return new static("No active subscription found for [{$type}#{$id}].");
    }
}
