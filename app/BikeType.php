<?php

namespace App;

enum BikeType: string
{
    case City = 'city';
    case Trekking = 'trekking';
    case Road = 'road';
    case Mtb = 'mtb';
    case Cargo = 'cargo';
    case EBike = 'e-bike';

    public function label(): string
    {
        return match ($this) {
            self::City => 'Citybike',
            self::Trekking => 'Trekkingrad',
            self::Road => 'Rennrad',
            self::Mtb => 'MTB',
            self::Cargo => 'Lastenrad',
            self::EBike => 'E-Bike',
        };
    }
}
