<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Safely resets an internal admin user's password via CLI for break-glass recovery.
 */
class ResetAdminPasswordCommand extends Command
{
    protected $signature = 'pricescout:reset-admin-password
                            {email : Email address of the admin account}
                            {--password= : New password (minimum 8 characters); prompts interactively if omitted}';

    protected $description = 'Reset the password for an internal PriceScout /admin user';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("No user found with email [{$email}].");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?? '');
        if ($password === '') {
            $password = (string) $this->secret('Enter new password (minimum 8 characters)');
        }

        if (mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => $password,
            'is_active' => true,
        ])->save();

        $this->info("Password updated and account activated for {$user->email} ({$user->roleLabel()}).");

        return self::SUCCESS;
    }
}
