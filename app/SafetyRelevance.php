<?php

namespace App;

enum SafetyRelevance: string
{
    case Yes = 'yes';
    case No = 'no';

    /** The mechanic decides per ticket. */
    case Depends = 'depends';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Ja',
            self::No => 'Nein',
            self::Depends => 'Kommt drauf an',
        };
    }
}
