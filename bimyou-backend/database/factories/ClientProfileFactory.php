<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ClientProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientProfile>
 */
class ClientProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(),
            'default_address' => fake()->streetAddress().', '.fake()->city().', France',
            'default_lat' => fake()->latitude(43.0, 49.0),
            'default_lng' => fake()->longitude(-1.0, 7.0),
        ];
    }
}
