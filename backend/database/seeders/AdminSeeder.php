<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@akpekaka.test')], [
            'name' => 'Administrateur', 'password' => env('ADMIN_PASSWORD', 'ChangeMe!2026'), 'role' => 'admin',
        ]);
    }
}
