<?php

namespace App;

enum TicketStatus: string
{
    case Angenommen = 'angenommen';
    case InArbeit = 'in_arbeit';
    // Usual order on the board: approval before ordering parts. This is not a fixed route:
    // any status may follow any other (agreed with Jonas, 14 Dec 2026).
    case Freigabe = 'freigabe';
    case Teile = 'teile';
    case Fertig = 'fertig';
    case Abgeholt = 'abgeholt';

    public function label(): string
    {
        return match ($this) {
            self::Angenommen => 'Angenommen',
            self::InArbeit => 'In Arbeit',
            self::Freigabe => 'Wartet auf Freigabe',
            self::Teile => 'Wartet auf Teile',
            self::Fertig => 'Fertig',
            self::Abgeholt => 'Abgeholt',
        };
    }

    /** Nothing left to repair. */
    public function isFinal(): bool
    {
        return $this === self::Fertig || $this === self::Abgeholt;
    }

    /**
     * Headline on the customer page (texts from the approved design).
     */
    public function customerHeadline(): string
    {
        return match ($this) {
            self::Angenommen => 'Ihr Fahrrad ist angenommen',
            self::InArbeit => 'Wir arbeiten an Ihrem Fahrrad',
            self::Freigabe => 'Ihre Freigabe wird benötigt',
            self::Teile => 'Wir warten auf ein Ersatzteil',
            self::Fertig => 'Abholbereit',
            self::Abgeholt => 'Abgeholt – danke!',
        };
    }

    public function customerSubline(): ?string
    {
        return match ($this) {
            self::Angenommen => 'Sobald ein Mechaniker anfängt, sehen Sie hier, wie weit wir sind.',
            self::InArbeit => 'Sie müssen nichts tun – wir melden uns, wenn es fertig ist.',
            self::Freigabe => 'Bei der Montage ist uns etwas aufgefallen, das wir nicht ohne Ihre Zustimmung beheben dürfen.',
            self::Teile => 'Wir melden uns, sobald Ihr Fahrrad fertig ist.',
            self::Fertig => 'Ihr Fahrrad ist fertig. Sie können es während unserer Öffnungszeiten abholen – bringen Sie bitte diesen Link oder Ihre Ticketnummer mit.',
            self::Abgeholt => null,
        };
    }

    /**
     * Statuses staff may pick by hand. Only sending extra work to the customer sets "freigabe".
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status): bool => $status !== self::Freigabe));
    }
}
