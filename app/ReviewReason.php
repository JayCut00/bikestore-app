<?php

namespace App;

/**
 * Why the owner has to check extra work before the customer sees it (decided 15 Dec 2026).
 */
enum ReviewReason: string
{
    case PartOverLimit = 'part_over_limit';
    case TotalOverLimit = 'total_over_limit';
    case Apprentice = 'apprentice';
    case MotorOrBattery = 'motor_or_battery';
    case CustomLabour = 'custom_labour';

    public function label(): string
    {
        return match ($this) {
            self::PartOverLimit => 'Ersatzteil über dem Limit',
            self::TotalOverLimit => 'Gesamtsumme der Zusatzarbeiten über dem Limit',
            self::Apprentice => 'Von Azubi erfasst',
            self::MotorOrBattery => 'Betrifft E-Bike-Motor oder Akku',
            self::CustomLabour => 'Arbeit steht nicht in der Preisliste',
        };
    }
}
