<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RegistrationService
{
    public function __construct(
        private readonly OtpService $otp,
    ) {}

    public function registerClient(
        string $name,
        ?string $email,
        ?string $phone,
        string $password,
        string $channel,
        ?string $address = null,
        ?string $city = null,
        ?\Illuminate\Support\Carbon $privacyConsentAt = null
    ): User {
        // One transaction: if the code cannot be delivered, no account is left behind.
        return DB::transaction(function () use ($name, $email, $phone, $password, $channel, $address, $city, $privacyConsentAt): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => UserRole::Client,
                'status' => UserStatus::Active,
                'privacy_consent_at' => $privacyConsentAt,
            ]);

            $user->assignRole(UserRole::Client->value);
            $user->clientProfile()->create([
                'default_address' => $address,
                'default_city' => $city,
            ]);
            // No code unless verification is switched on (it is off by default).
            if (config('bimyou.verification.required')) {
                $this->otp->send($user, $channel);
            }

            return $user->loadAuthProfile();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $services  Services offered at signup
     *                                                  (category_id, price_type, base_price, description, address, city).
     *                                                  When empty, a single "on quote" service is created for $categoryId.
     */
    public function registerTradesperson(
        string $name,
        ?string $email,
        ?string $phone,
        string $password,
        int $categoryId,
        int $yearsExperience,
        string $channel,
        ?string $address = null,
        ?string $city = null,
        ?string $bio = null,
        array $services = []
    ): User {
        return DB::transaction(function () use ($name, $email, $phone, $password, $categoryId, $yearsExperience, $channel, $address, $city, $bio, $services): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => UserRole::Tradesperson,
                'status' => UserStatus::Active,
            ]);

            $user->assignRole(UserRole::Tradesperson->value);

            $profile = $user->tradespersonProfile()->create([
                'bio' => $bio,
                'address' => $address,
                'city' => $city,
                'years_experience' => $yearsExperience,
                // Without contact verification (the default) a professional
                // can work at once: no documents, no waiting for a review, and
                // the services published from the dashboard are visible to
                // clients straight away. With verification switched on the
                // profile stays pending until staff approve it.
                'verification_status' => config('bimyou.verification.required')
                    ? VerificationStatus::Pending
                    : VerificationStatus::Approved,
            ]);

            if ($services === []) {
                $profile->services()->create([
                    'category_id' => $categoryId,
                    'price_type' => PriceType::Quote,
                    'base_price' => 0,
                    'address' => $address,
                    'city' => $city,
                ]);
            }

            foreach ($services as $service) {
                $priceType = PriceType::from((string) $service['price_type']);

                $profile->services()->create([
                    'category_id' => (int) $service['category_id'],
                    'price_type' => $priceType,
                    'base_price' => $priceType === PriceType::Quote ? 0 : (int) ($service['base_price'] ?? 0),
                    'description' => $service['description'] ?? null,
                    'address' => $service['address'] ?? $address,
                    'city' => $service['city'] ?? $city,
                ]);
            }

            // No code unless verification is switched on (it is off by default).
            if (config('bimyou.verification.required')) {
                $this->otp->send($user, $channel);
            }

            return $user->loadAuthProfile();
        });
    }

    /**
     * Real-estate agent: publishes properties and land, never services.
     */
    public function registerAgent(
        string $name,
        ?string $agencyName,
        ?string $email,
        ?string $phone,
        string $password,
        string $channel,
        ?string $address = null,
        ?string $city = null,
        ?float $lat = null,
        ?float $lng = null,
        ?string $whatsapp = null,
        ?string $licenseNumber = null,
        int $yearsExperience = 0,
        ?string $bio = null,
    ): User {
        return DB::transaction(function () use (
            $name, $agencyName, $email, $phone, $password, $channel, $address, $city, $lat, $lng, $whatsapp, $licenseNumber, $yearsExperience, $bio
        ): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => UserRole::Agent,
                'status' => UserStatus::Active,
            ]);

            Role::findOrCreate(UserRole::Agent->value, 'web');
            $user->assignRole(UserRole::Agent->value);

            $user->agentProfile()->create([
                'agency_name' => $agencyName,
                'whatsapp' => $whatsapp,
                'license_number' => $licenseNumber,
                'bio' => $bio,
                'address' => $address,
                'city' => $city,
                'lat' => $lat,
                'lng' => $lng,
                'years_experience' => $yearsExperience,
                // Same rule as for professionals: approved at once unless
                // contact verification (and the review that goes with it) is on.
                'verification_status' => config('bimyou.verification.required')
                    ? VerificationStatus::Pending
                    : VerificationStatus::Approved,
            ]);

            if (config('bimyou.verification.required')) {
                $this->otp->send($user, $channel);
            }

            return $user->loadAuthProfile();
        });
    }
}
