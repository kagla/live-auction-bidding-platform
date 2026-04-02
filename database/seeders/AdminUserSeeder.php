<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bidwar.kr'],
            [
                'name' => 'Admin',
                'email' => 'admin@bidwar.kr',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );
    }
}
