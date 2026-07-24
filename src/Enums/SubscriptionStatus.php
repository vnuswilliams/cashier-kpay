<?php

namespace VnusWilliams\CashierKPay\Enums;

enum SubscriptionStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case OnGracePeriod = 'on_grace_period';
    case Canceled = 'canceled';
    case Expired = 'expired';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::OnGracePeriod => 'On Grace Period',
            self::Canceled => 'Canceled',
            self::Expired => 'Expired',
        };
    }

    /**
     * Check if this status grants access to the service.
     */
    public function isAccessible(): bool
    {
        return in_array($this, [
            self::Active,
            self::OnGracePeriod,
            self::Canceled,
        ]);
    }
}
