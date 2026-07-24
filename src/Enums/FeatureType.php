<?php

namespace VnusWilliams\CashierKPay\Enums;

enum FeatureType: string
{
    case Boolean = 'boolean';
    case Consumable = 'consumable';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Boolean => 'Boolean',
            self::Consumable => 'Consumable',
        };
    }
}
