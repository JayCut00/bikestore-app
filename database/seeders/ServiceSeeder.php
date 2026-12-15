<?php

namespace Database\Seeders;

use App\Models\Service;
use App\PriceType;
use App\SafetyRelevance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jonas's price list for 2027 ("Preisliste Kettenblatt 2027.xlsx", as of 15 Dec 2026).
 */
class ServiceSeeder extends Seeder
{
    /**
     * Additions agreed with Jonas that have no column of their own in the Excel file.
     */
    private const array EXTRAS = [
        'Speiche wechseln' => [
            'description' => 'Erste Speiche inkl. Zentrieren, jede weitere Speiche 5 €',
            'additional_unit_price_cents' => 500,
            'hint_above_quantity' => 6,
            'quantity_hint' => 'Dem Kunden vorschlagen, das Laufrad zu wechseln.',
            'remark' => 'Zentriert wird nur einmal, das ist im Preis der ersten Speiche enthalten',
        ],
        'Nabenschaltung Service' => ['remark' => null],
        'Motor zur Herstellerreparatur' => ['concerns_motor_or_battery' => true],
        'Software-Update E-Bike' => ['concerns_motor_or_battery' => true],
        'Fehlerdiagnose E-Bike' => ['credited_on_repair' => true],
        'Diagnose' => ['credited_on_repair' => true],
    ];

