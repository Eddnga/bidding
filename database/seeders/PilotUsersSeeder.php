<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Starter logins. Change every password from the Users page before the pilot starts.
 */
class PilotUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Icon Admin', 'email' => 'admin@iconauctions.co.ke', 'role' => 'admin'],
            ['name' => 'Office Clerk', 'email' => 'office@iconauctions.co.ke', 'role' => 'office'],
            ['name' => 'Peter Otieno', 'email' => 'peter@iconauctions.co.ke', 'role' => 'agent'],
            ['name' => 'Grace Wanjiru', 'email' => 'grace@iconauctions.co.ke', 'role' => 'agent'],
            ['name' => 'Samuel Kiprop', 'email' => 'samuel@iconauctions.co.ke', 'role' => 'agent'],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u + ['password' => 'ChangeMe2026!']);
        }
    }
}
