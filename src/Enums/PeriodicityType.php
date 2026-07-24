<?php

namespace VnusWilliams\CashierKPay\Enums;

use Carbon\CarbonInterface;

enum PeriodicityType: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Day => 'Daily',
            self::Week => 'Weekly',
            self::Month => 'Monthly',
            self::Year => 'Yearly',
        };
    }

    /**
     * Add the periodicity to a date.
     */
    public function addTo(CarbonInterface $date, int $periodicity): CarbonInterface
    {
        return match ($this) {
            self::Day => $date->addDays($periodicity),
            self::Week => $date->addWeeks($periodicity),
            self::Month => $date->addMonths($periodicity),
            self::Year => $date->addYears($periodicity),
        };
    }
}
