<?php

namespace VnusWilliams\CashierKPay\Exceptions;

use RuntimeException;

class PaymentInitializationException extends RuntimeException
{
    public static function make(string $message): static
    {
        return new static("Payment initialization failed: {$message}");
    }
}
