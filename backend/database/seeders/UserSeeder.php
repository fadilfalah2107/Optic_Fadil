<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['employee_number' => 'ADM001'],
            [
                'name' => 'Administrator',
                'email' => 'admin@optikfadil.com',
                'password' => Hash::make('Admin@123'),
                'role' => 'admin',
                'is_active' => true,
                'must_change_password' => true,
            ]
        );

        $admin->syncRoles(['admin']);
    }
}
