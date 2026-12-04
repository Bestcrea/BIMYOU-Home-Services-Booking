<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * One account, up to three spaces (client, professional, real-estate agent).
 * Enabling a space adds its profile to the same user; switching changes the
 * role in use. Nothing is duplicated: same e-mail, same password, same token.
 */
class RoleService
{
    /**
     * Change the role in use. The person must already own the matching profile.
     */
    public function switchTo(User $user, UserRole $role): User
    {
        if (! in_array($role, $user->availableRoles(), true) || $role === UserRole::Admin) {
            throw ValidationException::withMessages(['role' => [__('api.role_not_available')]]);
        }

        $user->forceFill(['role' => $role])->save();

        return $user->unsetRelations()->loadAuthProfile();
    }

    /**
     * Add the client space to a professional or agent account.
     *
     * @param  array<string, mixed>  $data  address, city
     */
    public function enableClient(User $user, array $data): User
    {
        return $this->enable($user, UserRole::Client, function (User $user) use ($data): void {
            $user->clientProfile()->create([
                'default_address' => $data['address'] ?? null,
                'default_city' => $data['city'] ?? null,
            ]);
        });
    }

    /**
     * Add the professional space.
     *
     * @param  array<string, mixed>  $data  category_id, years_experience, address, city, bio
     */
    public function enableTradesperson(User $user, array $data): User
    {
        return $this->enable($user, UserRole::Tradesperson, function (User $user) use ($data): void {
            $profile = $user->tradespersonProfile()->create([
                'bio' => $data['bio'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'years_experience' => (int) ($data['years_experience'] ?? 0),
                'verification_status' => $this->approval(),
            ]);

            $profile->services()->create([
                'category_id' => (int) $data['category_id'],
                'price_type' => PriceType::Quote,
                'base_price' => 0,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
            ]);
        });
    }

    /**
     * Add the real-estate agent space.
     *
     * @param  array<string, mixed>  $data  agency_name, whatsapp, license_number, address, city, lat, lng, years_experience, bio
     */
    public function enableAgent(User $user, array $data): User
    {
        return $this->enable($user, UserRole::Agent, function (User $user) use ($data): void {
            $user->agentProfile()->create([
                'agency_name' => $data['agency_name'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'license_number' => $data['license_number'] ?? null,
                'bio' => $data['bio'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'years_experience' => (int) ($data['years_experience'] ?? 0),
                'verification_status' => $this->approval(),
            ]);
        });
    }

    /**
     * @param  callable(User): void  $createProfile
     */
    private function enable(User $user, UserRole $role, callable $createProfile): User
    {
        if (in_array($role, $user->availableRoles(), true) && $this->hasProfile($user, $role)) {
            throw ValidationException::withMessages(['role' => [__('api.role_already_enabled')]]);
        }

        DB::transaction(function () use ($user, $role, $createProfile): void {
            $createProfile($user);

            Role::findOrCreate($role->value, 'web');
            $user->assignRole($role->value);
            $user->forceFill(['role' => $role])->save();
        });

        return $user->unsetRelations()->loadAuthProfile();
    }

    private function hasProfile(User $user, UserRole $role): bool
    {
        return match ($role) {
            UserRole::Client => $user->clientProfile()->exists(),
            UserRole::Tradesperson => $user->tradespersonProfile()->exists(),
            UserRole::Agent => $user->agentProfile()->exists(),
            default => false,
        };
    }

    private function approval(): VerificationStatus
    {
        return config('bimyou.verification.required')
            ? VerificationStatus::Pending
            : VerificationStatus::Approved;
    }
}
