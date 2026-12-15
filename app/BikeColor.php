<?php

namespace App;

/**
 * Bike colours as shown on the board's colour dot (German names are stored as-is).
 */
enum BikeColor: string
{
    case Schwarz = 'Schwarz';
    case Weiss = 'Weiß';
    case Silber = 'Silber';
    case Grau = 'Grau';
    case Anthrazit = 'Anthrazit';
    case Petrol = 'Petrol';
    case Blau = 'Blau';
    case Hellblau = 'Hellblau';
    case Gruen = 'Grün';
    case Dunkelgruen = 'Dunkelgrün';
    case Hellgruen = 'Hellgrün';
    case Gelb = 'Gelb';
    case Orange = 'Orange';
    case Rot = 'Rot';
    case Pink = 'Pink';
    case Lila = 'Lila';
    case Braun = 'Braun';
    case Beige = 'Beige';

    public function hex(): string
    {
        return match ($this) {
            self::Schwarz => '#2B2B2B',
            self::Weiss => '#FFFFFF',
            self::Silber => '#C4C4C4',
            self::Grau => '#7A7A7A',
            self::Anthrazit => '#3B3F42',
            self::Petrol => '#1F4E5A',
            self::Blau => '#1E4FA0',
            self::Hellblau => '#6FB7E0',
            self::Gruen => '#2E7D5B',
            self::Dunkelgruen => '#1E5631',
            self::Hellgruen => '#9BC53D',
            self::Gelb => '#F2C230',
            self::Orange => '#E8772E',
            self::Rot => '#C62828',
            self::Pink => '#E46FA8',
            self::Lila => '#6B4FA0',
            self::Braun => '#8C6239',
            self::Beige => '#D8C8A8',
        };
    }
}