    /**
     * Only fills an empty price list, so Jonas's own changes are never overwritten.
     */
    public function run(): void
    {
        if (Service::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            foreach ($this->priceList() as $sort => [$category, $name, $description, $priceCents, $priceType, $partsIncluded, $safetyRelevance, $remark]) {
                Service::create([
                    'category' => $category,
                    'name' => $name,
                    'description' => $description,
                    'price_cents' => $priceCents,
                    'price_type' => $priceType,
                    'parts_included' => $partsIncluded,
                    'safety_relevance' => $safetyRelevance,
                    'remark' => $remark,
                    'sort' => $sort,
                    ...(self::EXTRAS[$name] ?? []),
                ]);
            }
        });
    }

    /**
     * Category, name, description, price in cents, price type, parts included, safety relevance, remark.
     *
     * @return list<array{string, string, string, int, PriceType, bool, SafetyRelevance, ?string}>
     */
    private function priceList(): array
    {
        return [
            ['Reifen & Schlauch', 'Platten reparieren', 'Schlauch flicken oder tauschen, inkl. Standard-Schlauch', 1500, PriceType::Fixed, true, SafetyRelevance::Yes, null],
            ['Reifen & Schlauch', 'Platten reparieren E-Bike / Nabenmotor hinten', 'Wie oben, Hinterrad mit Nabenmotor oder Nabenschaltung (Ausbau aufwändiger)', 2500, PriceType::Fixed, true, SafetyRelevance::Yes, null],
            ['Reifen & Schlauch', 'Reifen wechseln', 'Montage eines neuen Reifens, pro Rad', 1200, PriceType::Fixed, false, SafetyRelevance::Depends, 'Sicherheitsrelevant, wenn Karkasse sichtbar oder Reifen rissig'],
            ['Reifen & Schlauch', 'Tubeless-Service', 'Dichtmilch nachfüllen bzw. Reifen tubeless montieren, pro Rad', 2000, PriceType::Fixed, false, SafetyRelevance::No, 'Dichtmilch extra'],
            ['Bremsen', 'Bremsbeläge wechseln', 'Beläge tauschen und Bremse einstellen, pro Rad', 1200, PriceType::Fixed, false, SafetyRelevance::Yes, null],
            ['Bremsen', 'Hydraulische Bremse entlüften', 'Entlüften und neues Bremsöl, pro Bremse', 2900, PriceType::Fixed, false, SafetyRelevance::Yes, 'Öl inklusive'],
            ['Bremsen', 'Bremsen einstellen', 'Felgen- oder Scheibenbremse nachstellen, beide Räder', 1500, PriceType::Fixed, false, SafetyRelevance::Yes, null],
            ['Bremsen', 'Bremsscheibe wechseln', 'Scheibe tauschen, pro Rad', 1500, PriceType::Fixed, false, SafetyRelevance::Yes, null],
            ['Bremsen', 'Bremszug wechseln', 'Zug und Hülle erneuern, pro Bremse', 1500, PriceType::Fixed, false, SafetyRelevance::Yes, null],
            ['Antrieb & Schaltung', 'Kette wechseln', 'Neue Kette montieren und kürzen', 1500, PriceType::Fixed, false, SafetyRelevance::Depends, 'Gerissene oder stark gelängte Kette = sicherheitsrelevant'],
            ['Antrieb & Schaltung', 'Kette + Kassette wechseln', 'Kette und Ritzelpaket tauschen', 2500, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['Antrieb & Schaltung', 'Schaltung einstellen', 'Schaltwerk und Umwerfer einstellen', 1500, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['Antrieb & Schaltung', 'Schaltzug wechseln', 'Zug und Hülle erneuern, pro Zug', 1500, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['Antrieb & Schaltung', 'Schaltwerk wechseln', 'Schaltwerk tauschen und einstellen', 2000, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['Antrieb & Schaltung', 'Nabenschaltung Service', 'Ölbad / Wartung Shimano Nexus/Alfine, Rohloff', 4500, PriceType::From, false, SafetyRelevance::No, 'Rohloff Ölwechsel 35 € (Öl extra)'],
            ['Antrieb & Schaltung', 'Rohloff Ölwechsel', 'Ölwechsel an der Rohloff-Nabe', 3500, PriceType::Fixed, false, SafetyRelevance::No, 'Öl extra'],
            ['Laufräder', 'Laufrad zentrieren', 'Seiten- und Höhenschlag richten', 1800, PriceType::Fixed, false, SafetyRelevance::Depends, 'Sicherheitsrelevant bei starkem Schlag / Bremse schleift'],
            ['Laufräder', 'Speiche wechseln', 'Pro Speiche, inkl. Zentrieren', 1500, PriceType::Fixed, true, SafetyRelevance::No, 'jede weitere Speiche 5 €'],
            ['Laufräder', 'Laufrad einspeichen', 'Neues Laufrad aufbauen', 4500, PriceType::From, false, SafetyRelevance::No, null],
            ['Laufräder', 'Felge erneuern', 'Felge tauschen und neu einspeichen', 5500, PriceType::From, false, SafetyRelevance::Yes, 'Bei Riss in der Felge immer sicherheitsrelevant'],
            ['Inspektion', 'Kleine Inspektion', 'Sichtprüfung, Bremsen + Schaltung einstellen, Reifendruck, Kette ölen', 5900, PriceType::Fixed, false, SafetyRelevance::No, 'Teile extra, nach Freigabe'],
            ['Inspektion', 'Große Inspektion', 'Komplette Durchsicht, Reinigung, alle Lager prüfen, einstellen', 10900, PriceType::Fixed, false, SafetyRelevance::No, 'Teile extra, nach Freigabe'],
            ['Inspektion', 'E-Bike Inspektion', 'Große Inspektion + Diagnose Motor/Akku mit Herstellersoftware', 13900, PriceType::Fixed, false, SafetyRelevance::No, 'Bosch, Shimano, Yamaha. Bafang nur Sichtprüfung'],
            ['E-Bike', 'Fehlerdiagnose E-Bike', 'Auslesen Fehlerspeicher mit Herstellersoftware', 3500, PriceType::Fixed, false, SafetyRelevance::No, 'Wird bei Reparatur angerechnet'],
            ['E-Bike', 'Software-Update E-Bike', 'Firmware-Update Motor/Display', 2500, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['E-Bike', 'Motor zur Herstellerreparatur', 'Ausbau, Einschicken, Wiedereinbau', 6000, PriceType::From, false, SafetyRelevance::No, 'Kosten Hersteller extra, Dauer 2-4 Wochen'],
            ['Licht & Elektrik', 'Lichtanlage reparieren', 'Fehlersuche und Reparatur Beleuchtung', 1500, PriceType::From, false, SafetyRelevance::Yes, 'StVZO: ohne Licht nicht verkehrssicher'],
            ['Licht & Elektrik', 'Scheinwerfer/Rücklicht montieren', 'Montage und Anschluss', 1200, PriceType::Fixed, false, SafetyRelevance::No, null],
            ['Sonstiges', 'Diagnose', 'Wenn unklar ist, was kaputt ist', 2000, PriceType::Fixed, false, SafetyRelevance::No, 'Wird bei Reparatur angerechnet'],
            ['Sonstiges', 'Lager wechseln (Steuersatz/Innenlager)', 'Steuersatz oder Tretlager tauschen', 2500, PriceType::From, false, SafetyRelevance::Depends, null],
            ['Sonstiges', 'Montage Zubehör', 'Gepäckträger, Schutzbleche, Ständer, Korb usw.', 1000, PriceType::From, false, SafetyRelevance::No, null],
            ['Sonstiges', 'Arbeitszeit nach Aufwand', 'Alles, was nicht in der Liste steht', 6000, PriceType::Hourly, false, SafetyRelevance::No, 'Abrechnung pro angefangene 15 Min. (15 €)'],
        ];
    }
}
