<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ClientProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;

/**
 * Creates (or resets) a verified, active CLIENT account with a known password,
 * to try the mobile app. Refuses to run in production.
 */
class CreateDemoUser extends Command
{
    protected $signature = 'bimyou:demo-user
        {email=hamza@bimyou.ma : Email used to sign in}
        {password=test12345 : Password (demo only)}
        {--name=Hamza : Display name}
        {--phone=+212600000001 : Phone number (unique)}';

    protected $description = 'Create or reset a demo client account with a known password (never in production).';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('This command creates an account with a known password and is disabled in production.');

            return self::FAILURE;
        }

        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->role !== UserRole::Client) {
            $this->error('This email belongs to a non-client account; choose another address.');

            return self::FAILURE;
        }

        $user ??= new User;
        $user->forceFill([
            'name' => (string) $this->option('name'),
            'email' => $email,
            'phone' => $user->phone ?: (string) $this->option('phone'),
            'password' => (string) $this->argument('password'),
            'role' => UserRole::Client,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ])->save();
        $user->syncRoles([UserRole::Client->value]);

        ClientProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['default_address' => 'Casablanca, Maroc'],
        );

        $this->info("Demo client ready: {$email}");

        return self::SUCCESS;
    }
}
