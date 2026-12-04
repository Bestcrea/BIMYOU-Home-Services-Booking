<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates (or promotes) an admin account without any default password.
 * The password is prompted for interactively (hidden) and never echoed.
 */
class CreateAdmin extends Command
{
    protected $signature = 'bimyou:create-admin
        {email : Email address used to sign in to the admin panel}
        {--name=BIMYON Admin : Display name}
        {--password-env= : Read the password from this environment variable instead of prompting (for provisioning scripts)}';

    protected $description = 'Create an admin account for the back office. The password is always supplied at run time.';

    public function handle(): int
    {
        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $email = strtolower(trim((string) $this->argument('email')));
        $envName = (string) $this->option('password-env');

        $password = $envName !== ''
            ? (string) (getenv($envName) ?: '')
            : (string) $this->secret('Password (min 12 characters, hidden)');

        if ($envName === '') {
            $confirmation = (string) $this->secret('Confirm password');

            if (! hash_equals($password, $confirmation)) {
                $this->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['email' => $email, 'name' => (string) $this->option('name'), 'password' => $password],
            [
                'email' => ['required', 'email:rfc'],
                'name' => ['required', 'string', 'max:120'],
                'password' => ['required', Password::min(12)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->hasRole('admin')) {
            $this->error('An admin with this email already exists.');

            return self::FAILURE;
        }

        if ($user !== null && $user->role !== UserRole::Admin) {
            $this->error('This email belongs to a client/tradesperson account. Use a separate address for staff.');

            return self::FAILURE;
        }

        $user ??= new User;
        $user->forceFill([
            'email' => $email,
            'name' => (string) $this->option('name'),
            'password' => $password,
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ])->save();
        $user->assignRole('admin');

        $this->info("Admin account created for {$email}.");

        return self::SUCCESS;
    }
}
