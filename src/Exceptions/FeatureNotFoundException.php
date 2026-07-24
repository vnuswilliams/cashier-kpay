<?php

namespace VnusWilliams\CashierKPay\Exceptions;

use RuntimeException;

class FeatureNotFoundException extends RuntimeException
{
    public static function make(string $slug): static
    {
        return new static("Feature [{$slug}] is not attached to the current plan.");
    }
}
