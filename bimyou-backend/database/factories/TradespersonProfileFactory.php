<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\TradespersonProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradespersonProfile>
 */
class TradespersonProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tradesperson(),
            'bio' => fake()->paragraph(),
            'years_experience' => fake()->numberBetween(1, 25),
            'verification_status' => VerificationStatus::Pending,
            'service_radius_km' => fake()->numberBetween(5, 40),
            'lat' => fake()->latitude(43.0, 49.0),
            'lng' => fake()->longitude(-1.0, 7.0),
            'rating_avg' => fake()->randomFloat(2, 3.5, 5.0),
            'jobs_completed' => fake()->numberBetween(0, 80),
            'payout_details_json' => [
                'iban' => fake()->iban('FR'),
                'account_holder' => fake()->name(),
            ],
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => VerificationStatus::Approved,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => VerificationStatus::Rejected,
        ]);
    }
}
