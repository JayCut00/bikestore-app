<?php

namespace Database\Seeders;

use App\Models\User;
use App\Role;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * The Kettenblatt team plus the shared workshop-tablet account.
     * Local password for everyone: "password", to be changed at the first login.
     */
    public function run(): void
    {
        $staff = [
            ['name' => 'Jonas', 'email' => 'jonas@kettenblatt.test', 'role' => Role::Owner],
            ['name' => 'Anja', 'email' => 'anja@kettenblatt.test', 'role' => Role::Admin],
            ['name' => 'Ali', 'email' => 'ali@kettenblatt.test', 'role' => Role::Mechanic],
            ['name' => 'Max', 'email' => 'max@kettenblatt.test', 'role' => Role::Mechanic],
            ['name' => 'Lena', 'email' => 'lena@kettenblatt.test', 'role' => Role::Apprentice],
            ['name' => 'Werkstatt', 'email' => 'werkstatt@kettenblatt.test', 'role' => Role::Workshop],
        ];

        foreach ($staff as $member) {
            User::factory()->withInitialPassword()->create($member);
        }
    }
}
