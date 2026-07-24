<?php

namespace VnusWilliams\CashierKPay\Enums;

enum PaymentMode: string
{
    case USSD = 'USSD';
    case Gateway = 'GATEWAY';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::USSD => 'USSD (Direct Push)',
            self::Gateway => 'Gateway (Hosted Page)',
        };
    }
}
