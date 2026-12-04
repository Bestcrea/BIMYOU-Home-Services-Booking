<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionAuthService
{
    public function __construct(
        private readonly OtpService $otp,
    ) {}

    public function verifyAndLogin(User $user, string $code, string $channel): User
    {
        $this->otp->verify($user, $code);
        $user->markContactVerified($channel);
        $this->login($user);

        return $user->loadAuthProfile();
    }

    public function login(User $user): void
    {
        Auth::login($user, remember: true);
        session()->regenerate();
    }

    public function authenticate(?string $email, ?string $phone, string $password): User
    {
        $user = $this->validateCredentials($email, $phone, $password);
        $this->login($user);

        return $user->loadAuthProfile();
    }

    public function validateCredentials(?string $email, ?string $phone, string $password): User
    {
        $user = User::findByContact($email, $phone);

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => [__('api.credentials_incorrect')],
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => [__('api.credentials_incorrect')],
            ]);
        }

        if (! $user->isVerified()) {
            throw ValidationException::withMessages([
                'email' => [__('api.verify_account_first')],
            ])->status(403);
        }

        if ($user->status !== UserStatus::Active) {
            throw ValidationException::withMessages([
                'email' => [__('api.account_suspended')],
            ])->status(403);
        }

        return $user;
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    public function findByContact(?string $email, ?string $phone): User
    {
        $user = User::findByContact($email, $phone);

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => [__('api.contact_not_found')],
            ]);
        }

        return $user;
    }
}
