<?php

namespace App;

enum PriceType: string
{
    case Fixed = 'fixed';

    /** Starting price: the mechanic fills in the actual price for the job. */
    case From = 'from';

    /** Price per hour, charged per started quarter of an hour. */
    case Hourly = 'hourly';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Festpreis',
            self::From => 'ab',
            self::Hourly => 'pro Stunde',
        };
    }
}
