<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Sets a new password for an existing back-office account (admin, support or
 * finance) when its owner has forgotten it. Nothing is created or deleted.
 * The new password is typed at run time (hidden) and is never echoed or stored
 * anywhere else. Run without an e-mail to list the staff accounts.
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'bimyou:reset-admin-password {email? : E-mail of the staff account (omit to list them)}
        {--password-env= : Read the new password from this environment variable instead of prompting}';

    protected $description = 'Set a new password for an existing admin/support/finance account. The password is typed at run time.';

    public function handle(): int
    {
        $staff = User::query()->role(['admin', 'support', 'finance'])->orderBy('id')->get(['id', 'name', 'email']);

        $email = strtolower(trim((string) $this->argument('email')));

        if ($email === '') {
            $this->info('Back-office accounts:');

            foreach ($staff as $member) {
                $this->line(" - {$member->email} ({$member->name})");
            }

            $this->line('Run again with one of these e-mails to set a new password.');

            return self::SUCCESS;
        }

        $user = $staff->first(fn (User $member): bool => strtolower((string) $member->email) === $email);

        if ($user === null) {
            $this->error('No admin, support or finance account uses this e-mail. Nothing was changed.');

            return self::FAILURE;
        }

        $envName = (string) $this->option('password-env');

        if ($envName !== '') {
            $password = (string) (getenv($envName) ?: '');
            $this->line('Password read from the environment: '.mb_strlen($password).' characters.');
        } else {
            $password = (string) $this->secret('New password (min 12 characters, letters and numbers, hidden)');
            $confirmation = (string) $this->secret('Confirm the new password');

            if (! hash_equals($password, $confirmation)) {
                $this->error('The passwords do not match. Nothing was changed.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(12)->letters()->numbers()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password])->save();

        // Anyone already signed in with the old password has to sign in again.
        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }

        $this->info("New password saved for {$user->email}. Sign in at /admin/login.");

        return self::SUCCESS;
    }
}
