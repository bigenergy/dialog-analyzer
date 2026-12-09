<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        User::query()->updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Руководитель отдела продаж',
            'password' => self::PASSWORD,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        User::query()->updateOrCreate(['email' => 'analyst@example.com'], [
            'name' => 'Аналитик',
            'password' => self::PASSWORD,
            'role' => UserRole::Analyst,
            'email_verified_at' => now(),
        ]);
    }
}
