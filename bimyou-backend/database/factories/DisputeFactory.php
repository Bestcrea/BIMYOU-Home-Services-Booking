<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DisputeStatus;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispute>
 */
class DisputeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->disputed(),
            'raised_by' => User::factory()->client(),
            'reason' => fake()->sentence(10),
            'status' => DisputeStatus::Open,
            'resolved_by_admin_id' => null,
            'resolution_notes' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DisputeStatus::Resolved,
            'resolved_by_admin_id' => User::factory()->admin(),
            'resolution_notes' => fake()->sentence(),
        ]);
    }

    public function dismissed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DisputeStatus::Dismissed,
            'resolved_by_admin_id' => User::factory()->admin(),
            'resolution_notes' => fake()->sentence(),
        ]);
    }
}
