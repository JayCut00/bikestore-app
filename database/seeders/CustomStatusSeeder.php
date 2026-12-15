<?php

namespace Database\Seeders;

use App\Models\CustomStatus;
use App\TicketStatus;
use Illuminate\Database\Seeder;

class CustomStatusSeeder extends Seeder
{
    /**
     * A few starting sub-statuses; Jonas can rename or deactivate them in the app.
     */
    public function run(): void
    {
        $subStatuses = [
            ['label' => 'Probefahrt', 'status' => TicketStatus::InArbeit],
            ['label' => 'Teile bestellt', 'status' => TicketStatus::Teile],
            ['label' => 'Teile da, Einbau offen', 'status' => TicketStatus::Teile],
            ['label' => 'Kunde informiert', 'status' => TicketStatus::Fertig],
        ];

        foreach ($subStatuses as $sort => $subStatus) {
            CustomStatus::firstOrCreate(['label' => $subStatus['label']], [...$subStatus, 'sort' => $sort]);
        }
    }
}
