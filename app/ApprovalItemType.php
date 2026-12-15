<?php

namespace App;

enum ApprovalItemType: string
{
    /** Labour from the price list. */
    case Service = 'service';
    case Part = 'part';
    /** Labour that is not on the price list. */
    case CustomLabour = 'custom_labour';
    /** Diagnosis the customer no longer pays when the repair is done. */
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Service, self::CustomLabour => 'Arbeit',
            self::Part => 'Ersatzteil',
            self::Credit => 'Anrechnung',
        };
    }
}
