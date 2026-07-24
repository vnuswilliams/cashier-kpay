<?php

namespace VnusWilliams\CashierKPay\Exceptions;

use RuntimeException;

class InvalidPlanException extends RuntimeException
{
    public static function missing(string $slug): static
    {
        return new static("No active plan found with slug [{$slug}].");
    }
}
