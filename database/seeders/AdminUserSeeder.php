<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds the initial Super Admin account from ADMIN_EMAIL / ADMIN_PASSWORD
 * without overwriting passwords already updated by team members.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('services.admin.email', ''));
        $password = (string) config('services.admin.password', '');
        $name = trim((string) config('services.admin.name', 'PriceScout Admin')) ?: 'PriceScout Admin';

        if ($email === '' || $password === '') {
            return;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $existing->forceFill([
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ])->save();

            return;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
